<?php

namespace Tests\Feature;

use App\Livewire\ReportProfileModal;
use App\Models\Profile;
use App\Models\ProfileReport;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Audit 1. 12. 2026, M4: screenshots attached to profile reports (also from
 * anonymous visitors) were stored on the public disk.
 */
class ReportScreenshotPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private function report(): ProfileReport
    {
        Storage::fake('local');
        Storage::fake('public');

        $profile = Profile::factory()->for(User::factory()->create(['gender' => 'female']))
            ->create(['status' => 'approved', 'is_public' => true]);

        Livewire::test(ReportProfileModal::class)
            ->call('show', $profile->id)
            ->set('email', 'reporter@example.com')
            ->set('message', 'Test')
            ->set('screenshot', UploadedFile::fake()->image('shot.png'))
            ->call('submit')
            ->assertHasNoErrors();

        return ProfileReport::firstOrFail();
    }

    public function test_the_screenshot_is_stored_privately(): void
    {
        $report = $this->report();

        Storage::disk('local')->assertExists($report->screenshot_path);
        Storage::disk('public')->assertMissing($report->screenshot_path);
    }

    public function test_only_an_admin_can_open_the_screenshot(): void
    {
        $report = $this->report();
        $url = route('admin.report-screenshot', $report);

        $this->get($url)->assertRedirect();

        $member = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);
        $this->actingAs($member)->get($url)->assertForbidden();

        $this->seed(RoleSeeder::class);
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->syncRoles(['admin']);
        $this->actingAs($admin)->get($url)->assertOk();
    }

    public function test_the_migration_moves_old_public_screenshots(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        Storage::disk('public')->put('profile-reports/old.png', 'png-bytes');

        $profile = Profile::factory()->for(User::factory()->create(['gender' => 'female']))->create();
        ProfileReport::create([
            'profile_id' => $profile->id,
            'email' => 'old@example.com',
            'message' => 'Old',
            'screenshot_path' => 'profile-reports/old.png',
        ]);

        (require database_path('migrations/2026_12_01_000003_move_report_screenshots_to_private_disk.php'))->up();

        Storage::disk('public')->assertMissing('profile-reports/old.png');
        Storage::disk('local')->assertExists('profile-reports/old.png');
    }
}
