<?php
/**
 * includes/xlsx.php — Pembuat berkas Excel (.xlsx) asli tanpa library eksternal.
 * Memanfaatkan ZipArchive bawaan PHP (tersedia di XAMPP) untuk merakit paket OOXML
 * berisi judul, header berwarna, garis tabel, baris selang-seling, status berwarna,
 * autofilter, dan baris header yang dibekukan (freeze pane).
 */

/** Ubah nomor kolom (1-indeks) menjadi huruf kolom Excel (1->A, 27->AA). */
function xlsx_col($n) {
    $s = '';
    while ($n > 0) { $m = ($n - 1) % 26; $s = chr(65 + $m) . $s; $n = (int)(($n - $m) / 26); }
    return $s;
}

/** Escape teks untuk XML. */
function xlsx_esc($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_XML1, 'UTF-8');
}

/**
 * Kirim berkas .xlsx ke browser sebagai unduhan.
 *
 * @param string $namaFile  nama berkas tanpa ekstensi
 * @param string $judul     judul besar di baris pertama
 * @param string $subjudul  keterangan di baris kedua
 * @param array  $headers   array judul kolom
 * @param array  $rows      array baris; tiap baris array sel (urut sesuai $headers)
 * @param array  $opsi      ['lebar'=>[w,...], 'tengah'=>[idx,...], 'statusCol'=>idx|null]
 * @return bool true jika berhasil dikirim (selalu exit setelahnya bila true)
 */
