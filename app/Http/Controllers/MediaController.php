<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Models\Profile;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function show(Request $request, Media $media, string $filename)
    {
        $profileMedia = in_array($media->model_type, [Profile::class, (new Profile)->getMorphClass()], true);

        // The proof photo of a verification request is for administrators
        // only: not even the owner or a public profile's visitors get a URL.
        abort_if(
            $media->collection_name === Profile::VERIFICATION_PHOTO_COLLECTION
                && ! $request->user()?->hasAnyRole(['admin', 'super_admin']),
            404
        );

        if ($profileMedia) {
            $profile = $media->model;
            $user = $request->user();

            abort_unless($profile instanceof Profile && (
                ($profile->is_public && $profile->status === 'approved')
                || ($user && (int) $profile->user_id === (int) $user->id)
                || ($user && $user->hasAnyRole(['admin', 'super_admin']))
            ), 404);
        }

        $conversion = $request->query('conversion', '');
        abort_unless(is_string($conversion), 404);

        if ($conversion !== '' && ! $media->hasGeneratedConversion($conversion)) {
            $conversion = '';
        }

        // The filename segment is part of the canonical URL, so reject requests
        // that do not match the stored media — previously any arbitrary name
        // served the same file, giving every asset unlimited duplicate URLs.
        // Spatie's URL generator always uses the original file name (even for
        // conversions, which are selected via the ?conversion= query), so that
        // is what we compare against.
        abort_unless($filename === $media->file_name, 404);

        $path = $conversion !== '' ? $media->getPath($conversion) : $media->getPath();

        // A conversion can be flagged as generated yet be missing (queue not
        // running, files not copied): serve the original instead of a broken image.
        if ($conversion !== '' && ! is_file($path)) {
            $path = $media->getPath();
        }

        abort_unless(is_string($path) && is_file($path), 404);

        $response = response()->file($path, [
            // A public profile can be unpublished later. Neither an owner's
            // preview nor a previously public photo may live in a shared cache.
            'Cache-Control' => $profileMedia ? 'private, no-store' : 'public, max-age=86400',
        ]);

        // BinaryFileResponse marks files public during construction, even if a
        // private Cache-Control header was supplied. Set it after construction.
        if ($profileMedia) {
            $response->setPrivate();
        }

        return $response;
    }

    /**
     * Proof photo of a verification request, for administrators only (route
     * middleware: auth + admin), like the report screenshots (audit M4). It
     * lives on the private profile-media disk and is never cacheable.
     */
    public function verificationPhoto(Media $media)
    {
        abort_unless($media->collection_name === Profile::VERIFICATION_PHOTO_COLLECTION, 404);

        $path = $media->getPath();

        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }
}
