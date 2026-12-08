<?php

namespace App\Services\Admin;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use InvalidArgumentException;

class MediaUploader
{
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    private const MAX_BYTES = 5_242_880; // 5 MB

    /**
     * Store under public/images/uploads/{folder}/ so asset() works without storage:link.
     */
    public function store(UploadedFile $file, string $folder): string
    {
        $folder = trim(str_replace(['..', '\\'], '', $folder), '/');

        if ($folder === '' || ! preg_match('/^[a-z0-9_\-\/]+$/i', $folder)) {
            throw new InvalidArgumentException('Invalid upload folder.');
        }

        if ($file->getSize() > self::MAX_BYTES) {
            throw new InvalidArgumentException('Image exceeds the 5 MB limit.');
        }

        $mime = (string) $file->getMimeType();
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Only JPEG, PNG, WebP, and GIF images are allowed.');
        }

        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            default => 'bin',
        };

        $relativeDir = 'images/uploads/'.$folder;
        $absoluteDir = public_path($relativeDir);
        File::ensureDirectoryExists($absoluteDir);

        $filename = Str::lower(Str::ulid()).'.'.$extension;
        $file->move($absoluteDir, $filename);

        return $relativeDir.'/'.$filename;
    }

    public function delete(?string $relativePath): bool
    {
        if ($relativePath === null || $relativePath === '') {
            return false;
        }

        $normalized = str_replace('\\', '/', ltrim($relativePath, '/'));

        if (! str_starts_with($normalized, 'images/uploads/')) {
            return false;
        }

        if (str_contains($normalized, '..')) {
            return false;
        }

        $absolute = public_path($normalized);

        if (! is_file($absolute)) {
            return false;
        }

        return File::delete($absolute);
    }
}
