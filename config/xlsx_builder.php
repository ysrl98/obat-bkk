<?php
declare(strict_types=1);

/**
 * Generator file Excel asli (.xlsx / OOXML) 100% offline menggunakan ZipArchive bawaan PHP.
 * Menghasilkan workbook multi-sheet tanpa popup peringatan format di Microsoft Excel.
 */
class XlsxWorkbook
{
    /** @var array<int, array<string, mixed>> */
    private array $sheets = [];

    /**
     * Menambahkan satu worksheet ke dalam workbook.
     *
     * @param string   $name        Nama sheet (maks 31 karakter)
     * @param string   $title       Judul instansi / laporan di baris 1
     * @param string   $subtitle    Subjudul / periode / waktu unduh di baris 2
     * @param string[] $headers     Label header kolom di baris 4
     * @param array<int, array<int, mixed>> $rows Data baris (mulai baris 5)
     * @param int[]    $centerCols  Indeks kolom (0-based) yang dirata-tengah
     * @param array<int, float> $maxWidths Batas lebar maksimum kolom tertentu (0-based => width)
     */
    public function addSheet(
        string $name,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        array $centerCols = [],
        array $maxWidths = []
    ): void {
        $cleanName = preg_replace('/[\\\\\/\?\*\[\]\:]/', '_', $name) ?: 'Sheet';
        $cleanName = substr($cleanName, 0, 31);

        $this->sheets[] = [
            'name' => $cleanName,
            'title' => $title,
            'subtitle' => $subtitle,
            'headers' => $headers,
            'rows' => $rows,
            'centerCols' => $centerCols,
            'maxWidths' => $maxWidths,
        ];
    }

