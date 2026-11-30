<?php

namespace Tests\Feature;

use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StaffPermissionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->owner = User::factory()->create(['role' => 'admin', 'name' => 'Owner Abbas']);
        $this->product = Product::factory()->for(Category::factory())->create(['name' => 'Black Abaya', 'price' => 80, 'stock' => 3, 'is_active' => true]);
    }

    private function staff(array $permissions, array $attributes = []): User
    {
        return User::factory()->create($attributes + ['role' => 'staff', 'permissions' => $permissions]);
    }

    private function order(): Order
    {
        return Order::create([
            'status' => 'processing', 'payment_status' => 'paid', 'payment_method' => 'ideal', 'locale' => 'nl',
            'name' => 'Fatima', 'email' => 'f@example.com', 'phone' => '0612345678',
            'address_line1' => 'Teststraat 1', 'postal_code' => '1234AB', 'city' => 'Amsterdam', 'country' => 'NL',
            'subtotal' => 80, 'shipping_cost' => 0, 'total' => 80,
        ]);
    }

    public function test_staff_only_reach_their_sections(): void
    {
        $order = $this->order();
        $staff = $this->staff(['orders']);
        $this->actingAs($staff);

        $this->get('/en/admin')->assertOk();
        $this->get('/en/admin/orders')->assertOk();
        $this->get("/en/admin/orders/{$order->id}")->assertOk()->assertDontSee('Returns & credit notes');
        $this->get('/en/admin/orders/export')->assertOk();

        foreach (['/en/admin/products', '/en/admin/products/create', '/en/admin/categories', '/en/admin/products-excel', '/en/admin/size-guide',
                  '/en/admin/feeds', '/en/admin/reports', '/en/admin/reviews', '/en/admin/messages', '/en/admin/coupons', '/en/admin/newsletters',
                  '/en/admin/users', '/en/admin/activity'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post("/en/admin/orders/{$order->id}/returns", [])->assertForbidden();
        $this->post('/en/admin/mail-queue/retry')->assertForbidden();
        $this->put("/en/admin/products/{$this->product->slug}", ['name' => 'Hacked'])->assertForbidden();
        $this->assertSame('Black Abaya', $this->product->fresh()->name);
    }

    public function test_the_menu_and_dashboard_follow_the_permissions(): void
    {
        $this->actingAs($this->staff(['products', 'reviews']));

        $this->get('/en/admin')->assertOk()
            ->assertSee(route('admin.products.index', ['locale' => 'en']))
            ->assertSee(route('admin.reviews.index', ['locale' => 'en']))
            ->assertDontSee(route('admin.orders.index', ['locale' => 'en']))
            ->assertDontSee(route('admin.users.index', ['locale' => 'en']))
            ->assertDontSee(route('admin.activity.index', ['locale' => 'en']))
            ->assertDontSee('Total Revenue')
            ->assertDontSee('Recent Orders');

        $this->actingAs($this->owner)->get('/en/admin')
            ->assertSee(route('admin.users.index', ['locale' => 'en']))
            ->assertSee(route('admin.activity.index', ['locale' => 'en']))
            ->assertSee('Total Revenue');
    }

    public function test_returns_permission_and_customers_stay_out(): void
    {
        $order = $this->order();
        $this->actingAs($this->staff(['orders', 'returns']))->get("/en/admin/orders/{$order->id}")->assertOk()->assertSee('Returns & credit notes');

        $this->actingAs(User::factory()->create())->get('/en/admin')->assertForbidden();
        // A staff account without any section still only sees the dashboard.
        $this->actingAs($this->staff([]))->get('/en/admin/orders')->assertForbidden();
    }

    public function test_owner_creates_staff_with_sections(): void
    {
        $this->actingAs($this->owner);
        $this->get('/en/admin/users/create')->assertOk()->assertSee('What may this staff member do?')->assertSee('Returns and refunds');

        $this->post('/en/admin/users', [
            'name' => 'Mariam', 'email' => 'mariam@example.com', 'password' => 'Password-123!', 'password_confirmation' => 'Password-123!',
            'role' => 'staff', 'permissions' => ['returns', 'products'],
        ])->assertRedirect();

        $mariam = User::where('email', 'mariam@example.com')->sole();
        $this->assertSame('staff', $mariam->role);
        $this->assertSame(['orders', 'returns', 'products'], $mariam->permissions);   // returns brings orders

        $this->post('/en/admin/users', [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'Password-123!', 'password_confirmation' => 'Password-123!',
            'role' => 'staff', 'permissions' => ['users'],
        ])->assertSessionHasErrors('permissions.0');

        // Turning staff into a customer removes the sections.
        $this->put("/en/admin/users/{$mariam->id}", ['name' => 'Mariam', 'email' => 'mariam@example.com', 'role' => 'customer', 'permissions' => ['products']]);
        $this->assertNull($mariam->fresh()->permissions);
        $this->assertFalse($mariam->fresh()->canAccessAdmin());
    }

    public function test_the_owner_cannot_lock_themself_out(): void
    {
        $this->actingAs($this->owner)
            ->put("/en/admin/users/{$this->owner->id}", ['name' => 'Owner Abbas', 'email' => $this->owner->email, 'role' => 'customer'])
            ->assertSessionHasErrors('role');
        $this->assertSame('admin', $this->owner->fresh()->role);

        $this->get("/en/admin/users/{$this->owner->id}/edit")->assertOk()->assertSee('You cannot change your own role.');
    }

    public function test_staff_log_in_to_the_admin_panel_and_may_use_two_step_codes(): void
    {
        $staff = $this->staff(['orders'], ['email' => 'staff@example.com', 'password' => 'secret-pass']);
        $this->post('/en/login', ['email' => 'staff@example.com', 'password' => 'secret-pass'])->assertRedirect(route('admin.dashboard', ['locale' => 'en']));
        $this->get('/en/profile')->assertSee('Two-step verification');

        $this->post('/en/logout');
        $staff->forceFill(['two_factor_enabled_at' => now()])->save();
        $this->post('/en/login', ['email' => 'staff@example.com', 'password' => 'secret-pass']);
        $this->assertGuest();
        Mail::assertSent(\App\Mail\TwoFactorCode::class, fn ($m) => $m->hasTo('staff@example.com'));
    }

    public function test_changes_in_the_admin_panel_are_logged(): void
    {
        $staff = $this->staff(['orders', 'products'], ['name' => 'Staff Sara']);
        $order = $this->order();
        $this->actingAs($staff);

        $this->put("/en/admin/orders/{$order->id}", ['status' => 'cancelled']);
        $this->post('/en/admin/categories', ['name' => 'Mabkhara']);
        $this->put('/en/admin/size-guide', ['rows' => [['size' => '52', 'height_min' => 150, 'height_max' => 155]]]);

        $log = AdminActivity::orderBy('id')->get();
        $statusChange = $log->firstWhere('subject_type', 'order');
        $this->assertSame('Staff Sara', $statusChange->user_name);
        $this->assertSame('updated', $statusChange->action);
        $this->assertSame(['processing', 'cancelled'], $statusChange->changes['status']);
        $this->assertSame($order->number, $statusChange->subject_label);
        $this->assertTrue($log->contains(fn ($a) => $a->subject_type === 'category' && $a->action === 'created' && $a->subject_label === 'Mabkhara'));
        $this->assertSame(1, $log->where('subject_type', 'size_guide')->count());

        // The owner reads the log; passwords and addresses never show their value.
        $this->actingAs($this->owner)->put("/en/admin/users/{$staff->id}", [
            'name' => 'Staff Sara', 'email' => 'sara@example.com', 'role' => 'staff', 'permissions' => ['orders'],
            'password' => 'New-Password-1!', 'password_confirmation' => 'New-Password-1!',
        ]);
        $userChange = AdminActivity::where('subject_type', 'user')->sole();
        $this->assertNull($userChange->changes['password']);
        $this->assertNull($userChange->changes['email']);
        $this->assertSame(['orders, products', 'orders'], $userChange->changes['permissions']);

        $this->get('/en/admin/activity')->assertOk()
            ->assertSee('Staff Sara')->assertSee('changed order “' . $order->number . '”')
            ->assertSee(__('orders.status.processing', [], 'en'))->assertSee(__('orders.status.cancelled', [], 'en'))
            ->assertSee('added category “Mabkhara”')
            ->assertDontSee('sara@example.com');
        $this->get('/en/admin/activity?type=category')->assertDontSee('changed order');
        $this->get('/ar/admin/activity')->assertSee('سجل التغييرات')->assertSee('تعديل الطلب «' . $order->number . '»')->assertSee('قيد المعالجة');
    }

    public function test_shop_changes_and_old_entries(): void
    {
        // A customer's own actions are not logged, nor is anything outside the admin panel.
        $customer = User::factory()->create(['email' => 'c@example.com']);
        $this->actingAs($customer)->patch('/en/profile', ['name' => 'New name', 'email' => 'c@example.com']);
        $this->actingAs($this->owner)->patch('/en/profile', ['name' => 'Owner A', 'email' => $this->owner->email]);
        $this->product->update(['stock' => 1]);
        $this->assertSame(0, AdminActivity::count());

        AdminActivity::create(['user_name' => 'x', 'action' => 'updated', 'subject_type' => 'product']);
        $this->travel(366)->days();
        $this->artisan('model:prune', ['--model' => [AdminActivity::class]]);
        $this->assertSame(0, AdminActivity::count());
    }

    public function test_cart_reminders_skip_the_team(): void
    {
        $staff = $this->staff(['orders']);
        \App\Models\Cart::create(['user_id' => $staff->id, 'product_id' => $this->product->id, 'quantity' => 1]);
        $staff->forceFill(['cart_reminder_for' => now()->subDays(2)])->save();

        $this->artisan('cart:send-reminders');
        Mail::assertNotQueued(\App\Mail\CartReminder::class);
    }

    public function test_owner_can_open_a_user_detail_page(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Customer Sara']);

        $this->actingAs($this->owner)
            ->get(route('admin.users.show', ['locale' => 'en', 'user' => $customer]))
            ->assertOk()
            ->assertSee('Customer Sara');
    }
}
