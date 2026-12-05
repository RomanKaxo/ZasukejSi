<?php

namespace Tests\Feature;

use App\Livewire\FavoriteButton;
use App\Livewire\PhotosManager;
use App\Livewire\ProfileList;
use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\Concerns\IsolatedFakeDisks;
use Tests\TestCase;

/**
 * Client request 5. 12. 2026 (/account/photos): the main photo and the other
 * photos are two separate functions. Deleting the main photo leaves the main
 * slot empty (nothing is promoted), the main photo is added into its own slot
 * and "Add more" adds only to the other photos.
 *
 * Needs no GD: the images are a 1x1 PNG written as bytes, conversions are faked.
 */
class PhotosMainSlotTest extends TestCase
{
    use IsolatedFakeDisks;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::findOrCreate('admin', 'web');
        $this->fakeDisksInOwnDirectory('local', 'public', 'profile-media');
        Queue::fake();
    }

    private function png(string $name = 'photo.png'): UploadedFile
    {
        return UploadedFile::fake()->createWithContent(
            $name,
            base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==')
        );
    }

    private function provider(array $profile = []): User
    {
        $user = User::factory()->create(['gender' => 'female', 'email_verified_at' => now()]);

        Profile::factory()->create(array_merge([
            'user_id' => $user->id,
            'display_name' => 'Angela Testovaci',
            'age' => 25,
            'city' => null,
            'country_code' => 'cz',
            'status' => 'approved',
            'is_public' => true,
        ], $profile));

        return $user->refresh();
    }

    /** @param array<string, mixed>|null $props null = no custom properties at all (legacy rows) */
    private function photo(Profile $profile, string $name, ?array $props): Media
    {
        $adder = $profile->addMedia($this->png($name));
        if ($props !== null) {
            $adder->withCustomProperties($props);
        }

        return $adder->toMediaCollection('profile-images');
    }

    private function manager(User $user)
    {
        return Livewire::actingAs($user->fresh())->test(PhotosManager::class);
    }

    public function test_deleting_the_main_photo_leaves_the_main_slot_empty(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $main = $this->photo($profile, 'main.png', ['is_main' => true]);
        $second = $this->photo($profile, 'second.png', ['is_main' => false]);
        $third = $this->photo($profile, 'third.png', ['is_main' => false]);

        $component = $this->manager($user)
            ->assertSet('mainPhoto.id', $main->id)
            ->call('removeExistingImage', $main->id)
            ->assertSet('mainPhoto', null);

        // Before the fix the next photo was promoted into the main slot.
        $remaining = $profile->fresh()->getMedia('profile-images');
        $this->assertSame([$second->id, $third->id], $remaining->pluck('id')->all());
        $this->assertSame([false, false], $remaining->map(fn ($m) => $m->getCustomProperty('is_main'))->all());
        $this->assertSame([$second->id, $third->id], $component->get('otherPhotos')->pluck('id')->all());

        // The empty slot offers "add main photo"; verification needs a main photo.
        $component->assertSee(__('front.profiles.photos.add_main_line2'))
            ->assertDontSee(__('front.profiles.photos.verify_title'))
            ->assertSee(__('front.profiles.photos.upload_first_title'));

        // After a reload the slot is still empty.
        $this->manager($user)->assertSet('mainPhoto', null)->assertCount('otherPhotos', 2);
    }

    public function test_deleting_the_only_photo_and_a_non_main_photo(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $main = $this->photo($profile, 'main.png', ['is_main' => true]);
        $other = $this->photo($profile, 'other.png', ['is_main' => false]);

        $this->manager($user)->call('removeExistingImage', $other->id)->assertSet('mainPhoto.id', $main->id);
        $this->manager($user)->call('removeExistingImage', $main->id)->assertSet('mainPhoto', null)->assertCount('otherPhotos', 0);
        $this->assertSame(0, $profile->fresh()->getMedia('profile-images')->count());
    }

    public function test_photos_without_the_flag_keep_their_first_photo_as_main_and_delete_leaves_it_empty(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $first = $this->photo($profile, 'first.png', null);
        $second = $this->photo($profile, 'second.png', null);
        $third = $this->photo($profile, 'third.png', null);

        // Legacy/seeded rows: shown as before (first photo = main).
        $this->manager($user)->assertSet('mainPhoto.id', $first->id)->call('removeExistingImage', $first->id)
            ->assertSet('mainPhoto', null);

        // The remaining photos are pinned as "other", not promoted on the next load.
        $this->assertSame([false, false], $profile->fresh()->getMedia('profile-images')
            ->map(fn ($m) => $m->getCustomProperty('is_main'))->all());
        $this->manager($user)->assertSet('mainPhoto', null)->assertCount('otherPhotos', 2);
    }

    public function test_main_photo_upload_sets_is_main_and_leaves_the_other_photos_alone(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $other = $this->photo($profile, 'other.png', ['is_main' => false]);

        $this->manager($user)
            ->assertSet('mainPhoto', null)
            ->set('mainImage', $this->png('chosen.png'))
            ->assertHasNoErrors()
            ->assertSet('mainImage', null);

        $images = $profile->fresh()->getMedia('profile-images');
        $this->assertCount(2, $images);
        $main = $images->first(fn ($m) => $m->getCustomProperty('is_main'));
        $this->assertNotNull($main);
        $this->assertSame('chosen.png', $main->name);
        $this->assertFalse($other->fresh()->getCustomProperty('is_main'));
        // Public pages lead with the new main photo.
        $this->assertSame($main->id, $profile->fresh()->getAllImages()->first()->id);
    }

    public function test_main_photo_upload_demotes_an_existing_main_instead_of_deleting_it(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $old = $this->photo($profile, 'old.png', ['is_main' => true]);

        $this->manager($user)->set('mainImage', $this->png('new.png'))->assertHasNoErrors();

        $this->assertCount(2, $profile->fresh()->getMedia('profile-images'));
        $this->assertFalse($old->fresh()->getCustomProperty('is_main'));
        $this->assertSame(1, $profile->fresh()->getMedia('profile-images')
            ->filter(fn ($m) => $m->getCustomProperty('is_main'))->count());
    }

    public function test_add_more_adds_only_to_the_other_photos_even_when_the_profile_has_no_photos(): void
    {
        $user = $this->provider();
        $profile = $user->profile;

        $component = $this->manager($user)
            ->set('images', [$this->png('a.png'), $this->png('b.png')])
            ->call('uploadImages')
            ->assertHasNoErrors();

        // Before the fix the first upload silently became the main photo.
        $component->assertSet('mainPhoto', null)->assertCount('otherPhotos', 2);
        $this->assertSame([false, false], $profile->fresh()->getMedia('profile-images')
            ->map(fn ($m) => $m->getCustomProperty('is_main'))->all());
    }

    public function test_set_as_main_still_promotes_one_of_the_other_photos(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $main = $this->photo($profile, 'main.png', ['is_main' => true]);
        $other = $this->photo($profile, 'other.png', ['is_main' => false]);

        $this->manager($user)->call('setAsMainPhoto', $other->id)->assertSet('mainPhoto.id', $other->id);

        $this->assertTrue($other->fresh()->getCustomProperty('is_main'));
        $this->assertFalse($main->fresh()->getCustomProperty('is_main'));
    }

    public function test_the_twenty_photo_cap_applies_to_the_main_slot_and_to_add_more(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        for ($i = 0; $i < PhotosManager::MAX_PHOTOS; $i++) {
            $this->photo($profile, "p{$i}.png", ['is_main' => false]);
        }

        $this->manager($user)->set('mainImage', $this->png('x.png'))->assertHasErrors('mainImage');
        $this->manager($user)->set('images', [$this->png('y.png')])->call('uploadImages')->assertHasErrors('images');
        $this->assertCount(PhotosManager::MAX_PHOTOS, $profile->fresh()->getMedia('profile-images'));
    }

    public function test_main_photo_upload_rejects_non_images_and_another_users_media_is_untouched(): void
    {
        $user = $this->provider();
        $intruder = $this->provider(['display_name' => 'Cizi']);
        $foreign = $this->photo($intruder->profile, 'foreign.png', ['is_main' => true]);

        $this->manager($user)
            ->set('mainImage', UploadedFile::fake()->createWithContent('x.pdf', '%PDF-1.4 fake'))
            ->assertHasErrors('mainImage');
        $this->assertCount(0, $user->profile->fresh()->getMedia('profile-images'));

        // Ownership: deleting by another user's media id changes nothing.
        $this->manager($user)->call('removeExistingImage', $foreign->id);
        $this->assertNotNull($foreign->fresh());
        $this->assertTrue($foreign->fresh()->getCustomProperty('is_main'));
    }

    public function test_public_pages_fall_back_to_the_first_photo_when_no_photo_is_main(): void
    {
        $user = $this->provider();
        $profile = $user->profile;
        $first = $this->photo($profile, 'first.png', ['is_main' => false]);
        $this->photo($profile, 'second.png', ['is_main' => false]);

        $this->assertSame($first->id, $profile->fresh()->getAllImages()->first()->id);
        $this->assertSame($first->getUrl(), $profile->fresh()->getFirstImageUrl());
        $this->assertSame($first->getUrl(), $profile->fresh()->getFirstImageThumbUrl());

        // Listing card: the slideshow starts with the first photo and renders.
        $html = Livewire::test(ProfileList::class)->assertSee('Angela Testovaci')->html();
        preg_match("/data-image-urls='([^']*)'/", $html, $match);
        $urls = json_decode(html_entity_decode($match[1] ?? '[]'), true);
        $this->assertStringContainsString('/media/'.$first->id.'/', $urls[0] ?? '');

        // Detail page (gallery + slider) and the owner's account pages never break.
        auth()->logout();
        $this->get(route('profiles.show', $profile->id))->assertOk()->assertSee('Angela Testovaci');
        $this->actingAs($user)->get('/account/photos')->assertOk();
        $this->get(route('account.dashboard'))->assertOk();

        // Favourites of a member and the homepage (slider, cards) too.
        $member = User::factory()->create(['gender' => 'male', 'email_verified_at' => now()]);
        Livewire::actingAs($member)->test(FavoriteButton::class, ['profile' => $profile])->call('toggleFavorite');
        $this->actingAs($member)->get(route('account.member.favorites'))->assertOk()
            ->assertSee('Angela Testovaci')->assertSee($first->getUrl('thumb'), false);
        $this->get('/')->assertOk();
    }

    public function test_listing_still_renders_a_profile_without_any_photo(): void
    {
        $user = $this->provider();
        $this->manager($user)->assertSet('mainPhoto', null)->assertSee(__('front.profiles.photos.add_main_line1'));

        Livewire::test(ProfileList::class)->assertOk();
        $this->get(route('profiles.show', $user->profile->id))->assertOk();
    }
}
