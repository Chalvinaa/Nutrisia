<?php

namespace Tests\Unit;

use App\Services\GdpHelper;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Kategori GDP (PERKENI 2024, bagian 3.2): <100 normal, 100-125 prediabetes, >=126 diabetes.
 */
class GdpHelperTest extends TestCase
{
    public static function nilaiGdp(): array
    {
        return [
            'normal 85'              => [85.0, 'Normal'],
            'normal batas 99,9'      => [99.9, 'Normal'],
            'prediabetes mulai 100'  => [100.0, 'Prediabetes'],
            'prediabetes batas 125,9'=> [125.9, 'Prediabetes'],
            'diabetes mulai 126'     => [126.0, 'Diabetes'],
            'diabetes 210'           => [210.0, 'Diabetes'],
        ];
    }

    #[DataProvider('nilaiGdp')]
    public function test_kategori_gdp(float $gdp, string $label): void
    {
        $this->assertSame($label, GdpHelper::kategori($gdp)['label']);
    }

    public function test_gdp_kosong_tidak_menghasilkan_kategori(): void
    {
        $this->assertNull(GdpHelper::kategori(null));
    }
}
