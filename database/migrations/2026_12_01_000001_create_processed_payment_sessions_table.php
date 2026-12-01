<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Jedna platební relace Stripe = jedna aktivace (audit 1. 12. 2026, M3).
 *
 * Kontrola „už zpracováno?" byla jen dotazem nad JSON metadaty, takže dva
 * souběžné webhooky téže relace mohly oba projít. Unikátní index to
 * rozhoduje v databázi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('processed_payment_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('session_id')->unique();
            $table->string('product', 20);
            $table->timestamps();
        });

        // Relace zpracované před touto migrací, aby je opakovaný webhook
        // neaktivoval znovu.
        foreach (['subscriptions' => 'profile', 'member_subscriptions' => 'membership'] as $table => $product) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            DB::table($table)->whereNotNull('metadata')->orderBy('id')->chunk(500, function ($rows) use ($product) {
                foreach ($rows as $row) {
                    $sessionId = json_decode((string) $row->metadata, true)['stripe_session_id'] ?? null;
                    if (is_string($sessionId) && $sessionId !== '') {
                        DB::table('processed_payment_sessions')->insertOrIgnore([
                            'session_id' => $sessionId,
                            'product' => $product,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('processed_payment_sessions');
    }
};
