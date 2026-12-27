<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class AvatarStorageService
{
    public function store(UploadedFile $file): string
    {
        $contents = file_get_contents($file->getRealPath());
        $image = $contents === false ? false : @imagecreatefromstring($contents);
        if ($image === false) {
            throw ValidationException::withMessages(['avatar' => 'Unable to read this image.']);
        }

        $width = imagesx($image);
        $height = imagesy($image);
        $side = min($width, $height);
        $directory = 'avatars/'.Str::uuid();
        $paths = [];

        try {
            foreach ([64, 256] as $size) {
                $resized = imagecreatetruecolor($size, $size);
                imagealphablending($resized, false);
                imagesavealpha($resized, true);
                imagecopyresampled($resized, $image, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);

                ob_start();
                try {
                    $encoded = imagewebp($resized, null, 85);
                    $data = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
                if (! $encoded || $data === false || $data === '') {
                    throw new RuntimeException('Unable to encode your profile picture.');
                }

                $path = "{$directory}/{$size}.webp";
                $paths[] = $path;
                if (! Storage::put($path, $data)) {
                    throw new RuntimeException('Unable to store your profile picture.');
                }
            }
        } catch (Throwable $error) {
            Storage::delete($paths);
            throw $error;
        }

        return "{$directory}/256.webp";
    }

    public static function smallPath(string $path): string
    {
        return preg_match('~^avatars/[0-9a-f-]{36}/256\.webp$~', $path)
            ? substr($path, 0, -strlen('256.webp')).'64.webp'
            : $path;
    }

    public function delete(string $path): void
    {
        Storage::delete(array_unique([$path, self::smallPath($path)]));
    }
}
