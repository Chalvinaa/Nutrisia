<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * PENGAMAN: tes memakai RefreshDatabase yang MENGHAPUS seluruh tabel.
     * Aplikasi dibatalkan bila database yang dipakai bukan database uji
     * (nama harus berakhiran "_test"), sehingga data asli tidak mungkin terhapus.
     */
    public function createApplication()
    {
        $app = parent::createApplication();

        $koneksi = $app['config']->get('database.default');
        $nama    = (string) $app['config']->get("database.connections.{$koneksi}.database");

        if ($nama !== ':memory:' && ! str_ends_with($nama, '_test')) {
            throw new \RuntimeException(
                "Pengujian dibatalkan: database \"{$nama}\" bukan database uji. "
                . 'Pakai database khusus, mis. nutrisia_test (lihat phpunit.xml).'
            );
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Tes tidak membutuhkan aset hasil build Vite (CSS/JS).
        $this->withoutVite();
    }
}
