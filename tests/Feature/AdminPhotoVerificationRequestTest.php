<?php

namespace Tests\Feature;

use App\Filament\Resources\PhotoVerificationResource;
use App\Filament\Resources\PhotoVerificationResource\Pages\ListPhotoVerifications;
use App\Filament\Resources\PhotoVerificationResource\Pages\ViewPhotoVerification;
use App\Livewire\PhotosManager;
use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Concerns\IsolatedFakeDisks;
use Tests\TestCase;

/**
 * Client request 5. 12. 2026: a verification request made with a PHOTO appears
 * in the admin queue with the main photo and the proof photo, can be approved
 * and rejected (single and bulk) and a rejected provider can resubmit.
 *
 * Runs on PHP with intl (Filament). No GD: images are a 1x1 PNG, conversions faked.
 */
class AdminPhotoVerificationRequestTest extends TestCase
{
    use IsolatedFakeDisks;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->fakeDisksInOwnDirectory('local', 'public', 'profile-media');
        Queue::fake();
    }

    private function png(string $name = 'proof.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
        );
    }

    /** @return array{0: User, 1: Media} */
    private function providerWithMain(): array
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        $profile = Profile::factory()->create([
            'user_id' => $user->id,
            'display_name' => ['cs' => 'Audit Foto Profil', 'en' => 'Audit Foto Profil'],
            'status' => 'approved',
            'is_public' => true,
        ]);
        $main = $profile->addMedia($this->png('main.png'))
            ->withCustomProperties(['is_main' => true])
            ->toMediaCollection('profile-images');

        return [$user->refresh(), $main];
    }

    private function submit(User $user, string $name = 'proof.png'): void
    {
        Livewire::actingAs($user->fresh())->test(PhotosManager::class)
            ->set('verificationImage', $this->png($name))
            ->call('requestVerification')
            ->assertHasNoErrors();
    }

    private function actAsAdmin(): void
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->syncRoles(['admin', 'super_admin']);
        $this->actingAs($admin->fresh());
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_the_pending_request_appears_in_the_queue_with_both_photos(): void
    {
        [$user, $main] = $this->providerWithMain();
        $this->submit($user);
        $proof = $user->profile->fresh()->getVerificationPhoto();
        $this->actAsAdmin();

        $this->assertSame('1', PhotoVerificationResource::getNavigationBadge());

        $list = Livewire::test(ListPhotoVerifications::class)->assertCanSeeTableRecords([$main]);
        $html = $list->html();
        $this->assertStringContainsString(route('admin.verification-photo', $proof->id), $html);
        $this->assertStringContainsString('/media/'.$main->id.'/', $html);

        $view = Livewire::test(ViewPhotoVerification::class, ['record' => $main->getKey()])
            ->assertSee('Audit Foto Profil')
            ->assertSee(__('filament.pages.photo_verifications.verification_photo'));
        $this->assertStringContainsString(route('admin.verification-photo', $proof->id), $view->html());
        $this->assertStringContainsString('/media/'.$main->id.'/', $view->html());
    }

    public function test_approving_sets_the_profile_badge_and_the_owner_cannot_resubmit(): void
    {
        [$user, $main] = $this->providerWithMain();
        $this->submit($user);
        $this->actAsAdmin();

        Livewire::test(ViewPhotoVerification::class, ['record' => $main->getKey()])
            ->callAction('approve')
            ->assertHasNoActionErrors();

        $this->assertSame('verified', $main->fresh()->getCustomProperty('verification_status'));
        $this->assertNotNull($user->profile->fresh()->verified_at);
        $this->assertNull(PhotoVerificationResource::getNavigationBadge());

        // A verified profile cannot file a second request.
        $proof = $user->profile->fresh()->getVerificationPhoto();
        Livewire::actingAs($user->fresh())->test(PhotosManager::class)
            ->set('verificationImage', $this->png('again.png'))->call('requestVerification');
        $this->assertSame($proof->id, $user->profile->fresh()->getVerificationPhoto()->id);
    }

    public function test_rejecting_clears_the_badge_and_the_owner_can_resubmit_into_the_queue(): void
    {
        [$user, $main] = $this->providerWithMain();
        $user->profile->update(['verified_at' => now()]);
        $this->submit($user);
        $this->actAsAdmin();

        Livewire::test(ViewPhotoVerification::class, ['record' => $main->getKey()])->callAction('reject');

        $this->assertSame('rejected', $main->fresh()->getCustomProperty('verification_status'));
        $this->assertNull($user->profile->fresh()->verified_at);

        $this->submit($user, 'second.png');
        $this->actAsAdmin();

        $this->assertSame('pending', $main->fresh()->getCustomProperty('verification_status'));
        $this->assertSame('1', PhotoVerificationResource::getNavigationBadge());
        Livewire::test(ListPhotoVerifications::class)->assertCanSeeTableRecords([$main]);
    }

    public function test_bulk_approve_and_bulk_reject_keep_working(): void
    {
        [$userA, $mainA] = $this->providerWithMain();
        [$userB, $mainB] = $this->providerWithMain();
        $this->submit($userA);
        $this->submit($userB);
        $this->actAsAdmin();

        Livewire::test(ListPhotoVerifications::class)
            ->callTableBulkAction('approveSelected', [$mainA]);
        $this->assertSame('verified', $mainA->fresh()->getCustomProperty('verification_status'));
        $this->assertNotNull($userA->profile->fresh()->verified_at);

        Livewire::test(ListPhotoVerifications::class)
            ->callTableBulkAction('rejectSelected', [$mainB]);
        $this->assertSame('rejected', $mainB->fresh()->getCustomProperty('verification_status'));
        $this->assertNull($userB->profile->fresh()->verified_at);
    }

    public function test_an_older_request_without_a_proof_photo_still_renders(): void
    {
        [$user, $main] = $this->providerWithMain();
        $main->setCustomProperty('verification_status', 'pending')->save();
        $this->actAsAdmin();

        Livewire::test(ListPhotoVerifications::class)->assertCanSeeTableRecords([$main]);
        Livewire::test(ViewPhotoVerification::class, ['record' => $main->getKey()])
            ->assertSee(__('filament.pages.photo_verifications.no_verification_photo'));
    }
}
