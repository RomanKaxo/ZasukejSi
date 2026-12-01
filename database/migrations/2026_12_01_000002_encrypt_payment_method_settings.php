<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Nastavení platebních metod (tajný klíč Stripe, podpis webhooku, údaje
 * účtu) se ukládalo jako čitelný JSON. Únik zálohy databáze by znamenal
 * únik platebního klíče (audit 1. 12. 2026, Z2).
 *
 * Sloupec se mění na text (šifrovaný řetězec není platný JSON) a stávající
 * hodnoty se zašifrují klíčem aplikace. Migrace je opakovatelná: hodnota,
 * kterou jde dešifrovat, se nechá být.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            return;
        }

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->text('settings')->nullable()->change();
        });

        DB::table('payment_methods')->whereNotNull('settings')->orderBy('id')->each(function ($row) {
            $raw = (string) $row->settings;

            if ($raw === '' || self::isEncrypted($raw)) {
                return;
            }

            DB::table('payment_methods')->where('id', $row->id)->update([
                'settings' => Crypt::encryptString($raw),
            ]);
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('payment_methods')) {
            return;
        }

        DB::table('payment_methods')->whereNotNull('settings')->orderBy('id')->each(function ($row) {
            $raw = (string) $row->settings;

            if (self::isEncrypted($raw)) {
                DB::table('payment_methods')->where('id', $row->id)->update([
                    'settings' => Crypt::decryptString($raw),
                ]);
            }
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->json('settings')->nullable()->change();
        });
    }

    private static function isEncrypted(string $value): bool
    {
        try {
            Crypt::decryptString($value);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }
};
