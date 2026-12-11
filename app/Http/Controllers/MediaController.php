<?php

namespace App\Http\Controllers;

use App\Models\Media;
use App\Services\MediaAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class MediaController extends Controller
{
    public function show(Request $request, Media $media, MediaAccess $access): BinaryFileResponse
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;
        $isUploader = $request->user() && $media->uploader_id === $request->user()->id;

        if ($media->isPublic() && $access->usedByPublicArticle($media)) {
            $path = $media->public_path;
            $cache = 'public, max-age=86400';
        } elseif (
            $isAdmin
            || $isUploader
            || ($request->user() && $access->usedByAuthor($media, $request->user()->id))
            || $access->unlockedForPasswordArticle($media)
            || $access->visibleThroughPreviewSession($media)
        ) {
            $path = $media->original_path;
            $cache = 'private, no-store';
        } else {
            abort(404);
        }

        $absolute = Storage::disk('local')->path($path);

        abort_unless(is_file($absolute), 404);

        $response = response()->file($absolute, ['Content-Type' => $media->mime]);
        $response->headers->set('Cache-Control', $cache);

        if ($cache === 'private, no-store') {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