    /**
     * Membangun file .xlsx ke path sementara lalu mengembalikan path file tersebut.
     */
    public function buildToFile(string $targetPath): void
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia.');
        }

        $zip = new ZipArchive();
        if ($zip->open($targetPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip file Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', $this->buildContentTypes());
        $zip->addFromString('_rels/.rels', $this->buildRootRels());
        $zip->addFromString('xl/workbook.xml', $this->buildWorkbookXml());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->buildWorkbookRels());
        $zip->addFromString('xl/styles.xml', $this->buildStylesXml());

        foreach ($this->sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $zip->addFromString("xl/worksheets/sheet{$sheetNum}.xml", $this->buildSheetXml($sheet));
        }

        $zip->close();
    }

    /**
     * Mengirim file .xlsx langsung ke browser untuk diunduh.
     */
    public function download(string $filename): void
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'bkk_xlsx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk Excel.');
        }

        try {
            $this->buildToFile($tmpFile);

            $safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'laporan.xlsx';
            if (strtolower(substr($safeFilename, -5)) !== '.xlsx') {
                $safeFilename .= '.xlsx';
            }

            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $safeFilename . '"');
            header('Content-Length: ' . filesize($tmpFile));
            header('Cache-Control: max-age=0');
            header('Pragma: public');

            readfile($tmpFile);
        } finally {
            @unlink($tmpFile);
        }
    }

    private function colLetter(int $colIndex): string
    {
        $letter = '';
        $num = $colIndex + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - 1, 26);
        }
        return $letter;
    }

    private function xmlEscape(string $str): string
    {
        // Hapus karakter kontrol XML yang tidak valid kecuali tab, LF, CR
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $str) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function sanitizeFormula(string $str): string
    {
        if ($str === '' || $str === '-') {
            return $str;
        }
        if (preg_match('/^[=+@\t\r]/', $str) || preg_match('/^-[0-9=(A-Za-z]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    private function strLenUtf8(string $str): int
    {
        return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
    }

    private function buildContentTypes(): string
    {
        $overrides = '';
        foreach ($this->sheets as $idx => $_) {
            $n = $idx + 1;
            $overrides .= "  <Override PartName=\"/xl/worksheets/sheet{$n}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>\n";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<Types xmlns=\"http://schemas.openxmlformats.org/package/2006/content-types\">\n"
            . "  <Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/>\n"
            . "  <Default Extension=\"xml\" ContentType=\"application/xml\"/>\n"
            . "  <Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/>\n"
            . "  <Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/>\n"
            . $overrides
            . "</Types>\n";
    }

    private function buildRootRels(): string
    {
        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">\n"
            . "  <Relationship Id=\"rId1\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/>\n"
            . "</Relationships>\n";
    }

    private function buildWorkbookXml(): string
    {
        $sheetTags = '';
        foreach ($this->sheets as $idx => $sheet) {
            $n = $idx + 1;
            $nameXml = $this->xmlEscape((string) $sheet['name']);
            $sheetTags .= "    <sheet name=\"{$nameXml}\" sheetId=\"{$n}\" r:id=\"rId{$n}\"/>\n";
        }

        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<workbook xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\" xmlns:r=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships\">\n"
            . "  <sheets>\n"
            . $sheetTags
            . "  </sheets>\n"
            . "</workbook>\n";
    }

    private function buildWorkbookRels(): string
    {
        $rels = '';
        $count = count($this->sheets);
        for ($i = 1; $i <= $count; $i++) {
            $rels .= "  <Relationship Id=\"rId{$i}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>\n";
        }
        $styleRid = $count + 1;
        $rels .= "  <Relationship Id=\"rId{$styleRid}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>\n";

        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<Relationships xmlns=\"http://schemas.openxmlformats.org/package/2006/relationships\">\n"
            . $rels
            . "</Relationships>\n";
    }

    private function buildStylesXml(): string
    {
        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<styleSheet xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\">\n"
            . "  <fonts count=\"4\">\n"
            . "    <font><sz val=\"10.5\"/><color rgb=\"FF1E293B\"/><name val=\"Calibri\"/></font>\n"
            . "    <font><b/><sz val=\"13\"/><color rgb=\"FF0D3B66\"/><name val=\"Calibri\"/></font>\n"
            . "    <font><i/><sz val=\"10\"/><color rgb=\"FF475569\"/><name val=\"Calibri\"/></font>\n"
            . "    <font><b/><sz val=\"10.5\"/><color rgb=\"FFFFFFFF\"/><name val=\"Calibri\"/></font>\n"
            . "  </fonts>\n"
            . "  <fills count=\"5\">\n"
            . "    <fill><patternFill patternType=\"none\"/></fill>\n"
            . "    <fill><patternFill patternType=\"gray125\"/></fill>\n"
            . "    <fill><patternFill patternType=\"solid\"><fgColor rgb=\"FF0D3B66\"/><bgColor indexed=\"64\"/></patternFill></fill>\n"
            . "    <fill><patternFill patternType=\"solid\"><fgColor rgb=\"FFF4F8FB\"/><bgColor indexed=\"64\"/></patternFill></fill>\n"
            . "    <fill><patternFill patternType=\"solid\"><fgColor rgb=\"FFE6F6F4\"/><bgColor indexed=\"64\"/></patternFill></fill>\n"
            . "  </fills>\n"
            . "  <borders count=\"3\">\n"
            . "    <border><left/><right/><top/><bottom/><diagonal/></border>\n"
            . "    <border>\n"
            . "      <left style=\"thin\"><color rgb=\"FFCBD5E1\"/></left>\n"
            . "      <right style=\"thin\"><color rgb=\"FFCBD5E1\"/></right>\n"
            . "      <top style=\"thin\"><color rgb=\"FFCBD5E1\"/></top>\n"
            . "      <bottom style=\"thin\"><color rgb=\"FFCBD5E1\"/></bottom>\n"
            . "      <diagonal/>\n"
            . "    </border>\n"
            . "    <border>\n"
            . "      <left style=\"thin\"><color rgb=\"FF082744\"/></left>\n"
            . "      <right style=\"thin\"><color rgb=\"FF082744\"/></right>\n"
            . "      <top style=\"thin\"><color rgb=\"FF082744\"/></top>\n"
            . "      <bottom style=\"medium\"><color rgb=\"FF009B8D\"/></bottom>\n"
            . "      <diagonal/>\n"
            . "    </border>\n"
            . "  </borders>\n"
            . "  <cellStyleXfs count=\"1\">\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"0\"/>\n"
            . "  </cellStyleXfs>\n"
            . "  <cellXfs count=\"8\">\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"0\" xfId=\"0\"/>\n"
            . "    <xf numFmtId=\"0\" fontId=\"1\" fillId=\"4\" borderId=\"0\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyAlignment=\"1\"><alignment horizontal=\"left\" vertical=\"center\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"2\" fillId=\"0\" borderId=\"0\" xfId=\"0\" applyFont=\"1\" applyAlignment=\"1\"><alignment horizontal=\"left\" vertical=\"center\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"3\" fillId=\"2\" borderId=\"2\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\" applyAlignment=\"1\"><alignment horizontal=\"center\" vertical=\"center\" wrapText=\"1\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"1\" xfId=\"0\" applyFont=\"1\" applyBorder=\"1\" applyAlignment=\"1\"><alignment horizontal=\"left\" vertical=\"top\" wrapText=\"1\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"3\" borderId=\"1\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\" applyAlignment=\"1\"><alignment horizontal=\"left\" vertical=\"top\" wrapText=\"1\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"0\" borderId=\"1\" xfId=\"0\" applyFont=\"1\" applyBorder=\"1\" applyAlignment=\"1\"><alignment horizontal=\"center\" vertical=\"top\" wrapText=\"1\"/></xf>\n"
            . "    <xf numFmtId=\"0\" fontId=\"0\" fillId=\"3\" borderId=\"1\" xfId=\"0\" applyFont=\"1\" applyFill=\"1\" applyBorder=\"1\" applyAlignment=\"1\"><alignment horizontal=\"center\" vertical=\"top\" wrapText=\"1\"/></xf>\n"
            . "  </cellXfs>\n"
            . "</styleSheet>\n";
    }

    /**
     * @param array<string, mixed> $sheet
     */
    private function buildSheetXml(array $sheet): string
    {
        $headers = $sheet['headers'];
        $rows = $sheet['rows'];
        $centerCols = $sheet['centerCols'];
        $maxWidths = $sheet['maxWidths'];
        $colCount = max(1, count($headers));
        $lastColLetter = $this->colLetter($colCount - 1);

        // Hitung lebar kolom otomatis dari header & isi
        $colWidths = [];
        for ($c = 0; $c < $colCount; $c++) {
            $maxLen = $this->strLenUtf8((string) ($headers[$c] ?? '')) + 4;
            foreach ($rows as $row) {
                $valStr = (string) ($row[$c] ?? '');
                $lines = explode("\n", $valStr);
                foreach ($lines as $ln) {
                    $len = $this->strLenUtf8($ln) + 3;
                    if ($len > $maxLen) {
                        $maxLen = $len;
                    }
                }
            }
            $limit = $maxWidths[$c] ?? 38.0;
            $colWidths[$c] = max(7.0, min((float) $limit, (float) $maxLen));
        }

        $colsXml = "  <cols>\n";
        for ($c = 0; $c < $colCount; $c++) {
            $idx1 = $c + 1;
            $w = number_format($colWidths[$c], 2, '.', '');
            $colsXml .= "    <col min=\"{$idx1}\" max=\"{$idx1}\" width=\"{$w}\" customWidth=\"1\"/>\n";
        }
        $colsXml .= "  </cols>\n";

        $sheetData = "  <sheetData>\n";

        // Baris 1: Judul Instansi
        $titleXml = $this->xmlEscape((string) $sheet['title']);
        $sheetData .= "    <row r=\"1\" ht=\"28\" customHeight=\"1\">\n";
        $sheetData .= "      <c r=\"A1\" s=\"1\" t=\"inlineStr\"><is><t>{$titleXml}</t></is></c>\n";
        for ($c = 1; $c < $colCount; $c++) {
            $ref = $this->colLetter($c) . '1';
            $sheetData .= "      <c r=\"{$ref}\" s=\"1\"/>\n";
        }
        $sheetData .= "    </row>\n";

        // Baris 2: Subjudul / Info Periode & Waktu Unduh
        $subXml = $this->xmlEscape((string) $sheet['subtitle']);
        $sheetData .= "    <row r=\"2\" ht=\"20\" customHeight=\"1\">\n";
        $sheetData .= "      <c r=\"A2\" s=\"2\" t=\"inlineStr\"><is><t>{$subXml}</t></is></c>\n";
        $sheetData .= "    </row>\n";

        // Baris 3: Spasi kosong
        $sheetData .= "    <row r=\"3\" ht=\"8\" customHeight=\"1\"/>\n";

        // Baris 4: Header Tabel
        $sheetData .= "    <row r=\"4\" ht=\"26\" customHeight=\"1\">\n";
        for ($c = 0; $c < $colCount; $c++) {
            $ref = $this->colLetter($c) . '4';
            $hText = $this->xmlEscape((string) ($headers[$c] ?? ''));
            $sheetData .= "      <c r=\"{$ref}\" s=\"3\" t=\"inlineStr\"><is><t>{$hText}</t></is></c>\n";
        }
        $sheetData .= "    </row>\n";

        // Baris 5+: Data
        $rowNum = 5;
        foreach ($rows as $rIdx => $row) {
            $isZebra = ($rIdx % 2 === 1);
            $maxLines = 1;
            for ($c = 0; $c < $colCount; $c++) {
                $valStr = (string) ($row[$c] ?? '');
                $w = max(6.0, $colWidths[$c] - 2.0);
                $estLines = 0;
                foreach (explode("\n", $valStr) as $ln) {
                    $estLines += max(1, (int) ceil($this->strLenUtf8($ln) / $w));
                }
                if ($estLines > $maxLines) {
                    $maxLines = $estLines;
                }
            }
            $rowHeight = max(20, min(90, $maxLines * 15 + 5));

            $sheetData .= "    <row r=\"{$rowNum}\" ht=\"{$rowHeight}\" customHeight=\"1\">\n";
            for ($c = 0; $c < $colCount; $c++) {
                $ref = $this->colLetter($c) . $rowNum;
                $val = $row[$c] ?? '';
                $isCenter = in_array($c, $centerCols, true);

                if (is_int($val) || is_float($val)) {
                    $styleId = $isZebra ? 7 : 6;
                    $sheetData .= "      <c r=\"{$ref}\" s=\"{$styleId}\"><v>{$val}</v></c>\n";
                } else {
                    $styleId = $isCenter ? ($isZebra ? 7 : 6) : ($isZebra ? 5 : 4);
                    $safeStr = $this->sanitizeFormula((string) $val);
                    $valXml = $this->xmlEscape($safeStr);
                    $sheetData .= "      <c r=\"{$ref}\" s=\"{$styleId}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$valXml}</t></is></c>\n";
                }
            }
            $sheetData .= "    </row>\n";
            $rowNum++;
        }

        $sheetData .= "  </sheetData>\n";

        $lastDataRow = max(4, $rowNum - 1);
        $mergeXml = "  <mergeCells count=\"2\">\n"
            . "    <mergeCell ref=\"A1:{$lastColLetter}1\"/>\n"
            . "    <mergeCell ref=\"A2:{$lastColLetter}2\"/>\n"
            . "  </mergeCells>\n";

        return "<?xml version=\"1.0\" encoding=\"UTF-8\" standalone=\"yes\"?>\n"
            . "<worksheet xmlns=\"http://schemas.openxmlformats.org/spreadsheetml/2006/main\">\n"
            . "  <sheetViews>\n"
            . "    <sheetView workbookViewId=\"0\">\n"
            . "      <pane ySplit=\"4\" topLeftCell=\"A5\" activePane=\"bottomLeft\" state=\"frozen\"/>\n"
            . "    </sheetView>\n"
            . "  </sheetViews>\n"
            . "  <sheetFormatPr defaultRowHeight=\"20\"/>\n"
            . $colsXml
            . $sheetData
            . "  <autoFilter ref=\"A4:{$lastColLetter}{$lastDataRow}\"/>\n"
            . $mergeXml
            . "  <pageSetup orientation=\"landscape\" paperSize=\"9\"/>\n"
            . "</worksheet>\n";
    }
}
