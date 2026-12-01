<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Přílohy nahlášení byly na veřejném disku, dostupné komukoli, kdo zná název
 * souboru (audit 1. 12. 2026, M4). Přesun na neveřejný disk `local`.
 */
return new class extends Migration
{
    public function up(): void
    {
        $public = Storage::disk('public');
        $private = Storage::disk('local');

        DB::table('profile_reports')->whereNotNull('screenshot_path')->orderBy('id')->each(function ($row) use ($public, $private) {
            $path = (string) $row->screenshot_path;

            if ($path === '' || ! $public->exists($path)) {
                return;
            }

            if (! $private->exists($path)) {
                $private->writeStream($path, $public->readStream($path));
            }

            if ($private->exists($path)) {
                $public->delete($path);
            }
        });
    }

    public function down(): void
    {
        // Záměrně bez návratu: přílohy nemají být veřejné.
    }
};
