<?php

namespace App\Services;

use App\Models\Ppk;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ExcelImportService
{
    private const MONTH_MAP = [
        'jan' => 1, 'januari' => 1, 'january' => 1,
        'feb' => 2, 'februari' => 2, 'february' => 2, 'peb' => 2,
        'mar' => 3, 'maret' => 3, 'march' => 3,
        'apr' => 4, 'april' => 4,
        'mei' => 5, 'may' => 5,
        'jun' => 6, 'juni' => 6, 'june' => 6,
        'jul' => 7, 'juli' => 7, 'july' => 7,
        'agu' => 8, 'ags' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'august' => 8,
        'sep' => 9, 'sept' => 9, 'september' => 9,
        'okt' => 10, 'oktober' => 10, 'oct' => 10, 'october' => 10,
        'nov' => 11, 'nop' => 11, 'november' => 11, 'nopember' => 11,
        'des' => 12, 'desember' => 12, 'dec' => 12, 'december' => 12,
    ];

    public function __construct(
        private readonly LaporanGeneratorService $generator
    ) {}

    /**
     * Parse an uploaded Excel/CSV/TSV file and return auto-sorted preview items.
     */
    public function parseUploadedFile(UploadedFile $file, ?int $sheetIndex = null, bool $groupByTrip = true): array
    {
        $path = $file->getRealPath();
        if (!$path || !is_file($path)) {
            throw new RuntimeException('File upload tidak ditemukan atau gagal dibaca.');
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $head = @file_get_contents($path, false, null, 0, 16) ?: '';

        if ($ext === 'xlsx' || $ext === 'xlsm' || str_starts_with($head, "PK\x03\x04")) {
            $parsed = $this->parseXlsx($path, $sheetIndex);
        } elseif ($this->looksLikeSpreadsheetXml($path)) {
            $parsed = $this->parseSpreadsheetXml($path, $sheetIndex);
        } elseif ($this->looksLikeHtmlTable($path)) {
            $parsed = $this->parseHtmlTable($path);
        } elseif (str_starts_with($head, "\xD0\xCF\x11\xE0")) {
            throw new RuntimeException(
                'Format Excel biner lama (.xls) belum didukung langsung. Silakan simpan ulang sebagai .xlsx / .csv atau salin (Ctrl+C) baris Excel lalu tempel di tab "Tempel dari Excel".'
            );
        } elseif (in_array($ext, ['csv', 'tsv', 'txt', ''], true)) {
            $content = @file_get_contents($path);
            if ($content === false) {
                throw new RuntimeException('Gagal membaca isi file.');
            }
            $parsed = [
                'sheets' => [['index' => 0, 'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME) ?: 'Data']],
                'active_sheet' => 0,
                'rows' => $this->parseDelimitedText($content),
            ];
        } else {
            throw new RuntimeException('Format file .' . $ext . ' tidak didukung. Gunakan .xlsx, .csv, .tsv, atau tempel data langsung dari Excel.');
        }

        $result = $this->extractAndGroup($parsed['rows'], $groupByTrip);

        return [
            'sheets' => $parsed['sheets'],
            'active_sheet' => $parsed['active_sheet'],
            'detected_columns' => $result['detected_columns'],
            'total_raw_rows' => $result['total_raw_rows'],
            'skipped_rows' => $result['skipped_rows'],
            'items' => $result['items'],
        ];
    }

    /**
     * Parse raw text pasted directly from Excel (TSV/CSV).
     */
    public function parsePastedText(string $rawText, bool $groupByTrip = true): array
    {
        $rows = $this->parseDelimitedText($rawText);
        if (count($rows) === 0) {
            throw new RuntimeException('Teks yang ditempel masih kosong atau tidak terbaca sebagai tabel.');
        }

        $result = $this->extractAndGroup($rows, $groupByTrip);

        return [
            'sheets' => [['index' => 0, 'name' => 'Data Tempel']],
            'active_sheet' => 0,
            'detected_columns' => $result['detected_columns'],
            'total_raw_rows' => $result['total_raw_rows'],
            'skipped_rows' => $result['skipped_rows'],
            'items' => $result['items'],
        ];
    }

    /**
     * Core extractor + auto-sorter from a 2D array of rows into structured trip items.
     */
    public function extractAndGroup(array $rawRows, bool $groupByTrip = true): array
    {
        $rawRows = array_values(array_filter($rawRows, fn ($r) => is_array($r) && $this->rowHasMeaningfulValue($r)));
        $totalRaw = count($rawRows);

        if ($totalRaw === 0) {
            return [
                'detected_columns' => [],
                'total_raw_rows' => 0,
                'skipped_rows' => 0,
                'items' => [],
            ];
        }

        [$headerRowIdx, $colMap] = $this->detectHeaderRow($rawRows);
        $dataStartIdx = $headerRowIdx !== null ? $headerRowIdx + 1 : 0;

        // If no header row was found (e.g., user pasted data rows only without header), infer columns heuristically
        if ($headerRowIdx === null || !$this->hasEssentialMapping($colMap)) {
            $inferred = $this->inferColumnsHeuristically($rawRows);
            foreach ($inferred as $k => $v) {
                if (!isset($colMap[$k]) && $v !== null) {
                    $colMap[$k] = $v;
                }
            }
        }

        $ppkList = Ppk::ensureAndAll();
        $defaultPpk = $ppkList->firstWhere('is_default', true) ?: $ppkList->first();
        $ppkNips = $ppkList->pluck('nip')->filter()->map(fn ($n) => preg_replace('/\D+/', '', (string) $n))->filter()->all();
        $hotelCatalog = HotelInvoiceService::hotelCatalog();

        $extractedRows = [];
        $skipped = 0;

        for ($i = $dataStartIdx; $i < $totalRaw; $i++) {
            $row = $rawRows[$i];
            if ($this->isRepeatedHeaderOrGarbageRow($row, $colMap)) {
                $skipped++;
                continue;
            }

            $person = $this->extractPersonRow($row, $colMap, $rawRows, $ppkList, $defaultPpk, $ppkNips, $headerRowIdx);
            if ($person === null) {
                $skipped++;
                continue;
            }

            $extractedRows[] = $person;
        }

        // Also if headerRowIdx === 0 had only data (no header), check row 0 wasn't accidentally treated as header
        if (empty($extractedRows) && $headerRowIdx === 0 && $totalRaw > 0 && !$this->looksLikeStrongHeader($rawRows[0])) {
            $colMap = $this->inferColumnsHeuristically($rawRows);
            $skipped = 0;
            foreach ($rawRows as $row) {
                if ($this->isRepeatedHeaderOrGarbageRow($row, $colMap)) {
                    $skipped++;
                    continue;
                }
                $person = $this->extractPersonRow($row, $colMap, $rawRows, $ppkList, $defaultPpk, $ppkNips, null);
                if ($person === null) {
                    $skipped++;
                } else {
                    $extractedRows[] = $person;
                }
            }
        }

        $groupedItems = $this->groupPersonsIntoTrips($extractedRows, $groupByTrip, $hotelCatalog, $defaultPpk);

        // Build readable column detection summary
        $detectedSummary = [];
        $labels = [
            'nama' => 'Nama Pelaksana',
            'tujuan' => 'Tujuan',
            'tgl_mulai' => 'Tgl Mulai',
            'tgl_selesai' => 'Tgl Selesai',
            'maksud' => 'Maksud/Kegiatan',
            'nomor_spd' => 'Nomor SPD',
            'gol' => 'Pangkat/Gol',
            'jabatan' => 'Jabatan',
            'angkutan' => 'Angkutan',
            'hotel' => 'Biaya Hotel',
            'nip' => 'NIP',
            'mata_anggaran' => 'Akun/MAK',
            'ppk' => 'PPK',
        ];
        foreach ($labels as $field => $label) {
            if (isset($colMap[$field])) {
                $colIdx = $colMap[$field];
                $headerTitle = ($headerRowIdx !== null && isset($rawRows[$headerRowIdx][$colIdx]))
                    ? trim((string) $rawRows[$headerRowIdx][$colIdx])
                    : ('Kolom ' . ($colIdx + 1));
                $detectedSummary[$field] = [
                    'label' => $label,
                    'col_index' => $colIdx,
                    'header' => $headerTitle !== '' ? $headerTitle : ('Kolom ' . ($colIdx + 1)),
                ];
            }
        }

        return [
            'detected_columns' => $detectedSummary,
            'total_raw_rows' => $totalRaw,
            'skipped_rows' => $skipped,
            'items' => $groupedItems,
        ];
    }

    /**
     * Native PHP .xlsx / .xlsm reader using ZipArchive + SimpleXML (no external packages needed).
     */
    private function parseXlsx(string $path, ?int $requestedSheet = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak aktif di server.');
        }

        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        try {
            $sharedStrings = $this->readXlsxSharedStrings($zip);
            $dateStyleIds = $this->readXlsxDateStyleIds($zip);
            $sheetCatalog = $this->readXlsxSheets($zip);

            if (empty($sheetCatalog)) {
                throw new RuntimeException('Tidak ada worksheet yang ditemukan di dalam file .xlsx.');
            }

            $activeSheet = ($requestedSheet !== null && isset($sheetCatalog[$requestedSheet]))
                ? $requestedSheet
                : 0;

            $sheetTarget = $sheetCatalog[$activeSheet]['target'];
            $sheetXmlStr = $zip->getFromName($sheetTarget);
            if ($sheetXmlStr === false) {
                throw new RuntimeException('Gagal membaca sheet "' . $sheetCatalog[$activeSheet]['name'] . '".');
            }

            $rows = $this->parseXlsxWorksheetXml($sheetXmlStr, $sharedStrings, $dateStyleIds);

            return [
                'sheets' => array_map(fn ($s, $idx) => ['index' => $idx, 'name' => $s['name']], $sheetCatalog, array_keys($sheetCatalog)),
                'active_sheet' => $activeSheet,
                'rows' => $rows,
            ];
        } finally {
            $zip->close();
        }
    }

    private function readXlsxSharedStrings(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (!$xml) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $buf = '';
                foreach ($si->r as $run) {
                    $buf .= (string) ($run->t ?? '');
                }
                $strings[] = $buf;
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    private function readXlsxDateStyleIds(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/styles.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (!$xml) {
            return [];
        }

        $customDateFmts = [];
        if (isset($xml->numFmts->numFmt)) {
            foreach ($xml->numFmts->numFmt as $fmt) {
                $id = (int) ($fmt['numFmtId'] ?? 0);
                $code = strtolower((string) ($fmt['formatCode'] ?? ''));
                // Remove quoted literals and color tags before checking date tokens
                $cleaned = preg_replace('/"[^"]*"|\[[^\]]*\]/', '', $code) ?? '';
                if (preg_match('/[ymd]/', $cleaned) && !str_contains($cleaned, '#') && !str_contains($cleaned, '0.0')) {
                    $customDateFmts[$id] = true;
                }
            }
        }

        $dateStyleIds = [];
        if (isset($xml->cellXfs->xf)) {
            $idx = 0;
            foreach ($xml->cellXfs->xf as $xf) {
                $numFmtId = (int) ($xf['numFmtId'] ?? 0);
                // Built-in Excel date formats: 14..22, 45..47, or custom date numFmt
                if (($numFmtId >= 14 && $numFmtId <= 22) || ($numFmtId >= 45 && $numFmtId <= 47) || isset($customDateFmts[$numFmtId])) {
                    $dateStyleIds[$idx] = true;
                }
                $idx++;
            }
        }

        return $dateStyleIds;
    }

    private function readXlsxSheets(ZipArchive $zip): array
    {
        $wbStr = $zip->getFromName('xl/workbook.xml');
        $relsStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($wbStr === false) {
            $fallback = $zip->getFromName('xl/worksheets/sheet1.xml') !== false ? [['name' => 'Sheet1', 'target' => 'xl/worksheets/sheet1.xml']] : [];
            return $fallback;
        }

        $relMap = [];
        if ($relsStr !== false && ($relsXml = @simplexml_load_string($relsStr))) {
            foreach ($relsXml->Relationship as $rel) {
                $id = (string) ($rel['Id'] ?? '');
                $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                if ($target !== '' && !str_starts_with($target, 'xl/')) {
                    $target = 'xl/' . $target;
                }
                $relMap[$id] = $target;
            }
        }

        $wbXml = @simplexml_load_string($wbStr);
        if (!$wbXml) {
            return [];
        }

        $sheets = [];
        $fallbackIdx = 1;
        foreach ($wbXml->sheets->sheet ?? [] as $sheet) {
            $attrs = $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = (string) ($attrs['id'] ?? $sheet['r:id'] ?? '');
            $name = (string) ($sheet['name'] ?? ('Sheet' . $fallbackIdx));
            $target = $relMap[$rId] ?? ('xl/worksheets/sheet' . $fallbackIdx . '.xml');
            if ($zip->locateName($target) !== false) {
                $sheets[] = ['name' => $name, 'target' => $target];
            }
            $fallbackIdx++;
        }

        return $sheets;
    }

    private function parseXlsxWorksheetXml(string $xmlStr, array $sharedStrings, array $dateStyleIds): array
    {
        $xml = @simplexml_load_string($xmlStr);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $rowNode) {
            $rowArr = [];
            $fallbackCol = 0;
            foreach ($rowNode->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIdx = $ref !== '' ? $this->excelRefToColIndex($ref) : $fallbackCol;
                $fallbackCol = $colIdx + 1;

                while (count($rowArr) < $colIdx) {
                    $rowArr[] = '';
                }

                $type = (string) ($cell['t'] ?? '');
                $styleIdx = isset($cell['s']) ? (int) $cell['s'] : -1;

                if ($type === 's') {
                    $ssIdx = (int) ($cell->v ?? -1);
                    $val = $sharedStrings[$ssIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $val = (string) $cell->is->t;
                    } else {
                        $val = '';
                        foreach ($cell->is->r ?? [] as $run) {
                            $val .= (string) ($run->t ?? '');
                        }
                    }
                } elseif ($type === 'b') {
                    $val = ((string) ($cell->v ?? '0')) === '1' ? 'TRUE' : 'FALSE';
                } elseif ($type === 'e') {
                    $val = (string) ($cell->v ?? '');
                } else {
                    $raw = isset($cell->v) ? (string) $cell->v : '';
                    if ($raw !== '' && is_numeric($raw) && $styleIdx >= 0 && isset($dateStyleIds[$styleIdx])) {
                        $num = (float) $raw;
                        if ($num <= 1.0) {
                            $val = '';
                        } else {
                            $val = $this->excelSerialToIso($num) ?? $raw;
                        }
                    } else {
                        $val = $raw;
                    }
                }

                $rowArr[$colIdx] = $this->cleanCellValue($val);
            }

            if ($this->rowHasMeaningfulValue($rowArr)) {
                $rows[] = $rowArr;
            }
        }

        return $rows;
    }

    private function excelRefToColIndex(string $ref): int
    {
        if (!preg_match('/^([A-Z]+)/i', $ref, $m)) {
            return 0;
        }
        $letters = strtoupper($m[1]);
        $col = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $col = $col * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $col - 1);
    }

    private function looksLikeSpreadsheetXml(string $path): bool
    {
        $head = strtolower(@file_get_contents($path, false, null, 0, 512) ?: '');
        return str_contains($head, 'schemas-microsoft-com:office:spreadsheet') || str_contains($head, '<workbook');
    }

    private function parseSpreadsheetXml(string $path, ?int $requestedSheet = null): array
    {
        $xmlStr = @file_get_contents($path);
        $xml = $xmlStr ? @simplexml_load_string($xmlStr) : false;
        if (!$xml) {
            throw new RuntimeException('File XML Spreadsheet tidak valid.');
        }

        $xml->registerXPathNamespace('ss', 'urn:schemas-microsoft-com:office:spreadsheet');
        $worksheets = $xml->xpath('//ss:Worksheet') ?: [];
        if (empty($worksheets)) {
            throw new RuntimeException('Tidak ada worksheet pada file XML.');
        }

        $sheets = [];
        foreach ($worksheets as $idx => $ws) {
            $attrs = $ws->attributes('urn:schemas-microsoft-com:office:spreadsheet');
            $sheets[] = ['index' => $idx, 'name' => (string) ($attrs['Name'] ?? ('Sheet' . ($idx + 1)))];
        }

        $active = ($requestedSheet !== null && isset($worksheets[$requestedSheet])) ? $requestedSheet : 0;
        $rows = [];
        foreach ($worksheets[$active]->xpath('.//ss:Row') ?: [] as $rowNode) {
            $rowArr = [];
            foreach ($rowNode->xpath('./ss:Cell') ?: [] as $cellNode) {
                $cAttrs = $cellNode->attributes('urn:schemas-microsoft-com:office:spreadsheet');
                if (isset($cAttrs['Index'])) {
                    $targetIdx = max(0, ((int) $cAttrs['Index']) - 1);
                    while (count($rowArr) < $targetIdx) {
                        $rowArr[] = '';
                    }
                }
                $dataNodes = $cellNode->xpath('./ss:Data') ?: [];
                $val = !empty($dataNodes) ? (string) $dataNodes[0] : '';
                $rowArr[] = $this->cleanCellValue($val);
            }
            if ($this->rowHasMeaningfulValue($rowArr)) {
                $rows[] = $rowArr;
            }
        }

        return [
            'sheets' => $sheets,
            'active_sheet' => $active,
            'rows' => $rows,
        ];
    }

    private function looksLikeHtmlTable(string $path): bool
    {
        $head = strtolower(@file_get_contents($path, false, null, 0, 512) ?: '');
        return str_contains($head, '<table') || (str_contains($head, '<html') && str_contains($head, '<tr'));
    }

    private function parseHtmlTable(string $path): array
    {
        $html = @file_get_contents($path) ?: '';
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        $rows = [];
        foreach ($dom->getElementsByTagName('tr') as $tr) {
            $rowArr = [];
            foreach ($tr->childNodes as $cell) {
                if ($cell instanceof \DOMElement && in_array(strtolower($cell->tagName), ['td', 'th'], true)) {
                    $rowArr[] = $this->cleanCellValue($cell->textContent ?? '');
                }
            }
            if ($this->rowHasMeaningfulValue($rowArr)) {
                $rows[] = $rowArr;
            }
        }

        return [
            'sheets' => [['index' => 0, 'name' => 'Tabel HTML']],
            'active_sheet' => 0,
            'rows' => $rows,
        ];
    }

    private function parseDelimitedText(string $text): array
    {
        // Strip UTF-8 BOM
        $text = preg_replace('/^\xEF\xBB\xBF/', '', $text) ?? $text;
        $text = str_replace(["\r\n", "\r"], "\n", trim($text));
        if ($text === '') {
            return [];
        }

        // Convert to UTF-8 if needed
        if (!mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }

        $sampleLines = array_slice(explode("\n", $text), 0, 10);
        $sample = implode("\n", $sampleLines);
        $tabCount = substr_count($sample, "\t");
        $semiCount = substr_count($sample, ';');
        $commaCount = substr_count($sample, ',');

        if ($tabCount >= $semiCount && $tabCount >= $commaCount && $tabCount > 0) {
            $delimiter = "\t";
        } elseif ($semiCount >= $commaCount && $semiCount > 0) {
            $delimiter = ';';
        } else {
            $delimiter = ',';
        }

        $rows = [];
        if ($delimiter === "\t") {
            foreach (explode("\n", $text) as $line) {
                if (trim($line) === '') {
                    continue;
                }
                $cells = explode("\t", $line);
                $cells = array_map(fn ($c) => $this->cleanCellValue($c), $cells);
                if ($this->rowHasMeaningfulValue($cells)) {
                    $rows[] = $cells;
                }
            }
            return $rows;
        }

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $text);
        rewind($stream);
        while (($data = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $cells = array_map(fn ($c) => $this->cleanCellValue((string) $c), $data);
            if ($this->rowHasMeaningfulValue($cells)) {
                $rows[] = $cells;
            }
        }
        fclose($stream);

        return $rows;
    }

    private function cleanCellValue(string $val): string
    {
        $val = str_replace("\xC2\xA0", ' ', $val);
        $val = preg_replace('/\s+/u', ' ', trim($val)) ?? trim($val);
        return $val;
    }

    private function rowHasMeaningfulValue(array $row): bool
    {
        foreach ($row as $cell) {
            $c = trim((string) $cell);
            if ($c !== '' && $c !== '0' && $c !== '-') {
                return true;
            }
        }
        return false;
    }

    /**
     * Detect header row index within the first 25 rows and build field => columnIndex map.
     */
    private function detectHeaderRow(array $rows): array
    {
        $limit = min(25, count($rows));
        $bestIdx = null;
        $bestScore = 0;
        $bestMap = [];

        for ($r = 0; $r < $limit; $r++) {
            $map = $this->mapHeaderRow($rows[$r]);
            $score = count($map);
            if (isset($map['nama'])) $score += 2;
            if (isset($map['tujuan'])) $score += 2;
            if (isset($map['tgl_mulai'])) $score += 2;
            if (isset($map['maksud'])) $score += 2;

            if ($score > $bestScore && $score >= 3) {
                $bestScore = $score;
                $bestIdx = $r;
                $bestMap = $map;
            }
        }

        return [$bestIdx, $bestMap];
    }

    private function looksLikeStrongHeader(array $row): bool
    {
        $map = $this->mapHeaderRow($row, true);
        return count($map) >= 3 && (isset($map['nama']) || isset($map['tujuan']) || isset($map['maksud']));
    }

    private function hasEssentialMapping(array $map): bool
    {
        return isset($map['nama']) && (isset($map['tujuan']) || isset($map['tgl_mulai']) || isset($map['maksud']));
    }

    /**
     * Fuzzy header matcher for any spreadsheet dialect (DLIP wide, standard rekap, custom user headers).
     */
    private function mapHeaderRow(array $headerRow, bool $strictOnly = false): array
    {
        $map = [];
        $assignedCols = [];

        $assign = function (string $field, int $idx) use (&$map, &$assignedCols) {
            if (!isset($map[$field]) && !isset($assignedCols[$idx])) {
                $map[$field] = $idx;
                $assignedCols[$idx] = true;
            }
        };

        $normalized = [];
        foreach ($headerRow as $idx => $cell) {
            $rawStr = trim((string) $cell);
            // Ignore obvious data values (long sentences, SPD numbers, 8+ digit NIP/IDs, money/dates) when detecting headers
            if ($rawStr === '' || mb_strlen($rawStr) > 40 || preg_match('/\d{5,}|\/SPD\/|\/SPBy\//i', $rawStr)) {
                $normalized[$idx] = '';
                continue;
            }
            $norm = strtolower($rawStr);
            $norm = preg_replace('/[^a-z0-9\s]+/u', ' ', $norm) ?? $norm;
            $norm = preg_replace('/\s+/', ' ', trim($norm)) ?? $norm;
            $normalized[$idx] = $norm;
        }

        // Pass 1: exact & high-priority matches (so "Hotel" picks col 18 instead of col 33, "Nomor SPD" doesn't collide with "SPD Kembali", etc.)
        foreach ($normalized as $idx => $h) {
            if ($h === '') continue;

            if (preg_match('/^(nama pelaksana|nama peserta|nama pegawai|nama lengkap|pelaksana|peserta|pegawai|nama)$/', $h)) {
                $assign('nama', $idx);
            } elseif (preg_match('/^(tempat tujuan|kota tujuan|tujuan dinas|lokasi tujuan|lokasi|tujuan|kota)$/', $h)) {
                $assign('tujuan', $idx);
            } elseif (preg_match('/^(tgl mulai|tanggal mulai|tgl berangkat|tgl brkt|tanggal berangkat|tgl tugas|mulai|berangkat)$/', $h)) {
                $assign('tgl_mulai', $idx);
            } elseif (preg_match('/^(tgl selesai|tanggal selesai|tgl pulang|tgl plg|tanggal pulang|tgl kembali|tanggal kembali|selesai|pulang)$/', $h)) {
                $assign('tgl_selesai', $idx);
            } elseif (preg_match('/^(maksud|maksud perjalanan|kegiatan|keperluan|perihal|uraian|agenda|tugas)$/', $h)) {
                $assign('maksud', $idx);
            } elseif (preg_match('/^(nomor spd|no spd|spd|no sppd|nomor sppd|sppd|no surat)$/', $h)) {
                $assign('nomor_spd', $idx);
            } elseif (preg_match('/^(gol|golongan|pangkat|pangkat gol|pangkat golongan)$/', $h)) {
                $assign('gol', $idx);
            } elseif (preg_match('/^(jabatan)$/', $h)) {
                $assign('jabatan', $idx);
            } elseif (preg_match('/^(angkutan|transportasi|kendaraan|moda)$/', $h)) {
                $assign('angkutan', $idx);
            } elseif (preg_match('/^(waktu|lama|durasi|hari|jumlah hari)$/', $h)) {
                $assign('waktu', $idx);
            } elseif (preg_match('/^(mata anggaran|mak|akun|kode akun|rekening|output)$/', $h)) {
                $assign('mata_anggaran', $idx);
            } elseif (preg_match('/^(nip|nip pegawai)$/', $h)) {
                $assign('nip', $idx);
            } elseif (preg_match('/^(hotel|penginapan|tarif hotel|tarif kamar|harga kamar|biaya hotel|biaya penginapan)$/', $h)) {
                $assign('hotel', $idx);
            } elseif (preg_match('/^(ppk|pejabat pembuat komitmen|nama ppk)$/', $h)) {
                $assign('ppk', $idx);
            } elseif (preg_match('/^(tgl perintah|tanggal perintah|tgl surat|tanggal surat)$/', $h)) {
                $assign('tgl_perintah', $idx);
            } elseif (preg_match('/^(tingkat|tingkat biaya|tingkat spd)$/', $h)) {
                $assign('tingkat', $idx);
            }
        }

        if ($strictOnly) {
            return $map;
        }

        // Pass 2: looser substring matches for any unmapped essential fields
        foreach ($normalized as $idx => $h) {
            if ($h === '' || isset($assignedCols[$idx])) continue;

            if (!isset($map['nama']) && (str_contains($h, 'nama') && !str_contains($h, 'hotel') && !str_contains($h, 'ppk') && !str_contains($h, 'kegiatan'))) {
                $assign('nama', $idx);
            } elseif (!isset($map['tujuan']) && (str_contains($h, 'tujuan') || str_contains($h, 'tempat') || str_contains($h, 'kabupaten') || str_contains($h, 'provinsi') || $h === 'prop')) {
                $assign('tujuan', $idx);
            } elseif (!isset($map['tgl_mulai']) && (str_contains($h, 'brkt') || str_contains($h, 'berangkat') || str_contains($h, 'mulai') || $h === 'tanggal' || $h === 'tgl')) {
                $assign('tgl_mulai', $idx);
            } elseif (!isset($map['tgl_selesai']) && (str_contains($h, 'plg') || str_contains($h, 'pulang') || str_contains($h, 'selesai') || str_contains($h, 'akhir') || (str_contains($h, 'kembali') && (str_contains($h, 'tgl') || str_contains($h, 'tanggal'))))) {
                $assign('tgl_selesai', $idx);
            } elseif (!isset($map['maksud']) && (str_contains($h, 'maksud') || str_contains($h, 'kegiatan') || str_contains($h, 'uraian') || str_contains($h, 'keterangan') || str_contains($h, 'perihal'))) {
                $assign('maksud', $idx);
            } elseif (!isset($map['nomor_spd']) && ((str_contains($h, 'spd') && !str_contains($h, 'kembali')) || str_contains($h, 'surat tugas'))) {
                $assign('nomor_spd', $idx);
            } elseif (!isset($map['mata_anggaran']) && (str_contains($h, 'anggaran') || str_contains($h, 'mak') || str_contains($h, 'akun'))) {
                $assign('mata_anggaran', $idx);
            } elseif (!isset($map['hotel']) && (str_contains($h, 'hotel') || str_contains($h, 'inap') || str_contains($h, 'kamar'))) {
                $assign('hotel', $idx);
            } elseif (!isset($map['gol']) && (str_contains($h, 'gol') || str_contains($h, 'pangkat'))) {
                $assign('gol', $idx);
            } elseif (!isset($map['jabatan']) && str_contains($h, 'jabatan')) {
                $assign('jabatan', $idx);
            } elseif (!isset($map['angkutan']) && (str_contains($h, 'angkut') || str_contains($h, 'transp') || str_contains($h, 'kendaraan'))) {
                $assign('angkutan', $idx);
            } elseif (!isset($map['nip']) && str_contains($h, 'nip')) {
                $assign('nip', $idx);
            }
        }

        return $map;
    }

    /**
     * Heuristic fallback when uploaded/pasted table has NO header row or unfamiliar column names.
     */
    private function inferColumnsHeuristically(array $rows): array
    {
        $maxCols = 0;
        $sampleRows = array_slice($rows, 0, 20);
        foreach ($sampleRows as $r) {
            $maxCols = max($maxCols, count($r));
        }

        $stats = [];
        for ($c = 0; $c < $maxCols; $c++) {
            $stats[$c] = [
                'spd' => 0,
                'date' => 0,
                'person_name' => 0,
                'city' => 0,
                'long_text' => 0,
                'gol' => 0,
                'transport' => 0,
                'mak' => 0,
                'money' => 0,
            ];

            foreach ($sampleRows as $r) {
                $v = trim((string) ($r[$c] ?? ''));
                if ($this->isGarbageValue($v)) continue;

                if (preg_match('/\/SP[PD]\/|\/SPBy\//i', $v)) {
                    $stats[$c]['spd']++;
                }
                if ($this->parseAnyDate($v) !== null) {
                    $stats[$c]['date']++;
                }
                if (preg_match('/^(I|II|III|IV)\/[a-e](\s|$)/i', $v) || in_array(strtoupper($v), ['I', 'II', 'III', 'IV'], true)) {
                    $stats[$c]['gol']++;
                }
                if (preg_match('/(pesawat|udara|kereta|darat|angkutan umum|mobil|kapal)/i', $v)) {
                    $stats[$c]['transport']++;
                }
                if (preg_match('/\d{4}\.[A-Z]{2,4}\.\d{3}/i', $v)) {
                    $stats[$c]['mak']++;
                }
                if (preg_match('/(kab\.|kota|jabar|jateng|jatim|kalteng|kaltim|sulsel|sumut|lampung|jakarta|bandung|palangka|kapuas|ciamis|surabaya|medan|makassar|semarang|yogyakarta|bogor|bekasi|depok)/i', $v)) {
                    $stats[$c]['city']++;
                }
                if (mb_strlen($v) >= 28 && !str_contains($v, '/') && !preg_match('/^[\d.,\s]+$/', $v) && !preg_match('/(direktorat|sekretariat)/i', $v)) {
                    $stats[$c]['long_text']++;
                }
                if (
                    mb_strlen($v) >= 5 && mb_strlen($v) <= 55
                    && !preg_match('/\d/', $v)
                    && !preg_match('/(kab\.|kota|pengawalan|kegiatan|pesawat|angkutan|direktorat|sekretariat|jakarta|uang harian|penginapan)/i', $v)
                    && preg_match('/^[A-Za-zÀ-ÖØ-öø-ÿ.,\'\-\s]+$/u', $v)
                ) {
                    $stats[$c]['person_name']++;
                }
                if ($this->parseMoneyValue($v) !== null && $this->parseMoneyValue($v) >= 150000 && $this->parseMoneyValue($v) <= 20000000) {
                    $stats[$c]['money']++;
                }
            }
        }

        $map = [];
        $pickBest = function (string $metric, array $exclude = []) use ($stats) {
            $bestCol = null;
            $bestVal = 0;
            foreach ($stats as $col => $st) {
                if (in_array($col, $exclude, true)) continue;
                if ($st[$metric] > $bestVal) {
                    $bestVal = $st[$metric];
                    $bestCol = $col;
                }
            }
            return $bestCol;
        };

        $used = [];
        if (($c = $pickBest('spd', $used)) !== null) { $map['nomor_spd'] = $c; $used[] = $c; }
        if (($c = $pickBest('person_name', $used)) !== null) { $map['nama'] = $c; $used[] = $c; }
        if (($c = $pickBest('city', $used)) !== null) { $map['tujuan'] = $c; $used[] = $c; }
        if (($c = $pickBest('long_text', $used)) !== null) { $map['maksud'] = $c; $used[] = $c; }
        if (($c = $pickBest('gol', $used)) !== null) { $map['gol'] = $c; $used[] = $c; }
        if (($c = $pickBest('transport', $used)) !== null) { $map['angkutan'] = $c; $used[] = $c; }
        if (($c = $pickBest('mak', $used)) !== null) { $map['mata_anggaran'] = $c; $used[] = $c; }

        // Pick first two distinct date columns (non-timestamp dates)
        $dateCols = [];
        foreach ($stats as $col => $st) {
            if ($st['date'] > 0 && !in_array($col, $used, true)) {
                $dateCols[] = $col;
            }
        }
        if (isset($dateCols[0])) $map['tgl_mulai'] = $dateCols[0];
        if (isset($dateCols[1])) $map['tgl_selesai'] = $dateCols[1];

        return $map;
    }

    private function isRepeatedHeaderOrGarbageRow(array $row, array $colMap): bool
    {
        $rowNorm = array_map(fn ($v) => strtolower(trim((string) $v)), $row);
        $joined = implode('|', array_slice($rowNorm, 0, 15));

        // Repeated DLIP header markers ("0 | Kode | Nama | Tujuan", "GU | Kode | Nama | Tujuan")
        if (preg_match('/\bkode\|nama\|tujuan\b/', $joined) || preg_match('/\bnama\|tujuan\|tgl/', $joined)) {
            return true;
        }
        if ($this->looksLikeStrongHeader($row)) {
            return true;
        }

        // All-zero / placeholder row like "0 | 0 | 0 | 0 | 00 Januari 1900"
        $namaVal = isset($colMap['nama']) ? trim((string) ($row[$colMap['nama']] ?? '')) : '';
        $tujuanVal = isset($colMap['tujuan']) ? trim((string) ($row[$colMap['tujuan']] ?? '')) : '';
        $maksudVal = isset($colMap['maksud']) ? trim((string) ($row[$colMap['maksud']] ?? '')) : '';

        if ($this->isGarbageValue($namaVal) && $this->isGarbageValue($tujuanVal) && $this->isGarbageValue($maksudVal)) {
            return true;
        }

        return false;
    }

    private function isGarbageValue(string $val): bool
    {
        $v = trim($val);
        if ($v === '' || $v === '0' || $v === '-' || $v === '#' || $v === '##') {
            return true;
        }
        if (preg_match('/^#(VALUE|N\/A|REF|NAME\?|DIV\/0!|NUM!|NULL!)\b/i', $v)) {
            return true;
        }
        if (preg_match('/^00\s+Januari\s+1900$/i', $v)) {
            return true;
        }
        return false;
    }

    private function extractPersonRow(
        array $row,
        array $colMap,
        array $allRows,
        $ppkList,
        $defaultPpk,
        array $ppkNips,
        ?int $headerRowIdx = null
    ): ?array {
        $get = function (string $field) use ($row, $colMap): string {
            if (!isset($colMap[$field])) return '';
            $val = trim((string) ($row[$colMap[$field]] ?? ''));
            return $this->isGarbageValue($val) ? '' : $val;
        };

        $nama = $get('nama');
        // Strip accidental trailing Excel serial numbers like "Bimo Ario Utomo.45908" if present
        $nama = preg_replace('/\.\d{5}$/', '', $nama) ?? $nama;
        $nama = trim($nama);

        $tujuan = $this->cleanDestination($get('tujuan'));
        if ($tujuan === '') {
            $tujuan = $this->scanFallbackDestination($row, $colMap);
        }
        $maksud = $this->cleanMaksud($get('maksud'));

        // If Nama is missing/0, skip (unless this row has no person at all)
        if ($nama === '' || preg_match('/^\d+$/', $nama)) {
            // Try scanning cells for combined "Name/NIP. xxx" if this was a wide row where Nama cell was 0
            $scannedNama = $this->scanCombinedNameAndNip($row, $ppkNips);
            if ($scannedNama['nama'] !== '') {
                $nama = $scannedNama['nama'];
            } else {
                return null;
            }
        }

        // Skip rows where Name literally equals a header word
        if (in_array(strtolower($nama), ['nama', 'nama pelaksana', 'nama peserta', 'pelaksana', 'kode'], true)) {
            return null;
        }

        // Dates: primary from mapped columns, fallback scan across row if 00 Januari 1900 or blank
        $startCarbon = $this->parseAnyDate($get('tgl_mulai'));
        $endCarbon = $this->parseAnyDate($get('tgl_selesai'));

        if (!$startCarbon || !$endCarbon) {
            [$fallbackStart, $fallbackEnd] = $this->scanDuplicateDatesInRow($row, $colMap);
            $startCarbon = $startCarbon ?: $fallbackStart;
            $endCarbon = $endCarbon ?: $fallbackEnd;
        }

        if ($startCarbon && !$endCarbon) {
            // Derive end date from Waktu ("4 hari") if present
            $waktuRaw = $get('waktu');
            if (preg_match('/(\d+)\s*hari/i', $waktuRaw, $wm)) {
                $days = max(1, (int) $wm[1]);
                $endCarbon = $startCarbon->copy()->addDays($days - 1);
            } else {
                $endCarbon = $startCarbon->copy();
            }
        } elseif (!$startCarbon && $endCarbon) {
            $startCarbon = $endCarbon->copy();
        }

        if ($startCarbon && $endCarbon && $endCarbon->lt($startCarbon)) {
            $endCarbon = $startCarbon->copy();
        }

        $tglMulai = $startCarbon ? $startCarbon->format('d-m-Y') : '';
        $tglSelesai = $endCarbon ? $endCarbon->format('d-m-Y') : '';
        $daysCount = ($startCarbon && $endCarbon) ? ($startCarbon->diffInDays($endCarbon) + 1) : 1;
        if (preg_match('/(\d+)\s*hari/i', $get('waktu'), $wm) && (int) $wm[1] > 0 && (!$startCarbon || !$endCarbon)) {
            $daysCount = (int) $wm[1];
        }
        $nights = max(0, $daysCount - 1);

        // Must have at least 1 other meaningful trip detail alongside Nama so stray footnote rows aren't imported
        if ($tujuan === '' && $maksud === '' && $tglMulai === '') {
            return null;
        }

        $nomorSpd = $get('nomor_spd');
        $gol = $this->normalizeGol($get('gol'), $row);
        $jabatan = $get('jabatan') ?: 'Pelaksana';
        $angkutan = $this->normalizeAngkutan($get('angkutan'));
        $mataAnggaran = $get('mata_anggaran');
        $tingkat = $this->normalizeTingkat($get('tingkat'), $row, $gol);

        // NIP detection (never steal PPK NIP!)
        $nip = $this->extractEmployeeNip($get('nip'), $row, $ppkNips);

        // Hotel rate derivation (per-night rate!)
        $hotelHeader = ($headerRowIdx !== null && isset($colMap['hotel'], $allRows[$headerRowIdx][$colMap['hotel']]))
            ? strtolower(trim((string) $allRows[$headerRowIdx][$colMap['hotel']]))
            : '';
        $perNightRate = $this->deriveHotelRatePerNight($get('hotel'), $hotelHeader, $row, $nights, $daysCount);

        // PPK matching
        $ppk = $this->matchPpk($get('ppk'), $row, $ppkList, $defaultPpk);

        // Tanggal berangkat/perintah
        $tglPerintahCarbon = $this->parseAnyDate($get('tgl_perintah')) ?: $startCarbon;

        return [
            'nama' => $nama,
            'nip' => $nip,
            'pangkat_gol' => $gol,
            'jabatan' => $jabatan,
            'tujuan' => $tujuan,
            'tgl_mulai' => $tglMulai,
            'tgl_selesai' => $tglSelesai,
            'start_iso' => $startCarbon ? $startCarbon->format('Y-m-d') : '',
            'end_iso' => $endCarbon ? $endCarbon->format('Y-m-d') : '',
            'tgl_perintah_iso' => $tglPerintahCarbon ? $tglPerintahCarbon->format('Y-m-d') : '',
            'days' => $daysCount,
            'nights' => $nights,
            'maksud' => $maksud,
            'nomor_spd' => $nomorSpd,
            'angkutan' => $angkutan,
            'mata_anggaran' => $mataAnggaran ?: '7923.RBO.002.101.0A.524111',
            'tingkat' => $tingkat,
            'tarif_kamar' => $perNightRate,
            'ppk_id' => $ppk ? (string) $ppk->_id : '',
            'ppk_nama' => $ppk ? (string) $ppk->nama : '',
            'ppk_nip' => $ppk ? (string) $ppk->nip : '',
        ];
    }

    private function groupPersonsIntoTrips(array $persons, bool $groupByTrip, array $hotelCatalog, $defaultPpk): array
    {
        $groups = [];

        foreach ($persons as $idx => $p) {
            if ($groupByTrip) {
                $tujuanKey = strtolower(trim(preg_replace('/\s+/', ' ', $p['tujuan'])));
                $maksudKey = strtolower(trim(preg_replace('/\s+/', ' ', $p['maksud'])));
                $key = implode('|', [
                    $tujuanKey !== '' ? $tujuanKey : ('no_tujuan_' . $idx),
                    $p['start_iso'] ?: ('no_start_' . $idx),
                    $p['end_iso'] ?: ('no_end_' . $idx),
                    $maksudKey,
                ]);
            } else {
                $key = 'row_' . $idx;
            }

            if (!isset($groups[$key])) {
                $groups[$key] = [];
            }
            $groups[$key][] = $p;
        }

        $items = [];
        foreach (array_values($groups) as $groupIdx => $members) {
            $first = $members[0];

            // Deduplicate identical names within the same trip
            $uniqueMembers = [];
            $seenNames = [];
            foreach ($members as $m) {
                $nameKey = strtolower(trim($m['nama']));
                if (isset($seenNames[$nameKey])) {
                    continue;
                }
                $seenNames[$nameKey] = true;
                $uniqueMembers[] = $m;
            }

            $names = array_column($uniqueMembers, 'nama');
            $namaPelaksana = implode(', ', $names);

            // Normalize group SPD: collect all non-empty SPDs across group members
            $memberSpds = array_values(array_unique(array_filter(array_column($uniqueMembers, 'nomor_spd'))));
            $normalizedSpd = '';
            if (count($memberSpds) > 1) {
                $candidate = SppdService::normalizeSingleGroupSpd(implode(', ', $memberSpds));
                // If members had different bases so comma remained, pick the first SPD so 1 group gets 1 SPD number
                $normalizedSpd = str_contains($candidate, ',') ? $memberSpds[0] : $candidate;
            } elseif (count($memberSpds) === 1) {
                $normalizedSpd = SppdService::normalizeSingleGroupSpd($memberSpds[0]);
            }

            if ($normalizedSpd === '' && $first['start_iso'] !== '') {
                try {
                    $normalizedSpd = SppdService::generateAutoNomorSpd(
                        null,
                        Carbon::createFromFormat('Y-m-d', $first['start_iso']),
                        count($uniqueMembers)
                    );
                } catch (\Throwable $e) {
                    $normalizedSpd = '';
                }
            }

            // Room rates: join distinct per-person rates or single rate
            $rates = array_map(fn ($m) => (int) ($m['tarif_kamar'] ?: 650000), $uniqueMembers);
            $distinctRates = array_values(array_unique($rates));
            $hargaKamarDisplay = count($distinctRates) === 1
                ? (string) $distinctRates[0]
                : implode('; ', $rates);

            $hotelKode = HotelInvoiceService::resolveHotelKode(null, $first['tujuan'], 'import_' . ($groupIdx + 1) . '_' . $first['tujuan']);
            $hotelInfo = $hotelCatalog[$hotelKode] ?? ['nama' => 'Hotel Mitra', 'kota' => $first['tujuan']];

            // Build per-person SPPD metadata (compatible with SppdService::build())
            $pegawaiSppd = [];
            foreach ($uniqueMembers as $m) {
                $pangkat = $m['pangkat_gol'] ?: '-';
                $jabatan = $m['jabatan'] ?: 'Pelaksana';
                $tingkat = $m['tingkat'] ?: 'C';
                $pegawaiSppd[] = [
                    'nama'              => $m['nama'],
                    'nip'               => $m['nip'] ?: '-',
                    'pangkat_golongan'  => $pangkat,
                    'jabatan_instansi'  => $jabatan,
                    'tingkat_biaya'     => $tingkat,
                    'pangkat_gol'       => $pangkat,
                    'jabatan'           => $jabatan,
                    'tingkat'           => $tingkat,
                    'nomor_spd_display' => $normalizedSpd,
                ];
            }

            // Infer kegiatan kategori & metadata defaults for generation
            $combinedText = trim($first['maksud'] . ' ' . $first['tujuan']);
            $kategori = $this->generator->detectKategori($combinedText);

            $ppkId = $first['ppk_id'] ?: ($defaultPpk ? (string) $defaultPpk->_id : '');
            $ppkNama = $first['ppk_nama'] ?: ($defaultPpk ? (string) $defaultPpk->nama : '');

            $items[] = [
                'selected' => true,
                'member_count' => count($uniqueMembers),
                'nomor_spd' => $normalizedSpd,
                'nama_pelaksana' => $namaPelaksana,
                'tempat_tujuan' => $first['tujuan'],
                'tgl_mulai' => $first['tgl_mulai'],
                'tgl_selesai' => $first['tgl_selesai'],
                'maksud_kegiatan' => $first['maksud'],
                'kategori' => $kategori,
                'hotel_kode' => $hotelKode,
                'hotel_nama' => $hotelInfo['nama'] ?? 'Hotel Mitra',
                'harga_kamar' => $hargaKamarDisplay,
                'ppk_id' => $ppkId,
                'ppk_nama' => $ppkNama,
                'mata_anggaran' => $first['mata_anggaran'],
                'angkutan' => $first['angkutan'],
                'tgl_perintah_iso' => $first['tgl_perintah_iso'],
                'pegawai_sppd' => $pegawaiSppd,
            ];
        }

        return $items;
    }

    private function parseAnyDate(?string $raw): ?Carbon
    {
        if ($raw === null) return null;
        $val = trim($raw);
        if ($val === '' || $this->isGarbageValue($val)) {
            return null;
        }

        // Ignore time-only strings like "16:36:25"
        if (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $val)) {
            return null;
        }

        // Excel serial number (e.g. 45917, or 45945.65698 / 45945,65698)
        $serialCandidate = str_replace(',', '.', $val);
        if (is_numeric($serialCandidate)) {
            $num = (float) $serialCandidate;
            // Valid modern dates in Excel serial: roughly 1980 (29221) to 2060 (58440)
            // Ignore timestamp decimals & tiny numbers (e.g. 0, 1, 3, 4)
            if ($num >= 29221 && $num <= 60000) {
                $iso = $this->excelSerialToIso($num);
                return $iso ? Carbon::createFromFormat('Y-m-d', $iso) : null;
            }
            return null;
        }

        // Already parsed ISO yyyy-mm-dd
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $m)) {
            try {
                $dt = Carbon::createFromFormat('Y-m-d', $val);
                return ($dt && $dt->year >= 1990) ? $dt : null;
            } catch (\Throwable $e) {
                return null;
            }
        }

        // dd/mm/yyyy or dd-mm-yyyy (reject 1900)
        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $val, $m)) {
            $day = (int) $m[1];
            $mon = (int) $m[2];
            $year = (int) $m[3];
            if ($year < 1990 || $day < 1 || $day > 31 || $mon < 1 || $mon > 12) {
                return null;
            }
            try {
                return Carbon::create($year, $mon, $day, 0, 0, 0);
            } catch (\Throwable $e) {
                return null;
            }
        }

        // Indonesian / English text dates: "11 September 2025", "16 Thg10 25", "16 Sep 2025"
        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{2,4})$/u', $val, $m)) {
            $day = (int) $m[1];
            $monKey = strtolower($m[2]);
            $year = (int) $m[3];
            if ($year < 100) $year += 2000;
            $mon = self::MONTH_MAP[$monKey] ?? null;
            if ($mon && $year >= 1990 && $day >= 1 && $day <= 31) {
                try {
                    return Carbon::create($year, $mon, $day, 0, 0, 0);
                } catch (\Throwable $e) {
                    return null;
                }
            }
        }

        // Fallback to existing LaporanGeneratorService parser
        $dt = $this->generator->parseTanggal($val);
        if ($dt && $dt->year >= 1990) {
            return $dt;
        }

        return null;
    }

    private function excelSerialToIso(float $serial): ?string
    {
        if ($serial < 2) return null;
        $days = (int) floor($serial);
        // Excel 1900 leap-year bug adjustment
        if ($days > 59) {
            $days -= 1;
        }
        try {
            return Carbon::create(1899, 12, 31, 0, 0, 0)->addDays($days)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function scanCombinedNameAndNip(array $row, array $ppkNips): array
    {
        foreach ($row as $cell) {
            $v = trim((string) $cell);
            if (preg_match('/^([^\/]+?)\s*\/\s*NIP\.?\s*(.*)$/i', $v, $m)) {
                $name = trim($m[1]);
                $nipDigits = preg_replace('/\D+/', '', $m[2]) ?? '';
                if (in_array($nipDigits, $ppkNips, true)) {
                    continue;
                }
                return ['nama' => $name, 'nip' => strlen($nipDigits) >= 8 ? $nipDigits : '-'];
            }
        }
        // Fallback: concatenated "Person Name.45908" in wide DLIP rows when col 2 was 0
        foreach ($row as $cell) {
            $v = trim((string) $cell);
            if (preg_match('/^([A-Za-zÀ-ÖØ-öø-ÿ][A-Za-zÀ-ÖØ-öø-ÿ.,\'\-\s]{3,55})\.(\d{5})$/u', $v, $m)) {
                $candidate = trim($m[1]);
                if (!preg_match('/(pengawalan|kegiatan|koordinasi|monitoring|evaluasi|direktorat|sekretariat)/i', $candidate)) {
                    return ['nama' => $candidate, 'nip' => '-'];
                }
            }
        }
        return ['nama' => '', 'nip' => '-'];
    }

    private function scanFallbackDestination(array $row, array $colMap): string
    {
        foreach ($row as $idx => $cell) {
            if ($idx === ($colMap['maksud'] ?? -1)) continue;
            $v = trim((string) $cell);
            if ($v === '' || $this->isGarbageValue($v) || mb_strlen($v) > 60) continue;
            if (preg_match('/^(Kab\.|Kota)\s+[A-Za-z]|,\s*(Jabar|Jateng|Jatim|Kalteng|Kaltim|Kalsel|Kalbar|Sulsel|Sulut|Sumut|Sumsel|Sumbar|Lampung|Banten|Bali|NTB|NTT|Papua)\b/i', $v)) {
                return $this->cleanDestination($v);
            }
        }
        return '';
    }

    private function scanDuplicateDatesInRow(array $row, array $colMap): array
    {
        $excludeCols = array_filter([
            $colMap['tgl_perintah'] ?? null,
        ], fn ($v) => $v !== null);

        $candidates = [];
        foreach ($row as $idx => $cell) {
            if (in_array($idx, $excludeCols, true)) continue;
            $val = trim((string) $cell);
            if ($val === '' || $this->isGarbageValue($val)) continue;
            // Skip if next cell or this looks like timestamp production date
            if (preg_match('/^\d{1,2}:\d{2}/', $row[$idx + 1] ?? '')) continue;
            // Only consider dd Month yyyy or dd-mm-yyyy or dd/mm/yyyy
            if (preg_match('/^\d{1,2}\s+[A-Za-z]{3,}\s+\d{4}$/', $val) || preg_match('/^\d{1,2}[\/\-]\d{1,2}[\/\-]\d{4}$/', $val)) {
                $dt = $this->parseAnyDate($val);
                if ($dt) {
                    $candidates[] = ['idx' => $idx, 'date' => $dt];
                }
            }
        }

        // Look for an adjacent pair of dates in the row (like cols 62-63 in DLIP Excel!)
        for ($i = 0; $i < count($candidates) - 1; $i++) {
            if ($candidates[$i + 1]['idx'] === $candidates[$i]['idx'] + 1) {
                $d1 = $candidates[$i]['date'];
                $d2 = $candidates[$i + 1]['date'];
                if ($d2->gte($d1) && $d1->diffInDays($d2) <= 30) {
                    return [$d1, $d2];
                }
            }
        }

        if (!empty($candidates)) {
            return [$candidates[0]['date'], $candidates[0]['date']->copy()];
        }

        return [null, null];
    }

    private function extractEmployeeNip(string $directNip, array $row, array $ppkNips): string
    {
        $cleanDirect = preg_replace('/\D+/', '', $directNip) ?? '';
        if (strlen($cleanDirect) >= 8 && !in_array($cleanDirect, $ppkNips, true)) {
            return $cleanDirect;
        }

        // Look for NIP patterns in row, avoiding PPK NIP and PPK neighboring columns
        foreach ($row as $idx => $cell) {
            $v = trim((string) $cell);
            if (preg_match('/NIP\.?\s*([0-9 ]{8,25})/i', $v, $m)) {
                $digits = preg_replace('/\D+/', '', $m[1]) ?? '';
                if (strlen($digits) >= 8 && !in_array($digits, $ppkNips, true)) {
                    // Also check previous cell isn't a PPK name
                    $prev = strtolower(trim((string) ($row[$idx - 1] ?? '')));
                    if (!str_contains($prev, 'parwoto') && !str_contains($prev, 'emir')) {
                        return $digits;
                    }
                }
            }
            if (preg_match('/^(19\d{16}|20\d{16})$/', $v) && !in_array($v, $ppkNips, true)) {
                return $v;
            }
        }

        return '-';
    }

    private function normalizeGol(string $directGol, array $row): string
    {
        $g = trim($directGol);
        // Check if row also has richer format like "III/b Penata Muda" or "IV/b Pembina Tk. I"
        foreach ($row as $cell) {
            $v = trim((string) $cell);
            if ($g !== '' && preg_match('/^' . preg_quote($g, '/') . '\b\s+[A-Za-z]/i', $v)) {
                return $v;
            }
        }
        return $g !== '' ? $g : '-';
    }

    private function normalizeAngkutan(string $raw): string
    {
        $a = trim($raw);
        if ($a === '') return 'Pesawat Terbang';
        if (stripos($a, 'umum') !== false || stripos($a, 'darat') !== false || stripos($a, 'mobil') !== false) {
            return 'Angkutan Umum/Darat';
        }
        if (stripos($a, 'pesawat') !== false || stripos($a, 'udara') !== false) {
            return 'Pesawat Terbang';
        }
        return $a;
    }

    private function normalizeTingkat(string $direct, array $row, string $gol): string
    {
        $t = strtoupper(trim($direct));
        if (in_array($t, ['A', 'B', 'C', 'D', 'E'], true)) {
            return $t;
        }
        foreach ($row as $cell) {
            $v = trim((string) $cell);
            if (in_array($v, ['A', 'B', 'C', 'D', 'E'], true)) {
                return $v;
            }
        }
        if (str_starts_with(strtoupper($gol), 'IV')) return 'B';
        return 'C';
    }

    private function deriveHotelRatePerNight(string $directHotel, string $hotelHeader, array $row, int $nights, int $daysCount): int
    {
        $directVal = $this->parseMoneyValue($directHotel);
        if ($directVal === null) {
            return 650000;
        }

        // If header explicitly denotes per-night room tariff ("Tarif Kamar", "Harga Kamar", "/malam"), keep as-is
        $isExplicitPerNightHeader = $hotelHeader !== '' && (
            str_contains($hotelHeader, 'tarif')
            || str_contains($hotelHeader, 'harga')
            || str_contains($hotelHeader, 'malam')
            || str_contains($hotelHeader, 'mlm')
        );
        if ($isExplicitPerNightHeader && $directVal >= 150000 && $directVal <= 5000000) {
            return $directVal;
        }

        // In total-spend columns (e.g. "Hotel" = 1.800.000 over 3 nights), divide total by nights when realistic
        if ($directVal > 0 && $nights > 1) {
            $expectedPerNight = (int) round($directVal / $nights);
            if ($expectedPerNight >= 200000 && $expectedPerNight <= 5000000) {
                return $expectedPerNight;
            }
        }

        if ($directVal >= 150000 && $directVal <= 5000000) {
            return $directVal;
        }

        return 650000;
    }

    private function parseMoneyValue(?string $raw): ?int
    {
        if ($raw === null) return null;
        $v = trim($raw);
        if ($v === '' || $this->isGarbageValue($v)) return null;
        if (preg_match('/[A-Za-z]{2,}/', $v)) return null;

        // Strip spaces, currency prefix, thousand dots, decimal ,00
        $v = preg_replace('/,\d{1,2}$/', '', $v) ?? $v;
        $digits = preg_replace('/[^\d]/', '', $v) ?? '';
        if ($digits === '') return null;

        $num = (int) $digits;
        return $num > 0 ? $num : null;
    }

    private function matchPpk(string $directPpk, array $row, $ppkList, $defaultPpk)
    {
        $haystack = strtolower($directPpk . ' ' . implode(' ', array_slice($row, -10)));
        foreach ($ppkList as $ppk) {
            $nipDigits = preg_replace('/\D+/', '', (string) $ppk->nip);
            if ($nipDigits !== '' && str_contains($haystack, $nipDigits)) {
                return $ppk;
            }
            $firstWord = strtolower(strtok(trim((string) $ppk->nama), ', ') ?: '');
            if ($firstWord !== '' && strlen($firstWord) >= 4 && str_contains($haystack, $firstWord)) {
                return $ppk;
            }
        }
        return $defaultPpk;
    }

    private function cleanDestination(string $raw): string
    {
        $t = trim($raw);
        $t = preg_replace('/\s+/', ' ', $t) ?? $t;
        return trim($t, " \t\n\r\0\x0B,.");
    }

    private function cleanMaksud(string $raw): string
    {
        $m = trim($raw);
        $m = preg_replace('/^#+/', '', $m) ?? $m;
        $m = preg_replace('/\.\d{5}$/', '', $m) ?? $m;
        $m = preg_replace('/\d{5}$/', '', $m) ?? $m;
        return trim($m);
    }
}
