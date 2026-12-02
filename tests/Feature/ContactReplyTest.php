<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Order;
use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\ReplyDrafter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactReplyTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private ContactMessage $message;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.anthropic.key' => 'test-key', 'services.anthropic.daily_limit' => 60]);
        $this->owner = User::factory()->create(['role' => 'admin']);
        $this->message = ContactMessage::create([
            'name' => 'Lina Bakker', 'email' => 'lina@example.com', 'subject' => 'Levering',
            'message' => 'Wanneer wordt mijn bestelling bezorgd?', 'locale' => 'nl',
        ]);
    }

    private function fakeDrafter(?string $json = null): object
    {
        $fake = new class extends ReplyDrafter
        {
            public ?string $json = null;

            public array $calls = [];

            protected function ask(string $system, array $content, array $schema): string
            {
                $this->calls[] = compact('system', 'content', 'schema');

                return $this->json ?? json_encode([
                    'category' => 'shipping',
                    'subject' => 'Re: Levering',
                    'body' => "Hoi Lina,\n\nJe bestelling is onderweg.\n\nTeam Rukn",
                    'to_check' => 'Confirm the tracking number.',
                ]);
            }
        };
        $fake->json = $json;
        $this->app->instance(ReplyDrafter::class, $fake);

        return $fake;
    }

    private function suggest(?User $user = null)
    {
        return $this->actingAs($user ?? $this->owner)->postJson(route('admin.messages.ai-reply', ['locale' => 'en', 'message' => $this->message]));
    }

    public function test_it_returns_an_editable_draft(): void
    {
        $this->fakeDrafter();

        $this->suggest()->assertOk()->assertJson([
            'category' => 'shipping',
            'category_label' => 'Shipping',
            'subject' => 'Re: Levering',
            'to_check' => 'Confirm the tracking number.',
        ])->assertJsonPath('body', "Hoi Lina,\n\nJe bestelling is onderweg.\n\nTeam Rukn");
    }

    public function test_the_prompt_has_the_message_her_orders_and_the_shop_policies(): void
    {
        $fake = $this->fakeDrafter();
        $order = Order::create([
            'email' => 'lina@example.com', 'name' => 'Lina Bakker', 'status' => 'shipped', 'payment_status' => 'paid', 'payment_method' => 'cod',
            'address_line1' => 'Damrak 1', 'postal_code' => '1012AB', 'city' => 'Amsterdam', 'country' => 'NL',
            'subtotal' => 89, 'shipping_cost' => 0, 'total' => 89, 'tracking_carrier' => 'postnl', 'tracking_number' => '3SRUKN123', 'shipped_at' => now(),
        ]);
        $order->items()->create(['product_name' => 'Linnen abaya', 'quantity' => 1, 'price' => 89]);
        Order::create([
            'email' => 'someone@else.com', 'name' => 'X', 'status' => 'pending', 'payment_status' => 'open', 'payment_method' => 'cod',
            'address_line1' => 'A', 'postal_code' => '1', 'city' => 'B', 'country' => 'NL', 'subtotal' => 1, 'shipping_cost' => 0, 'total' => 1,
        ]);

        $this->suggest()->assertOk();

        $text = $fake->calls[0]['content'][0]['text'];
        $this->assertStringContainsString('Wanneer wordt mijn bestelling bezorgd?', $text);
        $this->assertStringContainsString('Dutch', $text);
        $this->assertStringContainsString('Order #' . str_pad((string) $order->id, 6, '0', STR_PAD_LEFT), $text);
        $this->assertStringContainsString('Linnen abaya x1', $text);
        $this->assertStringContainsString('tracking POSTNL 3SRUKN123', $text);
        $this->assertStringNotContainsString('someone@else.com', $text);
        $this->assertStringNotContainsString('Damrak', $text, 'addresses are not sent');
        $this->assertStringContainsString('Returns: within', $text);
        $this->assertStringContainsString('Never promise refunds', $fake->calls[0]['system']);
    }

    public function test_a_message_without_orders_says_so(): void
    {
        $fake = $this->fakeDrafter();

        $this->suggest()->assertOk();
        $this->assertStringContainsString('No orders found', $fake->calls[0]['content'][0]['text']);
    }

    public function test_errors_and_bad_answers_become_friendly_messages(): void
    {
        $this->fakeDrafter('{"category":"shipping","subject":"x","body":"","to_check":""}');
        $this->suggest()->assertStatus(502)->assertJson(['message' => 'The answer was incomplete. Please try again.']);

        $failing = new class extends ReplyDrafter
        {
            protected function ask(string $system, array $content, array $schema): string
            {
                throw new AiException('busy');
            }
        };
        $this->app->instance(ReplyDrafter::class, $failing);
        $this->suggest()->assertStatus(502)->assertJson(['message' => 'The service is busy. Please try again in a minute.']);
    }

    public function test_the_shared_daily_limit_applies(): void
    {
        config(['services.anthropic.daily_limit' => 1]);
        $this->fakeDrafter();

        $this->suggest()->assertOk();
        $this->suggest()->assertStatus(429);
    }

    public function test_access_and_visibility(): void
    {
        $this->fakeDrafter();
        $productsOnly = User::factory()->create(['role' => 'staff', 'permissions' => ['products']]);
        $messagesStaff = User::factory()->create(['role' => 'staff', 'permissions' => ['messages']]);

        $this->suggest($productsOnly)->assertForbidden();
        $this->suggest($messagesStaff)->assertOk();

        $this->actingAs($this->owner)->get(route('admin.messages.index', ['locale' => 'en']))->assertSee('Suggest a reply');

        config(['services.anthropic.key' => null]);
        $this->actingAs($this->owner)->get(route('admin.messages.index', ['locale' => 'en']))->assertDontSee('Suggest a reply');
        $this->suggest()->assertNotFound();
    }

    public function test_the_privacy_policy_mentions_the_ai_assistant_only_when_it_is_on(): void
    {
        $this->get('/en/privacy-policy')->assertOk()->assertSee('Claude by Anthropic');

        config(['services.anthropic.key' => null]);
        $this->get('/en/privacy-policy')->assertOk()->assertDontSee('Claude by Anthropic');
    }
}
