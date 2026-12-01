<?php

namespace Tests\Feature;

use App\Models\IssueReport;
use App\Models\User;
use App\Support\IssueReporting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IssueReportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(IssueReport::DISK);
        $this->owner = User::factory()->create(['role' => 'admin']);
    }

    private function report(array $data = [])
    {
        return $this->postJson('/en/issue-reports', $data + [
            'description' => 'The add to cart button does nothing.',
            'page_url' => 'http://localhost/en/products/abaya?size=m',
            'viewport' => '1440x900',
        ]);
    }

    // ---- Who sees the button ----

    public function test_nobody_sees_the_button_by_default(): void
    {
        $this->get('/en')->assertOk()->assertDontSee('data-issue-reporter', false);
        $this->actingAs($this->owner)->get('/en')->assertDontSee('data-issue-reporter', false);
        $this->report()->assertForbidden();
    }

    public function test_staff_group_covers_owner_and_staff_but_not_customers(): void
    {
        IssueReporting::setAudience('staff');
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($this->owner)->get(route('admin.dashboard', ['locale' => 'en']))->assertSee('data-issue-reporter', false);
        $this->actingAs($staff)->get('/en')->assertSee('data-issue-reporter', false);
        $this->actingAs($customer)->get('/en')->assertDontSee('data-issue-reporter', false);
        $this->actingAs($customer)->report()->assertForbidden();
    }

    public function test_signed_in_group_excludes_guests(): void
    {
        IssueReporting::setAudience('users');
        $customer = User::factory()->create(['role' => 'customer']);

        $this->get('/en')->assertDontSee('data-issue-reporter', false);
        $this->actingAs($customer)->get('/en')->assertSee('data-issue-reporter', false);
    }

    public function test_everyone_includes_guests_who_may_leave_an_email(): void
    {
        IssueReporting::setAudience('everyone');

        $this->get('/en')->assertSee('data-issue-reporter', false)->assertSee('issue-reporter-email', false);
        $this->report(['email' => 'guest@example.com'])->assertCreated();

        $this->assertSame('guest@example.com', IssueReport::firstOrFail()->email);
    }

    public function test_the_per_user_switch_works_when_the_group_is_off(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'can_report_issues' => true]);
        $other = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)->get('/en')->assertSee('data-issue-reporter', false);
        $this->actingAs($other)->get('/en')->assertDontSee('data-issue-reporter', false);
    }

    // ---- Sending ----

    public function test_a_report_with_a_screenshot_is_stored_privately(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);

        $this->actingAs($user)->report([
            'screenshot' => UploadedFile::fake()->image('screenshot.jpg', 1440, 900),
        ])->assertCreated()->assertJson(['message' => 'Thank you! Your report has been sent.']);

        $report = IssueReport::firstOrFail();
        $this->assertSame($user->id, $report->user_id);
        $this->assertSame('The add to cart button does nothing.', $report->description);
        $this->assertSame(url('/en/products/abaya?size=m'), $report->page_url);
        $this->assertSame('1440x900', $report->viewport);
        $this->assertSame('en', $report->locale);
        $this->assertNull($report->read_at);
        Storage::disk(IssueReport::DISK)->assertExists($report->screenshot_path);
        $this->assertStringStartsWith('issue-reports/', $report->screenshot_path);
    }

    public function test_a_report_without_a_screenshot_is_fine(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);

        $this->actingAs($user)->report()->assertCreated();
        $this->assertNull(IssueReport::firstOrFail()->screenshot_path);
    }

    public function test_other_sites_are_kept_as_a_path_on_our_site(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);

        $this->actingAs($user)->report(['page_url' => 'https://evil.example/phish?x=1'])->assertCreated();
        $this->assertSame(url('/phish?x=1'), IssueReport::firstOrFail()->page_url);
    }

    public function test_bad_input_is_refused(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);

        $this->actingAs($user)->report(['description' => ''])->assertJsonValidationErrors('description');
        $this->actingAs($user)->report(['screenshot' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])->assertJsonValidationErrors('screenshot');
        $this->actingAs($user)->report(['viewport' => 'huge'])->assertJsonValidationErrors('viewport');
        // Signed-in people report as themselves.
        $this->actingAs($user)->report(['email' => 'someone@example.com'])->assertJsonValidationErrors('email');
        $this->assertSame(0, IssueReport::count());
    }

    // ---- Admin ----

    public function test_owner_sees_reports_and_the_screenshot(): void
    {
        $customer = User::factory()->create(['name' => 'Fatima', 'can_report_issues' => true]);
        $this->actingAs($customer)->report(['screenshot' => UploadedFile::fake()->image('s.png', 800, 600)])->assertCreated();
        $report = IssueReport::firstOrFail();

        $this->actingAs($this->owner)->get(route('admin.issue-reports.index', ['locale' => 'en']))
            ->assertOk()
            ->assertSee('Reported problems')
            ->assertSee('Fatima')
            ->assertSee('The add to cart button does nothing.')
            ->assertSee(route('admin.issue-reports.screenshot', ['locale' => 'en', 'report' => $report]), false);

        $this->actingAs($this->owner)->get(route('admin.issue-reports.screenshot', ['locale' => 'en', 'report' => $report]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_staff_and_customers_cannot_open_the_inbox_or_screenshots(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);
        $this->actingAs($user)->report(['screenshot' => UploadedFile::fake()->image('s.png')])->assertCreated();
        $report = IssueReport::firstOrFail();
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => User::PERMISSIONS]);

        $this->actingAs($staff)->get(route('admin.issue-reports.index', ['locale' => 'en']))->assertForbidden();
        $this->actingAs($staff)->get(route('admin.issue-reports.screenshot', ['locale' => 'en', 'report' => $report]))->assertForbidden();
        $this->actingAs($user)->get(route('admin.issue-reports.screenshot', ['locale' => 'en', 'report' => $report]))->assertForbidden();
    }

    public function test_owner_resolves_reads_and_deletes_a_report(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);
        $this->actingAs($user)->report(['screenshot' => UploadedFile::fake()->image('s.png')])->assertCreated();
        $report = IssueReport::firstOrFail();
        $admin = fn () => $this->actingAs($this->owner)->from(route('admin.issue-reports.index', ['locale' => 'en']));

        $admin()->patch(route('admin.issue-reports.update', ['locale' => 'en', 'report' => $report]), ['resolved' => 1])->assertRedirect();
        $report->refresh();
        $this->assertNotNull($report->resolved_at);
        $this->assertNotNull($report->read_at);

        // Resolved reports leave the default "open" list.
        $this->actingAs($this->owner)->get(route('admin.issue-reports.index', ['locale' => 'en']))->assertDontSee('The add to cart button does nothing.');
        $this->actingAs($this->owner)->get(route('admin.issue-reports.index', ['locale' => 'en', 'filter' => 'resolved']))->assertSee('The add to cart button does nothing.');

        $admin()->patch(route('admin.issue-reports.update', ['locale' => 'en', 'report' => $report]), ['read' => 0])->assertRedirect();
        $this->assertNull($report->fresh()->read_at);

        $path = $report->screenshot_path;
        $admin()->delete(route('admin.issue-reports.destroy', ['locale' => 'en', 'report' => $report]))->assertRedirect();
        $this->assertSame(0, IssueReport::count());
        Storage::disk(IssueReport::DISK)->assertMissing($path);
    }

    public function test_owner_chooses_the_group(): void
    {
        $this->actingAs($this->owner)
            ->put(route('admin.issue-reports.settings', ['locale' => 'en']), ['audience' => 'users'])
            ->assertRedirect();
        $this->assertSame('users', IssueReporting::audience());

        $this->actingAs($this->owner)
            ->put(route('admin.issue-reports.settings', ['locale' => 'en']), ['audience' => 'robots'])
            ->assertSessionHasErrors('audience');
        $this->assertSame('users', IssueReporting::audience());
    }

    public function test_owner_switches_it_on_for_one_person(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Ali', 'email' => 'ali@example.com']);

        $this->actingAs($this->owner)->put(route('admin.users.update', ['locale' => 'en', 'user' => $customer]), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'role' => 'customer', 'can_report_issues' => '1',
        ])->assertRedirect();
        $this->assertTrue($customer->fresh()->can_report_issues);

        $this->actingAs($this->owner)->get(route('admin.issue-reports.index', ['locale' => 'en']))->assertSee('ali@example.com');

        $this->actingAs($this->owner)->put(route('admin.users.update', ['locale' => 'en', 'user' => $customer]), [
            'name' => 'Ali', 'email' => 'ali@example.com', 'role' => 'customer', 'can_report_issues' => '0',
        ])->assertRedirect();
        $this->assertFalse($customer->fresh()->can_report_issues);
    }

    public function test_sidebar_counts_unread_reports_for_the_owner(): void
    {
        $user = User::factory()->create(['can_report_issues' => true]);
        $this->actingAs($user)->report()->assertCreated();

        $this->actingAs($this->owner)->get(route('admin.dashboard', ['locale' => 'en']))
            ->assertSee(route('admin.issue-reports.index', ['locale' => 'en']), false);
    }
}
