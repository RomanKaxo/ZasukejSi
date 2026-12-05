<?php

namespace Tests\Unit;

use App\Models\ScrapeItemRevision;
use Tests\TestCase;

/**
 * Souhrn změny čte sloupec `changes`, ne vnitřní seznam Eloquentu.
 *
 * Uvnitř modelu `$this->changes` není atribut, ale chráněná vlastnost
 * Model::$changes (co se změnilo při posledním uložení). Načtená revize ji
 * má prázdnou, takže souhrn tvrdil „beze změny", i když se pole hnula.
 */
class ScrapeItemRevisionSummaryTest extends TestCase
{
    private function loaded(array $attributes): ScrapeItemRevision
    {
        $revision = new ScrapeItemRevision;

        // Tak, jak model přichází z databáze: syrové hodnoty, nic „změněného".
        return $revision->setRawAttributes(array_map(
            fn ($value) => is_array($value) ? json_encode($value) : $value,
            $attributes,
        ), true);
    }

    public function test_the_summary_names_the_changed_fields(): void
    {
        $revision = $this->loaded([
            'changes' => [
                'phone' => ['from' => '1', 'to' => '2'],
                'price_hour' => ['from' => 1, 'to' => 2],
            ],
            'images_added' => ['/a.jpg'],
        ]);

        $this->assertSame('phone, price_hour, +1 fotek', $revision->summary());
    }

    public function test_a_revision_without_changes_reads_as_unchanged(): void
    {
        $this->assertSame('beze změny', $this->loaded(['changes' => null])->summary());
    }
}