function unduh_xlsx($namaFile, $judul, $subjudul, $headers, $rows, $opsi = []) {
    if (!class_exists('ZipArchive')) return false;

    $nCol   = count($headers);
    $lebar  = $opsi['lebar']  ?? array_fill(0, $nCol, 18);
    $tengah = array_flip($opsi['tengah'] ?? []);     // indeks kolom yang rata tengah
    $statusCol = $opsi['statusCol'] ?? null;          // indeks kolom status (untuk warna)

    // Peta status -> indeks style (lihat styles.xml di bawah)
    $statusStyle = [
        'Menunggu Verifikasi' => 8,
        'Diproses'            => 9,
        'Ditindaklanjuti'     => 10,
        'Selesai'             => 11,
        'Ditolak'             => 12,
    ];

    $lastColL = xlsx_col($nCol);

    // ---- styles.xml ----
    $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
      . '<fonts count="9">'
        . '<font><sz val="11"/><name val="Calibri"/></font>'                                              // 0 default
        . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'                   // 1 header putih
        . '<font><b/><sz val="14"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'                   // 2 judul
        . '<font><sz val="9"/><color rgb="FF64748B"/><name val="Calibri"/></font>'                        // 3 subjudul
        . '<font><b/><sz val="11"/><color rgb="FFB45309"/><name val="Calibri"/></font>'                   // 4 amber
        . '<font><b/><sz val="11"/><color rgb="FF1D4ED8"/><name val="Calibri"/></font>'                   // 5 biru
        . '<font><b/><sz val="11"/><color rgb="FFC2410C"/><name val="Calibri"/></font>'                   // 6 oranye
        . '<font><b/><sz val="11"/><color rgb="FF15803D"/><name val="Calibri"/></font>'                   // 7 hijau
        . '<font><b/><sz val="11"/><color rgb="FFB91C1C"/><name val="Calibri"/></font>'                   // 8 merah
      . '</fonts>'
      . '<fills count="9">'
        . '<fill><patternFill patternType="none"/></fill>'                                                 // 0
        . '<fill><patternFill patternType="gray125"/></fill>'                                              // 1
        . '<fill><patternFill patternType="solid"><fgColor rgb="FF2563EB"/></patternFill></fill>'          // 2 header
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF4FF"/></patternFill></fill>'          // 3 banding
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEF3C7"/></patternFill></fill>'          // 4 amber
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDBEAFE"/></patternFill></fill>'          // 5 biru
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFEDD5"/></patternFill></fill>'          // 6 oranye
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFDCFCE7"/></patternFill></fill>'          // 7 hijau
        . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEE2E2"/></patternFill></fill>'          // 8 merah
      . '</fills>'
      . '<borders count="2">'
        . '<border><left/><right/><top/><bottom/><diagonal/></border>'                                     // 0 none
        . '<border>'
          . '<left style="thin"><color rgb="FFD1D9E6"/></left><right style="thin"><color rgb="FFD1D9E6"/></right>'
          . '<top style="thin"><color rgb="FFD1D9E6"/></top><bottom style="thin"><color rgb="FFD1D9E6"/></bottom><diagonal/>'
        . '</border>'                                                                                       // 1 thin
      . '</borders>'
      . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
      . '<cellXfs count="13">'
        . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'                                                                              // 0 general
        . '<xf fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>' // 1 header
        . '<xf fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'         // 2 body left
        . '<xf fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' // 3 body left band
        . '<xf fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 4 body center
        . '<xf fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 5 body center band
        . '<xf fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'   // 6 title
        . '<xf fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'   // 7 subtitle
        . '<xf fontId="4" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 8 status amber
        . '<xf fontId="5" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 9 status biru
        . '<xf fontId="6" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 10 status oranye
        . '<xf fontId="7" fillId="7" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 11 status hijau
        . '<xf fontId="8" fillId="8" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' // 12 status merah
      . '</cellXfs>'
      . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
      . '</styleSheet>';

    // ---- worksheet: kolom ----
    $cols = '<cols>';
    for ($i = 1; $i <= $nCol; $i++) {
        $w = $lebar[$i - 1] ?? 18;
        $cols .= '<col min="' . $i . '" max="' . $i . '" width="' . $w . '" customWidth="1"/>';
    }
    $cols .= '</cols>';

    // ---- worksheet: data ----
    $rowsXml = '';
    // Baris 1: judul (merge), Baris 2: subjudul (merge), Baris 3: kosong, Baris 4: header, Baris 5+: data
    $rowsXml .= '<row r="1" ht="26" customHeight="1"><c r="A1" s="6" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc($judul) . '</t></is></c></row>';
    $rowsXml .= '<row r="2" ht="16" customHeight="1"><c r="A2" s="7" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc($subjudul) . '</t></is></c></row>';
    $rowsXml .= '<row r="3" ht="6" customHeight="1"></row>';

    // Header (baris 4)
    $rowsXml .= '<row r="4" ht="22" customHeight="1">';
    foreach ($headers as $i => $h) {
        $ref = xlsx_col($i + 1) . '4';
        $rowsXml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc($h) . '</t></is></c>';
    }
    $rowsXml .= '</row>';

    // Data (mulai baris 5)
    $rNum = 5;
    foreach ($rows as $bi => $baris) {
        $band = ($bi % 2 === 1);                 // selang-seling
        $rowsXml .= '<row r="' . $rNum . '">';
        foreach ($baris as $ci => $val) {
            $ref = xlsx_col($ci + 1) . $rNum;
            // tentukan style sel
            if ($statusCol !== null && $ci === $statusCol && isset($statusStyle[$val])) {
                $s = $statusStyle[$val];
            } elseif (isset($tengah[$ci])) {
                $s = $band ? 5 : 4;
            } else {
                $s = $band ? 3 : 2;
            }
            if (is_int($val) || (is_string($val) && ctype_digit($val))) {
                $rowsXml .= '<c r="' . $ref . '" s="' . $s . '"><v>' . (int)$val . '</v></c>';
            } else {
                $rowsXml .= '<c r="' . $ref . '" s="' . $s . '" t="inlineStr"><is><t xml:space="preserve">' . xlsx_esc($val) . '</t></is></c>';
            }
        }
        $rowsXml .= '</row>';
        $rNum++;
    }
    $lastRow = $rNum - 1;

    $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
      . '<dimension ref="A1:' . $lastColL . $lastRow . '"/>'
      . '<sheetViews><sheetView showGridLines="0" workbookViewId="0">'
        . '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
        . '<selection pane="bottomLeft" activeCell="A5" sqref="A5"/>'
      . '</sheetView></sheetViews>'
      . '<sheetFormatPr defaultRowHeight="15"/>'
      . $cols
      . '<sheetData>' . $rowsXml . '</sheetData>'
      . '<autoFilter ref="A4:' . $lastColL . '4"/>'
      . '<mergeCells count="2"><mergeCell ref="A1:' . $lastColL . '1"/><mergeCell ref="A2:' . $lastColL . '2"/></mergeCells>'
      . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/>'
      . '</worksheet>';

    // ---- berkas paket lainnya ----
    $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
      . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
      . '<Default Extension="xml" ContentType="application/xml"/>'
      . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
      . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
      . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
      . '</Types>';

    $relsRoot = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
      . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
      . '</Relationships>';

    $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
      . '<sheets><sheet name="Laporan" sheetId="1" r:id="rId1"/></sheets>'
      . '</workbook>';

    $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
      . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
      . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
      . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
      . '</Relationships>';

    // ---- rakit zip ----
    $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
    $zip = new ZipArchive();
    if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) return false;
    $zip->addFromString('[Content_Types].xml', $contentTypes);
    $zip->addFromString('_rels/.rels', $relsRoot);
    $zip->addFromString('xl/workbook.xml', $workbook);
    $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
    $zip->addFromString('xl/styles.xml', $styles);
    $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
    $zip->close();

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $namaFile . '.xlsx"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: max-age=0');
    readfile($tmp);
    @unlink($tmp);
    return true;
}
