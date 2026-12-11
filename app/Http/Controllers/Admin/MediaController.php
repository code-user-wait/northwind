<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\AuditLogger;
use App\Services\MediaStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $media = Media::query()
            ->whereNull('deleted_at')
            ->when(! $user->isAdmin(), fn ($query) => $query->where('uploader_id', $user->id))
            ->latest()
            ->limit(80)
            ->get()
            ->map(fn (Media $item) => [
                'id' => $item->id,
                'uuid' => $item->uuid,
                'url' => $item->url,
                'alt' => $item->alt_text,
                'width' => $item->width,
                'height' => $item->height,
                'bytes' => $item->bytes,
                'created_at' => $item->created_at?->toIso8601String(),
            ]);

        return response()->json(['data' => $media]);
    }

    public function store(Request $request, MediaStorage $storage, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $storage->store($data['image'], $request->user(), $data['alt'] ?? null);

        $audit->log($request->user(), 'media.uploaded', $media);

        return response()->json([
            'id' => $media->id,
            'uuid' => $media->uuid,
            'url' => $media->url,
            'alt' => $media->alt_text,
            'width' => $media->width,
            'height' => $media->height,
        ], 201);
    }

    public function destroy(Request $request, Media $media, MediaStorage $storage, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();

        abort_unless($user->isAdmin() || $media->uploader_id === $user->id, 404);

        if ($media->usages()->exists()) {
            return response()->json([
                'message' => '这张图片仍被草稿或历史版本引用，先移除引用再删除。',
            ], 422);
        }

        $audit->log($user, 'media.deleted', $media);
        $storage->deleteFiles($media);
        $media->delete();

        return response()->json(['deleted' => true]);
    }
}