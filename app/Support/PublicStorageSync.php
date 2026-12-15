<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class PublicStorageSync
{
    public static function ensureSynced(): void
    {
        $seedDir = storage_path('seed-public');
        if (! is_dir($seedDir)) {
            return;
        }

        $publicDiskRoot = rtrim(Storage::disk('public')->path(''), DIRECTORY_SEPARATOR);
        $markerPath = $publicDiskRoot . DIRECTORY_SEPARATOR . '.kriyadesa-seeded';

        if (! file_exists($markerPath)) {
            self::sync($seedDir, $publicDiskRoot);
        }

        self::ensureSymlink();
    }

    public static function sync(?string $seedDir = null, ?string $targetDir = null): int
    {
        $seedDir ??= storage_path('seed-public');
        $targetDir ??= rtrim(Storage::disk('public')->path(''), DIRECTORY_SEPARATOR);

        if (! is_dir($seedDir)) {
            return 0;
        }

        File::ensureDirectoryExists($targetDir);

        $copied = 0;
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($seedDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $relativePath = ltrim(substr($file->getPathname(), strlen($seedDir)), DIRECTORY_SEPARATOR . '/');
            $destination = $targetDir . DIRECTORY_SEPARATOR . $relativePath;

            if (! file_exists($destination)) {
                File::ensureDirectoryExists(dirname($destination));
                if (@copy($file->getPathname(), $destination)) {
                    $copied++;
                }
            }
        }

        @file_put_contents($targetDir . DIRECTORY_SEPARATOR . '.kriyadesa-seeded', now()->toIso8601String());

        return $copied;
    }

    public static function ensureSymlink(): void
    {
        $linkPath = public_path('storage');

        if (is_link($linkPath) || file_exists($linkPath)) {
            return;
        }

        try {
            Artisan::call('storage:link', ['--relative' => true]);
        } catch (\Throwable $e) {
            Log::warning('Failed to create public/storage symlink automatically', [
                'error' => $e->getMessage(),
            ]);
        }
    }
}
