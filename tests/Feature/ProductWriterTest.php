<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Support\Ai\ProductWriter;
use App\Support\Ai\ProductWriterException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ProductWriterTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60]);
        $this->owner = User::factory()->create(['role' => 'admin']);
    }

    /** A writer that never calls the API: answers with the requested languages and records the calls. */
    private function fakeWriter(?string $json = null): object
    {
        $fake = new class extends ProductWriter
        {
            public ?string $json = null;

            public array $calls = [];

            protected function ask(string $system, array $content, array $schema): string
            {
                $this->calls[] = compact('system', 'content', 'schema');
                if ($this->json !== null) {
                    return $this->json;
                }

                return json_encode(collect($schema['required'])->mapWithKeys(fn ($l) => [$l => [
                    'name' => "Linen abaya ($l)",
                    'short_description' => "Short ($l)",
                    'long_description' => "Long ($l)",
                    'specifications' => [['key' => "Material ($l)", 'value' => 'Linen'], ['key' => '', 'value' => 'dropped']],
                ]])->all());
            }
        };
        $fake->json = $json;
        $this->app->instance(ProductWriter::class, $fake);

        return $fake;
    }

    private function send(array $data = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->owner)->post(route('admin.products.ai-write', ['locale' => 'en']), $data + [
            'mode' => 'write',
            'notes' => 'Navy linen abaya, loose cut, sizes 52-60',
        ], ['Accept' => 'application/json']);
    }

    private function promptText(object $fake): string
    {
        return collect($fake->calls[0]['content'])->last()['text'];
    }

    public function test_write_returns_all_three_languages(): void
    {
        $fake = $this->fakeWriter();
        $category = Category::factory()->create(['name' => 'Abayas']);

        $this->send(['category_id' => $category->id])
            ->assertOk()
            ->assertJsonPath('nl.name', 'Linen abaya (nl)')
            ->assertJsonPath('en.short_description', 'Short (en)')
            ->assertJsonPath('ar.long_description', 'Long (ar)')
            ->assertJsonCount(1, 'ar.specifications');

        $this->assertSame(['nl', 'en', 'ar'], $fake->calls[0]['schema']['required']);
        $text = $this->promptText($fake);
        $this->assertStringContainsString('Dutch', $text);
        $this->assertStringContainsString('Arabic', $text);
        $this->assertStringContainsString('Category: Abayas', $text);
        $this->assertStringContainsString('<notes>Navy linen abaya, loose cut, sizes 52-60</notes>', $text);
        $this->assertStringContainsString('Never invent', $fake->calls[0]['system']);
    }

    public function test_complete_translates_only_the_missing_languages(): void
    {
        $fake = $this->fakeWriter();

        $this->send([
            'mode' => 'complete',
            'notes' => '',
            'texts' => [
                'nl' => ['name' => 'Linnen abaya', 'short_description' => 'Luchtig en ruim.', 'long_description' => 'Lang verhaal.', 'specifications' => [['key' => 'Stof', 'value' => 'Linnen']]],
                'en' => ['name' => '', 'short_description' => ''],
                'ar' => ['name' => 'عباية', 'short_description' => ''],
            ],
        ])->assertOk()->assertJsonStructure(['en', 'ar'])->assertJsonMissingPath('nl');

        $this->assertSame(['en', 'ar'], $fake->calls[0]['schema']['required']);
        $text = $this->promptText($fake);
        $this->assertStringContainsString('<texts lang="nl">', $text);
        $this->assertStringContainsString('Linnen abaya', $text);
        $this->assertStringContainsString('Translate faithfully', $text);
        $this->assertStringNotContainsString('<texts lang="ar">', $text);
    }

    public function test_complete_needs_something_written_and_something_missing(): void
    {
        $this->fakeWriter();
        $full = ['name' => 'X', 'short_description' => 'Y'];

        $this->send(['mode' => 'complete', 'notes' => '', 'texts' => ['nl' => ['name' => '', 'short_description' => '']]])
            ->assertStatus(422)->assertJson(['message' => 'No language is missing, or none is written yet.']);
        $this->send(['mode' => 'complete', 'notes' => '', 'texts' => ['nl' => $full, 'en' => $full, 'ar' => $full]])
            ->assertStatus(422);
    }

    public function test_uploaded_photos_are_sent_scaled_down_as_jpeg(): void
    {
        $fake = $this->fakeWriter();

        $this->send(['images' => [UploadedFile::fake()->image('a.png', 3000, 2000), UploadedFile::fake()->image('b.jpg', 600, 800)]])->assertOk();

        $images = collect($fake->calls[0]['content'])->where('type', 'image')->values();
        $this->assertCount(2, $images);
        $this->assertSame('image/jpeg', $images[0]['source']['mediaType']);
        [$width, $height] = getimagesizefromstring(base64_decode($images[0]['source']['data']));
        $this->assertSame([1280, 853], [$width, $height]);
    }

    public function test_bad_input_is_refused(): void
    {
        $this->fakeWriter();

        $this->send(['notes' => ''])->assertJsonValidationErrors('notes');
        $this->send(['mode' => 'translate'])->assertJsonValidationErrors('mode');
        $this->send(['images' => array_fill(0, 5, UploadedFile::fake()->image('x.jpg'))])->assertJsonValidationErrors('images');
    }

    public function test_writer_errors_become_a_friendly_message(): void
    {
        $fake = new class extends ProductWriter
        {
            protected function ask(string $system, array $content, array $schema): string
            {
                throw new ProductWriterException('refused');
            }
        };
        $this->app->instance(ProductWriter::class, $fake);

        $this->send()->assertStatus(502)->assertJson(['message' => 'The writer could not handle this request. Change the notes and try again.']);
    }

    public function test_an_unreadable_or_incomplete_answer_is_an_error(): void
    {
        $this->fakeWriter('not json');
        $this->send()->assertStatus(502)->assertJson(['message' => 'The answer was incomplete. Please try again.']);

        $this->fakeWriter(json_encode(['nl' => ['name' => 'Only Dutch', 'short_description' => '', 'long_description' => '', 'specifications' => []]]));
        $this->send()->assertStatus(502);
    }

    public function test_the_daily_limit_stops_requests(): void
    {
        config(['services.anthropic.daily_limit' => 1]);
        $this->fakeWriter();

        $this->send()->assertOk();
        $this->send()->assertStatus(429)->assertJson(['message' => "Today's limit of AI requests is reached. You can try again tomorrow."]);
    }

    public function test_without_a_key_the_button_and_endpoint_are_gone(): void
    {
        config(['services.anthropic.key' => null]);

        $this->actingAs($this->owner)->get(route('admin.products.create', ['locale' => 'en']))
            ->assertOk()->assertDontSee('Write it for me');
        $this->send()->assertNotFound();
    }

    public function test_with_a_key_the_button_is_on_the_product_form(): void
    {
        $this->actingAs($this->owner)->get(route('admin.products.create', ['locale' => 'en']))
            ->assertOk()->assertSee('Write it for me')->assertSee('x-data="productWriter(', false)->assertSee('ai-write', false);
    }

    public function test_only_people_who_manage_products_may_use_it(): void
    {
        $this->fakeWriter();
        $ordersOnly = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $productsStaff = User::factory()->create(['role' => 'staff', 'permissions' => ['products']]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->send([], $ordersOnly)->assertForbidden();
        $this->send([], $customer)->assertForbidden();
        $this->send([], $productsStaff)->assertOk();
    }
}
