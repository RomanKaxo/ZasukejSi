<?php

namespace Tests\Concerns;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

/**
 * Storage::fake() empties one shared directory per disk, so a second phpunit
 * process (another worker, a parallel run) wipes the files a running test has
 * just written. These tests give each disk a directory of their own.
 */
trait IsolatedFakeDisks
{
    protected function fakeDisksInOwnDirectory(string ...$disks): void
    {
        foreach ($disks as $disk) {
            $root = storage_path('framework/testing/disks/'.$disk.'-'.getmypid().'-'.bin2hex(random_bytes(4)));
            (new Filesystem)->ensureDirectoryExists($root);

            Storage::set($disk, Storage::createLocalDriver(['driver' => 'local', 'root' => $root, 'throw' => false]));

            $this->beforeApplicationDestroyed(fn () => (new Filesystem)->deleteDirectory($root));
        }
    }
}
