<?php
namespace App\Services;

use RuntimeException;

/**
 * Pembaca file CSV & XLSX tanpa paket tambahan.
 * - CSV : fgetcsv (deteksi pemisah , ; atau tab, serta BOM UTF-8)
 * - XLSX: ZipArchive + SimpleXML (baca sharedStrings.xml + sheet pertama)
 * .xls lama (biner) TIDAK didukung — minta pengguna simpan ulang jadi .xlsx/.csv.
 */
class SpreadsheetReader
{
    /** @return array<int, array<int, string>> baris mentah (baris pertama = header) */
    public function baca(string $path, string $ext): array
    {
        $ext = strtolower($ext);

        if ($ext === 'csv' || $ext === 'txt') {
            return $this->bacaCsv($path);
        }
        if ($ext === 'xlsx') {
            return $this->bacaXlsx($path);
        }
        if ($ext === 'xls') {
            throw new RuntimeException('Format .xls lama belum didukung. Simpan ulang sebagai .xlsx atau .csv.');
        }
        throw new RuntimeException('Format file tidak dikenali. Gunakan .xlsx atau .csv.');
    }

    // ───────────────────────────── CSV ─────────────────────────────
    private function bacaCsv(string $path): array
    {
        $isi = file_get_contents($path);
        if ($isi === false) {
            throw new RuntimeException('File tidak dapat dibaca.');
        }

        // Buang BOM UTF-8 bila ada
        $isi = preg_replace('/^\xEF\xBB\xBF/', '', $isi);

        // Tebak pemisah dari baris pertama
        $barisPertama = strtok($isi, "\n") ?: '';
        $pemisah = ',';
        foreach ([';' => substr_count($barisPertama, ';'),
                  "\t" => substr_count($barisPertama, "\t"),
                  ','  => substr_count($barisPertama, ',')] as $kar => $jml) {
            if ($jml > substr_count($barisPertama, $pemisah)) {
                $pemisah = $kar;
            }
        }

        $rows = [];
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $isi);
        rewind($fh);
        while (($data = fgetcsv($fh, 0, $pemisah)) !== false) {
            if ($data === [null] || $data === false) {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $data);
        }
        fclose($fh);

        return $rows;
    }

    // ──────────────────────────── XLSX ────────────────────────────
    private function bacaXlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP "zip" belum aktif, sehingga .xlsx tidak bisa dibaca. Aktifkan extension=zip di php.ini, atau gunakan file .csv.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak dapat dibuka (mungkin rusak).');
        }

        // 1) Shared strings
        $shared = [];
        if (($xmlStr = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = @simplexml_load_string($xmlStr);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    // Gabungkan seluruh node <t> (teks bisa terpecah oleh format)
                    $teks = '';
                    foreach ($si->xpath('.//*[local-name()="t"]') ?: [] as $t) {
                        $teks .= (string) $t;
                    }
                    $shared[] = $teks;
                }
            }
        }

        // 2) Cari sheet pertama
        $sheetPath = 'xl/worksheets/sheet1.xml';
        if ($zip->locateName($sheetPath) === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $nm = $zip->getNameIndex($i);
                if (str_starts_with($nm, 'xl/worksheets/') && str_ends_with($nm, '.xml')) {
                    $sheetPath = $nm;
                    break;
                }
            }
        }
        $sheetXml = $zip->getFromName($sheetPath);
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Lembar kerja tidak ditemukan di dalam file .xlsx.');
        }

        $sx = @simplexml_load_string($sheetXml);
        if ($sx === false) {
            throw new RuntimeException('Isi file .xlsx tidak dapat dibaca.');
        }

        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $baris = [];
            $maksKolom = -1;

            foreach ($row->c as $c) {
                $ref  = (string) ($c['r'] ?? '');
                $kol  = $this->kolomKeIndeks(preg_replace('/\d/', '', $ref));
                $tipe = (string) ($c['t'] ?? '');

                if ($tipe === 's') {                       // shared string
                    $idx  = (int) $c->v;
                    $nilai = $shared[$idx] ?? '';
                } elseif ($tipe === 'inlineStr') {          // teks inline
                    $nilai = '';
                    foreach ($c->xpath('.//*[local-name()="t"]') ?: [] as $t) {
                        $nilai .= (string) $t;
                    }
                } else {                                    // angka / lainnya
                    $nilai = isset($c->v) ? (string) $c->v : '';
                }

                $baris[$kol] = trim($nilai);
                $maksKolom = max($maksKolom, $kol);
            }

            // Rapikan agar indeks berurutan 0..n (sel kosong jadi '')
            $lengkap = [];
            for ($i = 0; $i <= $maksKolom; $i++) {
                $lengkap[$i] = $baris[$i] ?? '';
            }
            $rows[] = $lengkap;
        }

        return $rows;
    }

    /** "A" => 0, "B" => 1, ... "AA" => 26 */
    private function kolomKeIndeks(string $huruf): int
    {
        $huruf = strtoupper($huruf);
        $n = 0;
        for ($i = 0; $i < strlen($huruf); $i++) {
            $n = $n * 26 + (ord($huruf[$i]) - 64);
        }
        return max($n - 1, 0);
    }
}
