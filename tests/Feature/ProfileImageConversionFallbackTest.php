<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\IsolatedFakeDisks;
use Tests\TestCase;

/**
 * Client recording 5. 12. 2026: the "VIP" photo in the account sidebar was a
 * broken image. Conversions (thumb/medium) are queued; where no worker runs, or
 * the files are missing, every helper must serve the original instead.
 *
 * Needs no GD: the photo is a 1x1 PNG written as bytes, conversions are faked.
 */
class ProfileImageConversionFallbackTest extends TestCase
{
    use IsolatedFakeDisks;
    use RefreshDatabase;

    private const ORIGINAL = 'original-bytes';

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        $this->fakeDisksInOwnDirectory('public', 'profile-media');
        Queue::fake();
    }

    /** @return array{0: User, 1: Media} owner and a photo whose conversions were NOT generated */
    private function ownerWithPhoto(): array
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);
        $profile = Profile::factory()->create(['user_id' => $user->id, 'status' => 'approved', 'is_public' => true]);
        $media = $profile->addMedia(UploadedFile::fake()->createWithContent('own.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')))
            ->withCustomProperties(['is_main' => true])
            ->toMediaCollection('profile-images');
        Storage::disk('profile-media')->put($media->getPathRelativeToRoot(), self::ORIGINAL);

        return [$user->refresh(), $media->fresh()];
    }

    private function flagGenerated(Media $media, bool $withFiles): void
    {
        $media->forceFill(['generated_conversions' => ['thumb' => true, 'medium' => true]])->save();
        if ($withFiles) {
            foreach (['thumb', 'medium'] as $name) {
                Storage::disk('profile-media')->put($media->getPathRelativeToRoot($name), "{$name}-bytes");
            }
        }
    }

    public function test_helpers_return_the_original_url_while_conversions_are_not_generated(): void
    {
        [$user, $media] = $this->ownerWithPhoto();
        $profile = $user->profile->fresh();

        $this->assertSame($media->getUrl(), $profile->getFirstImageUrl('medium'));
        $this->assertSame($media->getUrl(), $profile->getFirstImageUrl('thumb'));
        $this->assertSame($media->getUrl(), $profile->getFirstImageThumbUrl());
        $this->assertSame($media->getUrl(), $media->getUrl('thumb'));
        $this->assertStringNotContainsString('conversion=', $profile->getFirstImageUrl('medium'));
        // Spatie's own model class goes through the same URL generator.
        $base = \Spatie\MediaLibrary\MediaCollections\Models\Media::findOrFail($media->id);
        $this->assertSame($media->getUrl(), $base->getUrl('medium'));

        $this->actingAs($user)->get($profile->getFirstImageUrl('medium'))->assertOk();
    }

    public function test_a_conversion_flagged_as_generated_but_missing_on_disk_serves_the_original(): void
    {
        [$user, $media] = $this->ownerWithPhoto();
        $this->flagGenerated($media, withFiles: false);

        $url = $user->profile->fresh()->getFirstImageUrl('medium');
        $this->assertStringContainsString('conversion=medium', $url);

        // Before the fix this was a 404, i.e. a broken <img> with only its alt text.
        $response = $this->actingAs($user)->get($url)->assertOk();
        $this->assertSame(self::ORIGINAL, file_get_contents($response->baseResponse->getFile()->getPathname()));
    }

    public function test_an_existing_conversion_is_still_served_and_privacy_is_unchanged(): void
    {
        [$user, $media] = $this->ownerWithPhoto();
        $this->flagGenerated($media, withFiles: true);
        $url = $user->profile->fresh()->getFirstImageUrl('medium');

        $response = $this->actingAs($user)->get($url)->assertOk();
        $this->assertSame('medium-bytes', file_get_contents($response->baseResponse->getFile()->getPathname()));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        // The fallback does not open anything up: not-public profiles stay hidden.
        $user->profile->update(['status' => 'pending', 'is_public' => false]);
        auth()->logout();
        $this->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create(['gender' => 'male']))->get($url)->assertNotFound();
    }

    public function test_the_account_sidebar_image_is_never_a_broken_link(): void
    {
        [$user, $media] = $this->ownerWithPhoto();

        // 1) conversions never generated (no queue worker): the original is used.
        $html = $this->actingAs($user)->get('/account/photos')->assertOk()->getContent();
        $this->assertSame(1, preg_match('/<img\s+src="([^"]+)"\s+alt="VIP"/', $html, $m));
        $this->assertSame($media->getUrl(), html_entity_decode($m[1]));
        $this->get(html_entity_decode($m[1]))->assertOk();

        // 2) generated flag set but files missing: still resolves to a real image.
        $this->flagGenerated($media, withFiles: false);
        $html = $this->get('/account/photos')->assertOk()->getContent();
        preg_match('/<img\s+src="([^"]+)"\s+alt="VIP"/', $html, $m);
        $this->get(html_entity_decode($m[1]))->assertOk();
    }
}
