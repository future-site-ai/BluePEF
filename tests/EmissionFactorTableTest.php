<?php

declare(strict_types=1);

namespace App\Tests;

use App\Services\EmissionFactorTable;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class EmissionFactorTableTest extends KernelTestCase
{
    private function table(): EmissionFactorTable
    {
        return self::getContainer()->get(EmissionFactorTable::class);
    }

    public function testGenericFactorsComeFromTheOpenDataset(): void
    {
        self::assertEqualsWithDelta(2.66155, $this->table()->get('FUEL_DIESEL'), 1e-6, 'DESNZ 2025 diesel per litre');
        self::assertEqualsWithDelta(0.16725, $this->table()->get('TRAVEL_CAR'), 1e-6);
        self::assertEqualsWithDelta(0.1913, $this->table()->get('WATER_MUNICIPAL'), 1e-6);
    }

    public function testElectricityUsesTheCountryWhenAvailable(): void
    {
        $generic = $this->table()->get('ENERGY_GRID');
        self::assertLessThan($generic, $this->table()->get('ENERGY_GRID', 'FR'));
        self::assertGreaterThan($generic, $this->table()->get('ENERGY_GRID', 'PL'));
        self::assertSame($generic, $this->table()->get('ENERGY_GRID', 'NO'), 'No own row: generic EU-27 value');
    }

    public function testEveryCodeUsedByTheTemplatesExists(): void
    {
        $codes = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(\dirname(__DIR__) . '/templates')) as $file) {
            if ($file->isFile() && preg_match_all("/factor\\('([A-Z0-9_]+)'\\)/", (string) file_get_contents($file->getPathname()), $m)) {
                $codes = array_merge($codes, $m[1]);
            }
        }
        $codes = array_unique($codes);
        self::assertGreaterThan(60, \count($codes));
        foreach ($codes as $code) {
            self::assertIsFloat($this->table()->get($code), $code);
        }
    }

    public function testUnknownCodeFailsLoudly(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->table()->get('DOES_NOT_EXIST');
    }
}
