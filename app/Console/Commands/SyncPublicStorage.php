<?php

namespace App\Console\Commands;

use App\Support\PublicStorageSync;
use Illuminate\Console\Command;

class SyncPublicStorage extends Command
{
    protected $signature = 'kriyadesa:sync-public-storage';

    protected $description = 'Salin aset gambar awal ke public storage (Railway Volume) dan pastikan symlink public/storage tersedia';

    public function handle(): int
    {
        $copied = PublicStorageSync::sync();
        PublicStorageSync::ensureSymlink();

        $this->info("Public storage tersinkronisasi ({$copied} file disalin).");

        return self::SUCCESS;
    }
}
