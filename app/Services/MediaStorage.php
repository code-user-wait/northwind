<?php

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class MediaStorage
{
    private ImageManager $images;

    public function __construct()
    {
        $this->images = new ImageManager(new Driver);
    }

    public function store(UploadedFile $file, ?User $user, ?string $alt = null): Media
    {
        $dimensions = @getimagesize($file->getRealPath());

        if (! $dimensions || $dimensions[0] < 1 || $dimensions[1] < 1) {
            throw ValidationException::withMessages(['image' => '无法读取这张图片。']);
        }

        if ($dimensions[0] > 8000 || $dimensions[1] > 8000 || ($dimensions[0] * $dimensions[1]) > 30_000_000) {
            throw ValidationException::withMessages(['image' => '图片像素不能超过 8000×8000（且不超过 3000 万像素）。']);
        }

        try {
            $image = $this->images->read($file->getRealPath());
        } catch (\Throwable) {
            throw ValidationException::withMessages(['image' => '无法读取这张图片。']);
        }

        $image->scaleDown(width: 2400, height: 2400);
        $encoded = $image->toWebp(82);
        $binary = $encoded->toString();

        $uuid = (string) Str::uuid();
        $path = 'media/originals/'.$uuid.'.webp';
        Storage::disk('local')->makeDirectory('media/originals');
        Storage::disk('local')->put($path, $binary);

        return Media::create([
            'uuid' => $uuid,
            'uploader_id' => $user?->id,
            'original_path' => $path,
            'public_path' => null,
            'mime' => 'image/webp',
            'width' => $image->width(),
            'height' => $image->height(),
            'bytes' => strlen($binary),
            'checksum' => hash('sha256', $binary),
            'alt_text' => $alt ? Str::limit(trim($alt), 255, '') : null,
            'status' => 'private',
        ]);
    }

    public function ensurePublicDerivative(Media $media): void
    {
        if ($media->public_path && Storage::disk('local')->exists($media->public_path)) {
            if ($media->status !== 'public') {
                $media->forceFill(['status' => 'public'])->save();
            }

            return;
        }

        if (! Storage::disk('local')->exists($media->original_path)) {
            throw new \RuntimeException('Media original is missing.');
        }

        $publicPath = 'media/public/'.$media->checksum.'.webp';
        Storage::disk('local')->makeDirectory('media/public');

        if (! Storage::disk('local')->exists($publicPath)) {
            Storage::disk('local')->copy($media->original_path, $publicPath);
        }

        $media->forceFill([
            'public_path' => $publicPath,
            'status' => 'public',
        ])->save();
    }

    public function deleteFiles(Media $media): void
    {
        Storage::disk('local')->delete($media->original_path);

        if ($media->public_path) {
            $shared = Media::withTrashed()
                ->where('checksum', $media->checksum)
                ->whereKeyNot($media->getKey())
                ->exists();

            if (! $shared) {
                Storage::disk('local')->delete($media->public_path);
            }
        }
    }
}
