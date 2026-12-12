<?php

namespace App\Core\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores validated, size-capped uploaded images cleanly across both local disk
 * and read-only serverless environments (Vercel + Neon PostgreSQL).
 */
class ImageUploadService
{
    public function store(UploadedFile $file, string $directory): string
    {
        if ($this->isReadOnlyServerless()) {
            $mime = $file->getMimeType() ?: 'image/jpeg';
            $bytes = (string) file_get_contents($file->getRealPath());

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        $stored = $file->store(trim($directory, '/'), 'public');

        return 'storage/'.$stored;
    }

    public function delete(?string $path, string $storagePrefix): void
    {
        if ($path === null || $path === '' || str_starts_with($path, 'data:')) {
            return;
        }

        if (str_starts_with($path, $storagePrefix)) {
            Storage::disk('public')->delete(str_replace('storage/', '', $path));
        }
    }

    private function isReadOnlyServerless(): bool
    {
        return (bool) (getenv('VERCEL') || isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']));
    }
}
