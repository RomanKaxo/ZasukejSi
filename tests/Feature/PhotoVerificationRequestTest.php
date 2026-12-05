<?php

namespace Tests\Feature;

use App\Livewire\PhotosManager;
use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\IsolatedFakeDisks;
use Tests\TestCase;

/**
 * Client request 5. 12. 2026: the verification is a PHOTO (not a video) and the
 * request must reach the administrators. The proof photo lives in the private
 * `verification-photo` collection; only admins can open it.
 *
 * Needs no GD: images are a 1x1 PNG written as bytes, conversions are faked.
 */
class PhotoVerificationRequestTest extends TestCase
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

    /** @return array{0: User, 1: Media} provider with a main photo, public profile */
    private function providerWithMain(): array
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        $profile = Profile::factory()->create([
            'user_id' => $user->id,
            'display_name' => 'Angela Testovaci',
            'age' => 25,
            'city' => null,
            'country_code' => 'cz',
            'status' => 'approved',
            'is_public' => true,
        ]);
        $main = $profile->addMedia($this->png('main.png'))
            ->withCustomProperties(['is_main' => true])
            ->toMediaCollection('profile-images');

        return [$user->refresh(), $main];
    }

    private function manager(User $user)
    {
        return Livewire::actingAs($user->fresh())->test(PhotosManager::class);
    }

    private function admin(): User
    {
        $admin = User::factory()->create(['email_verified_at' => now()]);
        $admin->syncRoles(['admin']);

        return $admin;
    }

    public function test_a_request_needs_a_verification_photo(): void
    {
        [$user, $main] = $this->providerWithMain();

        $this->manager($user)->call('requestVerification')->assertHasErrors(['verificationImage' => 'required']);

        $this->assertNull($main->fresh()->getCustomProperty('verification_status'));
        $this->assertNull($user->profile->fresh()->getVerificationPhoto());
    }

    public function test_the_request_stores_a_private_proof_photo_and_creates_the_pending_request(): void
    {
        [$user, $main] = $this->providerWithMain();

        $this->manager($user)
            ->set('verificationImage', $this->png('selfie-me.png'))
            ->call('requestVerification')
            ->assertHasNoErrors()
            ->assertSet('verificationImage', null);

        $profile = $user->profile->fresh();
        $proof = $profile->getVerificationPhoto();
        $this->assertNotNull($proof);
        $this->assertSame('verification-photo', $proof->collection_name);
        $this->assertSame('profile-media', $proof->disk);
        $this->assertSame('image/png', $proof->mime_type);
        // The stored file name is random: nothing of the upload's own name.
        $this->assertStringNotContainsString('selfie', $proof->file_name);
        Storage::disk('profile-media')->assertExists($proof->getPathRelativeToRoot());
        Storage::disk('public')->assertMissing($proof->getPathRelativeToRoot());

        // The admin queue reads the properties of the main photo.
        $main = $main->fresh();
        $this->assertSame('pending', $main->getCustomProperty('verification_status'));
        $this->assertNotNull($main->getCustomProperty('verification_requested_at'));
        $this->assertSame($proof->id, $main->getCustomProperty('verification_photo_id'));
        $this->assertSame(1, Media::where('collection_name', 'profile-images')
            ->whereJsonContains('custom_properties->verification_status', 'pending')->count());

        // The proof is not part of the public gallery.
        $this->assertSame([$main->id], $profile->getAllImages()->modelKeys());
    }

    public function test_the_owner_sees_only_a_neutral_submitted_state_and_never_a_url(): void
    {
        [$user] = $this->providerWithMain();

        $html = $this->manager($user)
            ->set('verificationImage', $this->png())
            ->call('requestVerification')
            ->assertSee(__('front.profiles.photos.verification_pending_badge'))
            ->html();

        $proof = $user->profile->fresh()->getVerificationPhoto();
        $this->assertStringNotContainsString($proof->file_name, $html);
        $this->assertStringNotContainsString('/media/'.$proof->id.'/', $html);

        // No route serves it to the owner, to a visitor or to a member.
        $url = $proof->getUrl();
        $this->actingAs($user)->get($url)->assertNotFound();
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['gender' => 'male']))->get($url)->assertNotFound();
        $this->get(route('admin.verification-photo', $proof))->assertForbidden();
    }

    public function test_only_an_admin_can_open_the_proof_photo(): void
    {
        [$user] = $this->providerWithMain();
        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification');
        $proof = $user->profile->fresh()->getVerificationPhoto();
        $url = route('admin.verification-photo', $proof);

        auth()->logout();
        $this->get($url)->assertRedirect();
        $this->actingAs($user)->get($url)->assertForbidden();

        $response = $this->actingAs($this->admin())->get($url)->assertOk();
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));

        // The route serves proof photos only, never an ordinary profile photo.
        $main = $user->profile->getMedia('profile-images')->first();
        $this->get(route('admin.verification-photo', $main))->assertNotFound();
    }

    public function test_requesting_again_while_pending_or_verified_is_refused(): void
    {
        [$user, $main] = $this->providerWithMain();
        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification');
        $first = $user->profile->fresh()->getVerificationPhoto();

        $this->manager($user)->set('verificationImage', $this->png('second.png'))->call('requestVerification');
        $this->assertSame($first->id, $user->profile->fresh()->getVerificationPhoto()->id);
        $this->assertSame('pending', $main->fresh()->getCustomProperty('verification_status'));

        $main->fresh()->setCustomProperty('verification_status', 'verified')->save();
        $this->manager($user)->set('verificationImage', $this->png('third.png'))->call('requestVerification');
        $this->assertSame($first->id, $user->profile->fresh()->getVerificationPhoto()->id);
        $this->assertSame('verified', $main->fresh()->getCustomProperty('verification_status'));
    }

    public function test_a_rejected_request_can_be_resubmitted_with_a_new_photo(): void
    {
        [$user, $main] = $this->providerWithMain();
        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification');
        $old = $user->profile->fresh()->getVerificationPhoto();

        $main = $main->fresh();
        $main->setCustomProperty('verification_status', 'rejected');
        $main->setCustomProperty('rejected_at', now()->toISOString());
        $main->setCustomProperty('rejected_by', 1);
        $main->save();

        // The rejected state offers "try again" and still needs a NEW photo.
        $this->manager($user)->assertSee(__('front.profiles.photos.rejected_title'))
            ->call('requestVerification')->assertHasErrors(['verificationImage' => 'required']);
        $this->assertSame('rejected', $main->fresh()->getCustomProperty('verification_status'));

        $this->manager($user)->set('verificationImage', $this->png('again.png'))
            ->call('requestVerification')->assertHasNoErrors();

        $main = $main->fresh();
        $new = $user->profile->fresh()->getVerificationPhoto();
        $this->assertSame('pending', $main->getCustomProperty('verification_status'));
        $this->assertNull($main->getCustomProperty('rejected_at'));
        $this->assertSame($new->id, $main->getCustomProperty('verification_photo_id'));
        $this->assertNotSame($old->id, $new->id);
        // Single file: the old proof is gone, not kept next to the new one.
        $this->assertNull(Media::find($old->id));
        $this->assertSame(1, Media::where('collection_name', 'verification-photo')->count());
    }

    public function test_only_images_up_to_20_mb_are_accepted_as_a_proof_photo(): void
    {
        [$user, $main] = $this->providerWithMain();

        foreach ([
            UploadedFile::fake()->createWithContent('v.mp4', 'not-an-image'),
            UploadedFile::fake()->createWithContent('x.pdf', '%PDF-1.4'),
            UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>'),
            UploadedFile::fake()->create('big.png', 20481, 'image/png'),
        ] as $file) {
            $this->manager($user)->set('verificationImage', $file)->call('requestVerification')
                ->assertHasErrors('verificationImage');
        }

        $this->assertNull($main->fresh()->getCustomProperty('verification_status'));
        $this->assertSame(0, Media::where('collection_name', 'verification-photo')->count());
    }

    public function test_a_provider_without_a_main_photo_cannot_request_verification(): void
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        Profile::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_public' => true]);

        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification');

        $this->assertSame(0, Media::where('collection_name', 'verification-photo')->count());
    }

    public function test_the_request_on_an_unflagged_legacy_main_photo_flags_it_so_approval_can_set_the_badge(): void
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        $profile = Profile::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_public' => true]);
        $legacy = $profile->addMedia($this->png('legacy.png'))->toMediaCollection('profile-images');

        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification')->assertHasNoErrors();

        $this->assertTrue($legacy->fresh()->getCustomProperty('is_main'));
        $this->assertSame('pending', $legacy->fresh()->getCustomProperty('verification_status'));
    }

    public function test_deleting_the_photo_with_the_request_removes_the_orphan_proof_photo(): void
    {
        [$user, $main] = $this->providerWithMain();
        $this->manager($user)->set('verificationImage', $this->png())->call('requestVerification');
        $proof = $user->profile->fresh()->getVerificationPhoto();

        $this->manager($user)->call('removeExistingImage', $main->id);

        $this->assertNull(Media::find($main->id));
        $this->assertNull(Media::find($proof->id));
        Storage::disk('profile-media')->assertMissing($proof->getPathRelativeToRoot());
    }

    public function test_the_verification_modal_has_a_photo_tile_and_no_video_input(): void
    {
        [$user] = $this->providerWithMain();

        $html = $this->manager($user)->html();

        $this->assertStringContainsString('id="verification-photo-input"', $html);
        $this->assertStringContainsString('wire:model="verificationImage"', $html);
        $this->assertStringContainsString(__('front.profiles.photos.verify_photo_add_line2'), $html);
        // The modal tile no longer triggers the profile-video upload; that stays a separate section.
        $modal = substr($html, strpos($html, 'verification-dialog'));
        $modal = substr($modal, 0, strpos($modal, '</template>'));
        $this->assertStringNotContainsString('video-upload-input', $modal);
        $this->assertStringContainsString('id="video-upload-input"', $html);
        $this->assertStringContainsString('wire:model="video"', $html);
    }

    public function test_a_rejected_provider_can_open_the_modal_to_try_again(): void
    {
        [$user, $main] = $this->providerWithMain();
        $main->setCustomProperty('verification_status', 'rejected')->save();

        $html = $this->manager($user)->html();

        $this->assertStringContainsString('id="verification-photo-input"', $html);
        $this->assertStringContainsString(__('front.profiles.photos.try_again'), $html);
    }
}
