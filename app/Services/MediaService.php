<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class MediaService
{
    /** Widths used for responsive images. */
    public const WIDTHS = ['sm' => 480, 'md' => 960, 'lg' => 1600];

    public function upload(UploadedFile $file, ?string $alt = null, ?int $userId = null): Media
    {
        $this->guard($file);

        $directory = 'media/'.now()->format('Y/m');
        $base = Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'image';
        $fileName = $base.'-'.Str::lower(Str::random(8)).'.webp';
        $path = $directory.'/'.$fileName;

        $stored = $this->convertToWebp($file, $path);

        $conversions = [];

        foreach (self::WIDTHS as $name => $width) {
            $conversionPath = $directory.'/'.$name.'-'.$fileName;
            if ($this->resizeCopy($stored, $width, $conversionPath)) {
                $conversions[$name] = $conversionPath;
            }
        }

        return Media::create([
            'name' => $base,
            'file_name' => $fileName,
            'mime_type' => 'image/webp',
            'size' => Storage::disk('public')->size($path),
            'path' => $path,
            'disk' => 'public',
            'alt' => $alt,
            'conversions' => $conversions,
            'uploaded_by' => $userId ?? auth()->id(),
        ]);
    }

    public function delete(Media $media): void
    {
        $paths = array_values(array_filter(array_merge([$media->path], array_values($media->conversions ?? []))));

        foreach ($paths as $path) {
            Storage::disk($media->disk)->delete($path);
        }

        $media->delete();
    }

    /**
     * Accept only real raster images up to 8 MB; anything else is rejected
     * before it touches the disk.
     */
    protected function guard(UploadedFile $file): void
    {
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

        if (! in_array($file->getMimeType(), $allowed, true)) {
            throw new RuntimeException(__('forms.image_type'));
        }

        if ($file->getSize() > 8 * 1024 * 1024) {
            throw new RuntimeException(__('forms.image_size'));
        }
    }

    protected function convertToWebp(UploadedFile $file, string $path): string
    {
        $image = $this->read($file->getRealPath());
        $width = imagesx($image);

        if ($width > 2000) {
            $image = imagescale($image, 2000, -1, IMG_BICUBIC);
        }

        Storage::disk('public')->makeDirectory(dirname($path));

        $temp = tempnam(sys_get_temp_dir(), 'webp');
        imagewebp($image, $temp, 82);
        imagedestroy($image);

        Storage::disk('public')->put($path, file_get_contents($temp));
        @unlink($temp);

        return $path;
    }

    protected function resizeCopy(string $path, int $width, string $target): bool
    {
        $full = Storage::disk('public')->path($path);
        $image = $this->read($full);

        if (imagesx($image) <= $width) {
            imagedestroy($image);

            return false;
        }

        $resized = imagescale($image, $width, -1, IMG_BICUBIC);
        imagedestroy($image);

        Storage::disk('public')->makeDirectory(dirname($target));

        $temp = tempnam(sys_get_temp_dir(), 'webp');
        imagewebp($resized, $temp, 80);
        imagedestroy($resized);

        Storage::disk('public')->put($target, file_get_contents($temp));
        @unlink($temp);

        return true;
    }

    protected function read(string $path): \GdImage
    {
        // getimagesize ships with GD, while exif_imagetype needs the exif
        // extension, which many PHP builds leave out.
        $type = @getimagesize($path)[2] ?? null;

        $image = match ($type) {
            IMAGETYPE_JPEG => imagecreatefromjpeg($path),
            IMAGETYPE_PNG => imagecreatefrompng($path),
            IMAGETYPE_WEBP => imagecreatefromwebp($path),
            IMAGETYPE_GIF => imagecreatefromgif($path),
            default => false,
        };

        if (! $image) {
            throw new RuntimeException(__('forms.image_type'));
        }

        if ($type === IMAGETYPE_PNG || $type === IMAGETYPE_WEBP) {
            imagepalettetotruecolor($image);
            imagealphablending($image, true);
            imagesavealpha($image, true);
        }

        return $image;
    }
}
