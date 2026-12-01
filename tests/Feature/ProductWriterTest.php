<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Support\Ai\ProductWriter;
use App\Support\Ai\ProductWriterException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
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

    /** A writer that never calls the API: returns $json and records what it was asked. */
    private function fakeWriter(string $json): object
    {
        $fake = new class extends ProductWriter
        {
            public string $json = '';

            public array $calls = [];

            protected function ask(string $system, array $content): string
            {
                $this->calls[] = compact('system', 'content');

                return $this->json;
            }
        };
        $fake->json = $json;
        $this->app->instance(ProductWriter::class, $fake);

        return $fake;
    }

    private function write(array $data = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->owner)->post(route('admin.products.ai-write', ['locale' => 'en']), $data + [
            'notes' => 'Navy linen abaya, loose cut, sizes 52-60',
            'language' => 'nl',
        ], ['Accept' => 'application/json']);
    }

    private function answer(array $override = []): string
    {
        return json_encode($override + [
            'name' => 'Linnen abaya marine',
            'short_description' => 'Een luchtige linnen abaya met een ruime pasvorm.',
            'long_description' => "Gemaakt van linnen.\n\nPerfect voor de zomer.",
            'specifications' => [['key' => 'Materiaal', 'value' => 'Linnen'], ['key' => 'Maten', 'value' => '52–60'], ['key' => '', 'value' => 'dropped']],
        ]);
    }

    public function test_it_returns_the_texts_for_the_form(): void
    {
        $fake = $this->fakeWriter($this->answer());
        $category = Category::factory()->create(['name' => 'Abayas']);

        $this->write(['category_id' => $category->id])
            ->assertOk()
            ->assertJson([
                'name' => 'Linnen abaya marine',
                'short_description' => 'Een luchtige linnen abaya met een ruime pasvorm.',
                'specifications' => [['key' => 'Materiaal', 'value' => 'Linnen'], ['key' => 'Maten', 'value' => '52–60']],
            ])
            ->assertJsonCount(2, 'specifications');

        $text = collect($fake->calls[0]['content'])->last()['text'];
        $this->assertStringContainsString('Dutch', $text);
        $this->assertStringContainsString('Category: Abayas', $text);
        $this->assertStringContainsString('<notes>Navy linen abaya, loose cut, sizes 52-60</notes>', $text);
        $this->assertStringContainsString('Never invent', $fake->calls[0]['system']);
    }

    public function test_uploaded_photos_are_sent_scaled_down_as_jpeg(): void
    {
        $fake = $this->fakeWriter($this->answer());

        $this->write(['images' => [UploadedFile::fake()->image('a.png', 3000, 2000), UploadedFile::fake()->image('b.jpg', 600, 800)]])->assertOk();

        $images = collect($fake->calls[0]['content'])->where('type', 'image')->values();
        $this->assertCount(2, $images);
        $this->assertSame('image/jpeg', $images[0]['source']['mediaType']);
        [$width, $height] = getimagesizefromstring(base64_decode($images[0]['source']['data']));
        $this->assertSame([1280, 853], [$width, $height]);
    }

    public function test_bad_input_is_refused(): void
    {
        $this->fakeWriter($this->answer());

        $this->write(['notes' => ''])->assertJsonValidationErrors('notes');
        $this->write(['language' => 'fr'])->assertJsonValidationErrors('language');
        $this->write(['images' => array_fill(0, 5, UploadedFile::fake()->image('x.jpg'))])->assertJsonValidationErrors('images');
    }

    public function test_writer_errors_become_a_friendly_message(): void
    {
        $fake = new class extends ProductWriter
        {
            protected function ask(string $system, array $content): string
            {
                throw new ProductWriterException('refused');
            }
        };
        $this->app->instance(ProductWriter::class, $fake);

        $this->write()->assertStatus(502)->assertJson(['message' => 'The writer could not handle this request. Change the notes and try again.']);
    }

    public function test_an_unreadable_answer_is_an_error(): void
    {
        $this->fakeWriter('not json');

        $this->write()->assertStatus(502)->assertJson(['message' => 'The answer was incomplete. Please try again.']);
    }

    public function test_the_daily_limit_stops_requests(): void
    {
        config(['services.anthropic.daily_limit' => 1]);
        $this->fakeWriter($this->answer());

        $this->write()->assertOk();
        $this->write()->assertStatus(429)->assertJson(['message' => "Today's limit of AI requests is reached. You can try again tomorrow."]);
    }

    public function test_without_a_key_the_button_and_endpoint_are_gone(): void
    {
        config(['services.anthropic.key' => null]);

        $this->actingAs($this->owner)->get(route('admin.products.create', ['locale' => 'en']))
            ->assertOk()->assertDontSee('Write it for me');
        $this->write()->assertNotFound();
    }

    public function test_with_a_key_the_button_is_on_the_product_form(): void
    {
        $this->actingAs($this->owner)->get(route('admin.products.create', ['locale' => 'en']))
            ->assertOk()->assertSee('Write it for me')->assertSee('x-data="productWriter(', false)->assertSee('ai-write', false);
    }

    public function test_only_people_who_manage_products_may_use_it(): void
    {
        $this->fakeWriter($this->answer());
        $ordersOnly = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $productsStaff = User::factory()->create(['role' => 'staff', 'permissions' => ['products']]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->write([], $ordersOnly)->assertForbidden();
        $this->write([], $customer)->assertForbidden();
        $this->write([], $productsStaff)->assertOk();
    }
}
