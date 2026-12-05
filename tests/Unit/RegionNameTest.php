<?php

namespace Tests\Unit;

use App\Support\RegionName;
use PHPUnit\Framework\TestCase;

/** Audit 1. 12. 2026, M12: one spelling of the kraj on the detail and in the listing. */
class RegionNameTest extends TestCase
{
    public function test_regions_are_written_the_czech_way(): void
    {
        $this->assertSame('Jihomoravský kraj', RegionName::display('Jihomoravský Kraj'));
        $this->assertSame('Jihomoravský kraj', RegionName::display('Jihomoravský kraj'));
        $this->assertSame('Hlavní město Praha', RegionName::display('Praha'));
        $this->assertSame('Kraj Vysočina', RegionName::display('Vysočina'));
        $this->assertNull(RegionName::display(''));
    }
}
