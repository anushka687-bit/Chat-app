<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
/*use Intervention\Image\Drivers\Gd\Driver;*/
use Intervention\Image\ImageManager;

class ImageCompressionService
{
    public const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10 MB
    public const ALLOWED_MIMES = ['image/jpeg', 'image/png', 'image/webp'];

    /** Max dimension (longest side) after compression. Originals larger than this are downscaled. */
    protected int $maxDimension = 1920;

    /** Profile/group avatars are square-cropped and smaller. */
    protected int $avatarDimension = 512;

    protected ImageManager $manager;

    public function __construct()
    {
       /* $this->manager = new ImageManager(new Driver);*/
    }

    public function isValid(UploadedFile $file): bool
    {
        return in_array($file->getMimeType(), self::ALLOWED_MIMES, true)
            && $file->getSize() <= self::MAX_FILE_SIZE;
    }

    /**
     * Compresses and stores a message/group image. Returns metadata needed
     * to populate the message_images / chats.image columns.
     */
    public function storeMessageImage(UploadedFile $file, string $disk = 'public'): array
    {
        $image = $this->manager->read($file->getRealPath());

        $originalWidth = $image->width();
        $originalHeight = $image->height();

        if (max($originalWidth, $originalHeight) > $this->maxDimension) {
            $image->scaleDown(width: $this->maxDimension, height: $this->maxDimension);
        }

        $encoded = $image->toJpeg(quality: 75);

        $path = 'message_images/'.date('Y/m').'/'.Str::uuid().'.jpg';

        \Illuminate\Support\Facades\Storage::disk($disk)->put($path, (string) $encoded);

        return [
            'image_path' => $path,
            'original_filename' => $file->getClientOriginalName(),
            'file_size' => \Illuminate\Support\Facades\Storage::disk($disk)->size($path),
            'width' => $image->width(),
            'height' => $image->height(),
            'mime_type' => 'image/jpeg',
        ];
    }

    /**
     * Compresses and stores a profile picture or group picture: square
     * cropped to $avatarDimension, returns just the stored path.
     */
    public function storeAvatar(UploadedFile $file, string $directory, string $disk = 'public'): string
    {
        $image = $this->manager->read($file->getRealPath());

        $image->cover($this->avatarDimension, $this->avatarDimension);

        $encoded = $image->toJpeg(quality: 80);

        $path = $directory.'/'.Str::uuid().'.jpg';

        \Illuminate\Support\Facades\Storage::disk($disk)->put($path, (string) $encoded);

        return $path;
    }

    public function deleteIfExists(?string $path, string $disk = 'public'): void
    {
        if ($path && \Illuminate\Support\Facades\Storage::disk($disk)->exists($path)) {
            \Illuminate\Support\Facades\Storage::disk($disk)->delete($path);
        }
    }

    /** Duplicates a stored message image to a new path (for forwards). */
    public function copyMessageImage(string $sourcePath, string $disk = 'public'): array
    {
        $storage = \Illuminate\Support\Facades\Storage::disk($disk);

        $extension = pathinfo($sourcePath, PATHINFO_EXTENSION) ?: 'jpg';
        $path = 'message_images/'.date('Y/m').'/'.Str::uuid().'.'.$extension;
        $storage->put($path, $storage->get($sourcePath));

        return [
            'image_path' => $path,
            'file_size' => $storage->size($path),
        ];
    }
}
