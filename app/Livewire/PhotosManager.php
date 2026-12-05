<?php

namespace App\Livewire;

use App\Models\Media;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class PhotosManager extends Component
{
    use WithFileUploads;

    // Image upload properties
    public $images = [];

    // Upload into the (empty) main photo slot: a function of its own, apart from "Add more".
    public $mainImage = null;

    // Proof photo of the verification request, kept as a temporary upload until it is submitted.
    public $verificationImage = null;

    public $existingImages = [];

    // Video upload properties
    public $video = null;

    public $existingVideo = null;

    // Profile state
    public $hasProfile = false;

    // Main photo (first photo or selected main)
    public $mainPhoto = null;

    // Other photos (all except main)
    public $otherPhotos = [];

    // Verification status constants
    public const STATUS_PENDING = 'pending';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    /** Maximum number of images a single profile may store. */
    public const MAX_PHOTOS = 20;

    public function mount()
    {
        // Get user with profile relationship loaded
        $user = User::with('profile')->find(Auth::id());
        $profile = $user->profile;

        // Set profile state
        $this->hasProfile = ! is_null($profile);

        // Load existing images if profile exists
        if ($profile) {
            $this->loadImages($profile);
            $this->loadVideo($profile);
        }
    }

    protected function loadImages($profile)
    {
        $allImages = $profile->getMedia('profile-images');
        $this->existingImages = $allImages;

        $this->mainPhoto = $this->resolveMainPhoto($allImages);

        // Other photos are all except main (re-indexed so Blade loops behave)
        $this->otherPhotos = $allImages->filter(function ($media) {
            return $this->mainPhoto ? $media->id !== $this->mainPhoto->id : true;
        })->values();
    }

    /**
     * The photo flagged as main, or null when the main slot is empty.
     *
     * Deleting the main photo leaves the slot empty on purpose (nothing is
     * promoted). shortcut: a profile whose photos never carried the flag
     * (seeded, admin-uploaded) keeps showing its first photo as main, the same
     * as the public pages do; upload/delete write the flag explicitly.
     *
     * @param  Collection<int, Media>  $images
     */
    protected function resolveMainPhoto(Collection $images): ?Media
    {
        $flagged = $images->first(fn ($media) => $media->getCustomProperty('is_main', false));

        if ($flagged || $images->contains(fn ($media) => $media->hasCustomProperty('is_main'))) {
            return $flagged;
        }

        return $images->first();
    }

    /**
     * Number of images the profile can still upload.
     */
    public function remainingPhotoSlots(): int
    {
        $user = Auth::user();

        if (! $user || ! $user->profile) {
            return 0;
        }

        return max(0, self::MAX_PHOTOS - $user->profile->getMedia('profile-images')->count());
    }

    public function setAsMainPhoto($mediaId)
    {
        $user = Auth::user();
        if (! $user->profile) {
            return;
        }

        $media = $user->profile->getMedia('profile-images')->firstWhere('id', $mediaId);
        if (! $media) {
            return;
        }

        // Remove main flag from all photos
        $user->profile->getMedia('profile-images')->each(function ($media) {
            $media->setCustomProperty('is_main', false);
            $media->save();
        });

        // Set new main photo
        $media->setCustomProperty('is_main', true);
        $media->save();

        // Reload images
        $this->loadImages($user->profile->fresh());
        session()->flash('message', __('front.profiles.photos.main_set'));
    }

    public function requestVerification()
    {
        $user = Auth::user();
        if (! $user->profile || ! $this->mainPhoto) {
            return;
        }

        // Check if main photo is already verified or pending
        $currentStatus = $this->mainPhoto->getCustomProperty('verification_status');
        if ($currentStatus === self::STATUS_VERIFIED) {
            session()->flash('info', __('front.profiles.photos.already_verified'));

            return;
        }

        if ($currentStatus === self::STATUS_PENDING) {
            session()->flash('info', __('front.profiles.photos.verification_pending'));

            return;
        }

        // The request is a proof photo (not a video); a rejected request is
        // resubmitted with a new one.
        $this->validate([
            'verificationImage' => 'required|image|mimes:jpg,jpeg,png,webp|max:20480',
        ], [
            'verificationImage.required' => __('front.profiles.photos.verify_photo_required'),
            'verificationImage.image' => __('front.profiles.photos.verify_photo_invalid'),
            'verificationImage.mimes' => __('front.profiles.photos.verify_photo_invalid'),
            'verificationImage.max' => __('front.profiles.photos.verify_photo_invalid'),
        ]);

        $profile = $user->profile;
        // Own profile only: the request is bound to the main photo of the signed-in user.
        $mainPhoto = $profile->getMedia('profile-images')->firstWhere('id', $this->mainPhoto->id);
        if (! $mainPhoto) {
            return;
        }

        // Single-file private collection: a resubmission replaces the old proof.
        // The stored name is random (hashName), nothing comes from the upload's own name.
        $proof = $profile->addMedia($this->verificationImage->path())
            ->usingName('verification-photo')
            ->usingFileName($this->verificationImage->hashName())
            ->toMediaCollection(Profile::VERIFICATION_PHOTO_COLLECTION);

        // The admin queue reads these properties (badge, filter, approve/reject).
        // Flag the main photo explicitly so approving it also sets the profile badge.
        $mainPhoto->setCustomProperty('is_main', true);
        $mainPhoto->setCustomProperty('verification_status', self::STATUS_PENDING);
        $mainPhoto->setCustomProperty('verification_requested_at', now()->toISOString());
        $mainPhoto->setCustomProperty('verification_photo_id', $proof->id);
        $mainPhoto->forgetCustomProperty('rejected_at');
        $mainPhoto->forgetCustomProperty('rejected_by');
        $mainPhoto->save();

        $this->verificationImage = null;

        // Reload images
        $this->loadImages($profile->fresh());
        session()->flash('message', __('front.profiles.photos.verification_requested'));
    }

    public function getVerificationStatus(): ?string
    {
        if (! $this->mainPhoto) {
            return null;
        }

        return $this->mainPhoto->getCustomProperty('verification_status');
    }

    public function isProfileVerified(): bool
    {
        return $this->getVerificationStatus() === self::STATUS_VERIFIED;
    }

    public function isVerificationPending(): bool
    {
        return $this->getVerificationStatus() === self::STATUS_PENDING;
    }

    public function isVerificationRejected(): bool
    {
        return $this->getVerificationStatus() === self::STATUS_REJECTED;
    }

    public function removeExistingImage($mediaId)
    {
        $user = Auth::user();

        if (! $user->profile) {
            return;
        }

        // Scoping the lookup to the user's own collection also enforces ownership.
        $media = $user->profile->getMedia('profile-images')->where('id', $mediaId)->first();

        if (! $media) {
            return;
        }

        // The configured media model is App\Models\Media; the analyser only
        // sees the library's base class here.
        /** @var Collection<int, Media> $photos */
        $photos = $user->profile->getMedia('profile-images');
        $wasMain = $this->resolveMainPhoto($photos)?->is($media) ?? false;
        $hadRequest = filled($media->getCustomProperty('verification_status'));
        $media->delete();

        $profile = $user->profile->fresh();

        // Deleting the main photo leaves the main slot empty: nothing is promoted.
        // Pin the rest as "other" so a missing flag never turns one into main.
        if ($wasMain) {
            foreach ($profile->getMedia('profile-images') as $other) {
                if ($other->getCustomProperty('is_main', null) !== false) {
                    $other->setCustomProperty('is_main', false);
                    $other->save();
                }
            }
            $profile = $profile->fresh();
        }

        // The proof photo belongs to the request on the deleted photo: keep no orphan.
        if ($hadRequest) {
            $profile->clearMediaCollection(Profile::VERIFICATION_PHOTO_COLLECTION);
        }

        $this->loadImages($profile);
        session()->flash('message', __('front.profiles.photos.deleted'));
    }

    public function removeUploadedImage($index)
    {
        if (isset($this->images[$index])) {
            unset($this->images[$index]);
            $this->images = array_values($this->images); // Reindex array
        }
    }

    public function uploadImages()
    {
        $this->validate([
            'images' => 'array|max:'.self::MAX_PHOTOS,
            'images.*' => 'image|mimes:jpg,jpeg,png,webp,gif|max:20480', // Max 20MB per image
        ]);

        $user = Auth::user();

        // Profile must exist (enforced by middleware)
        if (! $user->profile) {
            return;
        }

        $profile = $user->profile;

        // Reject the batch if it would exceed the per-profile photo cap.
        if (count($this->images) > $this->remainingPhotoSlots()) {
            $this->addError('images', __('front.profiles.photos.limit_reached', ['max' => self::MAX_PHOTOS]));

            return;
        }

        // Handle image uploads
        if (! empty($this->images)) {
            foreach ($this->images as $image) {
                if ($image instanceof UploadedFile) {
                    // Add each file individually to the media collection
                    $media = $profile->addMedia($image->path())
                        ->usingName($image->getClientOriginalName())
                        ->usingFileName($image->hashName())
                        ->withCustomProperties([
                            'verification_status' => null,
                            // "Add more" only ever adds to the other photos.
                            'is_main' => false,
                        ])
                        ->toMediaCollection('profile-images');
                }
            }

            // Clear uploaded images after saving
            $this->images = [];

            // Refresh existing images
            $this->loadImages($profile->fresh());

            session()->flash('message', __('front.profiles.photos.success'));

            // The upload dialog stayed open and empty after a successful save,
            // hiding the new photos and the success message.
            $this->dispatch('photos-uploaded');
        }
    }

    /**
     * Picking a file for the empty main slot saves it straight away.
     */
    public function updatedMainImage(): void
    {
        $this->uploadMainPhoto();
    }

    /**
     * Add the main photo (a separate function from "Add more").
     */
    public function uploadMainPhoto()
    {
        $this->validate([
            'mainImage' => 'required|image|mimes:jpg,jpeg,png,webp,gif|max:20480', // Max 20MB
        ]);

        $user = Auth::user();

        if (! $user->profile) {
            return;
        }

        $profile = $user->profile;

        if ($this->remainingPhotoSlots() < 1) {
            $this->addError('mainImage', __('front.profiles.photos.limit_reached', ['max' => self::MAX_PHOTOS]));

            return;
        }

        // A main photo that is already there is demoted to "other", never deleted.
        foreach ($profile->getMedia('profile-images') as $existing) {
            if ($existing->getCustomProperty('is_main', null) !== false) {
                $existing->setCustomProperty('is_main', false);
                $existing->save();
            }
        }

        $profile->addMedia($this->mainImage->path())
            ->usingName($this->mainImage->getClientOriginalName())
            ->usingFileName($this->mainImage->hashName())
            ->withCustomProperties([
                'verification_status' => null,
                'is_main' => true,
            ])
            ->toMediaCollection('profile-images');

        $this->mainImage = null;

        $this->loadImages($profile->fresh());

        session()->flash('message', __('front.profiles.photos.success'));
    }

    protected function loadVideo($profile)
    {
        $this->existingVideo = $profile->getFirstMedia('profile-video');
    }

    public function uploadVideo()
    {
        $this->validate([
            'video' => 'required|mimes:mp4,webm,mov|max:153600', // Max 150MB
        ], [
            'video.max' => __('front.profiles.photos.video_too_large'),
            'video.mimes' => __('front.profiles.photos.video_invalid_format'),
            'video.required' => __('front.profiles.photos.video_required'),
        ]);

        $user = Auth::user();

        // Profile must exist (enforced by middleware)
        if (! $user->profile) {
            return;
        }

        $profile = $user->profile;

        // Remove existing video first (singleFile collection handles this, but let's be explicit)
        $profile->clearMediaCollection('profile-video');

        // Add the new video
        $profile->addMedia($this->video->path())
            ->usingName($this->video->getClientOriginalName())
            ->usingFileName($this->video->hashName())
            ->toMediaCollection('profile-video');

        // Clear uploaded video after saving
        $this->video = null;

        // Refresh existing video
        $this->loadVideo($profile->fresh());

        session()->flash('message', __('front.profiles.photos.video_success'));
    }

    public function removeVideo()
    {
        $user = Auth::user();
        if ($user->profile) {
            $user->profile->clearMediaCollection('profile-video');
            $this->existingVideo = null;
            session()->flash('message', __('front.profiles.photos.video_deleted'));
        }
    }

    public function render()
    {
        return view('livewire.photos-manager');
    }
}
