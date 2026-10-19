<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Pembuat berkas .xlsx sederhana (satu sheet) tanpa pustaka tambahan.
 * Memakai ekstensi zip bawaan PHP. Teks ditulis sebagai inline string,
 * angka sebagai angka, baris judul diberi warna, dan kolom dapat difilter.
 */
class XlsxWriter
{
    /** Satu sheet saja (pembungkus untuk bukuBanyak). */
    public function buat(string $namaSheet, array $header, array $baris, array $lebar = [], array $barisRedup = []): string
    {
        return $this->bukuBanyak([[
            'nama' => $namaSheet, 'header' => $header, 'baris' => $baris, 'lebar' => $lebar, 'redup' => $barisRedup,
        ]]);
    }

    /**
     * Buat berkas dengan beberapa sheet.
     *
     * @param  array<int, array{nama:string, header:string[], baris:array, lebar?:array, redup?:array}>  $sheets
     *         'redup' = [indeksBaris => true] untuk baris yang diberi latar abu-abu (mis. nonaktif).
     * @return string isi berkas xlsx (biner)
     */
    public function bukuBanyak(array $sheets): string
    {
        if (! $sheets) {
            throw new RuntimeException('Minimal satu sheet diperlukan.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel.');
        }

        $override = ''; $daftarSheet = ''; $relSheet = '';
        $dipakai = [];
        foreach ($sheets as $i => $sh) {
            $n = $i + 1;
            $override .= '<Override PartName="/xl/worksheets/sheet'.$n.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $daftarSheet .= '<sheet name="'.$this->esc($this->namaSheet($sh['nama'], $dipakai)).'" sheetId="'.$n.'" r:id="rId'.$n.'"/>';
            $relSheet .= '<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$n.'.xml"/>';
            $zip->addFromString('xl/worksheets/sheet'.$n.'.xml', $this->xmlSheet($sh));
        }
        $idStyles = count($sheets) + 1;

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .$override
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$daftarSheet.'</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$relSheet
            .'<Relationship Id="rId'.$idStyles.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>');
        // Gaya: 0 biasa, 1 judul (putih tebal, latar biru), 2 baris redup (latar abu-abu), 3 sel berborder
        $zip->addFromString('xl/styles.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<fonts count="3"><font><sz val="11"/><name val="Arial"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Arial"/></font>'
            .'<font><sz val="11"/><color rgb="FF7F7F7F"/><name val="Arial"/></font></fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF2F5597"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFF2F2F2"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFBFBFBF"/></left><right style="thin"><color rgb="FFBFBFBF"/></right>'
            .'<top style="thin"><color rgb="FFBFBFBF"/></top><bottom style="thin"><color rgb="FFBFBFBF"/></bottom><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="4">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
            .'</cellXfs></styleSheet>');

        $zip->close();
        $isi = file_get_contents($tmp);
        @unlink($tmp);

        return $isi;
    }

    /** XML satu worksheet. */
    private function xmlSheet(array $sh): string
    {
        $header = $sh['header']; $baris = $sh['baris']; $lebar = $sh['lebar'] ?? []; $redup = $sh['redup'] ?? [];
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
        if ($lebar) {
            $sheet .= '<cols>';
            foreach ($lebar as $i => $w) {
                $sheet .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
            }
            $sheet .= '</cols>';
        }
        $sheet .= '<sheetData><row r="1" ht="22" customHeight="1">';
        foreach ($header as $c => $teks) {
            $sheet .= '<c r="'.$this->kolom($c).'1" s="1" t="inlineStr"><is><t>'.$this->esc((string) $teks).'</t></is></c>';
        }
        $sheet .= '</row>';
        foreach ($baris as $r => $isi) {
            $nomor = $r + 2;
            $gaya = ! empty($redup[$r]) ? 2 : 3;
            $sheet .= '<row r="'.$nomor.'">';
            foreach ($isi as $c => $nilai) {
                $ref = $this->kolom($c).$nomor;
                if ($nilai === null || $nilai === '') {
                    $sheet .= '<c r="'.$ref.'" s="'.$gaya.'"/>';
                } elseif (is_int($nilai) || is_float($nilai)) {
                    $sheet .= '<c r="'.$ref.'" s="'.$gaya.'"><v>'.$nilai.'</v></c>';
                } else {
                    $sheet .= '<c r="'.$ref.'" s="'.$gaya.'" t="inlineStr"><is><t xml:space="preserve">'.$this->esc((string) $nilai).'</t></is></c>';
                }
            }
            $sheet .= '</row>';
        }
        $sheet .= '</sheetData><autoFilter ref="A1:'.$this->kolom(count($header) - 1).(count($baris) + 1).'"/></worksheet>';

        return $sheet;
    }

    /** Nama sheet yang sah: maks. 31 karakter, tanpa : \ / ? * [ ], dan unik. */
    private function namaSheet(string $nama, array &$dipakai): string
    {
        $nama = trim(mb_substr(preg_replace('#[:\\\\/?*\[\]]#u', ' ', $nama) ?? '', 0, 31)) ?: 'Sheet';
        $asli = $nama; $i = 2;
        while (in_array(mb_strtolower($nama), $dipakai, true)) {
            $nama = mb_substr($asli, 0, 28).' '.$i++;
        }
        $dipakai[] = mb_strtolower($nama);

        return $nama;
    }

    /** Indeks kolom (0 = A) -> huruf kolom Excel. */
    private function kolom(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private function esc(string $teks): string
    {
        // Buang karakter kontrol yang tidak sah di XML, lalu escape
        $teks = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $teks) ?? '';

        return htmlspecialchars($teks, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
