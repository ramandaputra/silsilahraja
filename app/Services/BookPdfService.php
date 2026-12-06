<?php

namespace App\Services;

use App\Models\Person;
use Carbon\Carbon;
use TCPDF;

/**
 * Layanan pembuat file PDF langsung untuk Buku Silsilah (A4 Landscape, 1 bagan per halaman).
 */
class BookPdfService
{
    private const PT_TO_MM = 0.352777778;
    private const PAGE_WIDTH = 297.0;
    private const PAGE_HEIGHT = 210.0;
    private const MARGIN_X = 8.0;
    private const MARGIN_TOP = 6.5;
    private const MARGIN_BOTTOM = 6.5;
    private const FOOTER_TOP_Y = 186.5;

    /**
     * Menghasilkan byte binary PDF lengkap untuk seluruh lembar Buku Silsilah.
     *
     * @param array<int, array<string, mixed>> $sheets
     */
    public function render(array $sheets, int $totalSheets): string
    {
        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Silsilah Keluarga Raja');
        $pdf->SetAuthor('Kesultanan Riau-Lingga');
        $pdf->SetTitle('Buku Silsilah Kesultanan Riau-Lingga');
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(self::MARGIN_X, self::MARGIN_TOP, self::MARGIN_X);
        $pdf->SetAutoPageBreak(false, 0);

        $printedAt = Carbon::now('Asia/Jakarta')->translatedFormat('d F Y, H:i') . ' WIB';

        if (empty($sheets)) {
            $pdf->AddPage('L', 'A4');
            $pdf->SetFont('dejavusans', 'B', 14);
            $pdf->SetTextColor(55, 65, 81);
            $pdf->SetXY(self::MARGIN_X, 95);
            $pdf->Cell(self::PAGE_WIDTH - 2 * self::MARGIN_X, 10, 'Belum ada data silsilah tercatat.', 0, 0, 'C');

            return $pdf->Output('Buku-Silsilah-Kesultanan-Riau-Lingga.pdf', 'S');
        }

        foreach ($sheets as $sheet) {
            $pdf->AddPage('L', 'A4');
            $headerBottomY = $this->drawSheetHeader($pdf, $sheet, $totalSheets, $printedAt);
            $this->drawSheetFooter($pdf, $sheet);

            $treeTopY = $headerBottomY + 2.5;
            $availW = self::PAGE_WIDTH - 2 * self::MARGIN_X;
            $availH = max(60.0, self::FOOTER_TOP_Y - 2.5 - $treeTopY);

            $this->renderSheetTree($pdf, $sheet, $treeTopY, $availW, $availH);
        }

        return $pdf->Output('Buku-Silsilah-Kesultanan-Riau-Lingga.pdf', 'S');
    }

    /**
     * Menggambar header lembar zuriat dan mengembalikan koordinat Y garis pemisah bawah.
     *
     * @param array<string, mixed> $sheet
     */
    private function drawSheetHeader(TCPDF $pdf, array $sheet, int $totalSheets, string $printedAt): float
    {
        /** @var Person $root */
        $root = $sheet['root'];
        $title = 'ZURIAT ' . mb_strtoupper((string) $root->nama_lengkap, 'UTF-8');
        if (!empty($root->nama_pasangan)) {
            $firstSpouse = trim((string) explode(',', (string) $root->nama_pasangan)[0]);
            if ($firstSpouse !== '') {
                $title .= ' DAN ' . mb_strtoupper($firstSpouse, 'UTF-8');
            }
        }

        $pageLabel = 'Halaman ' . $sheet['number'] . ' / ' . $totalSheets;

        $pdf->SetFont('dejavusansmono', 'B', 9.5);
        $pageLabelW = $pdf->GetStringWidth($pageLabel) + 2.0;

        $contentW = self::PAGE_WIDTH - 2 * self::MARGIN_X;
        $titleMaxW = max(120.0, $contentW - $pageLabelW - 4.0);

        $pdf->SetFont('dejavuserif', 'B', 11.5);
        $pdf->SetTextColor(17, 24, 39);
        $pdf->SetXY(self::MARGIN_X, self::MARGIN_TOP);
        $pdf->MultiCell($titleMaxW, 5.0, $title, 0, 'L', false, 1);
        $afterTitleY = $pdf->GetY();

        $pdf->SetFont('dejavusansmono', 'B', 9.5);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->SetXY(self::PAGE_WIDTH - self::MARGIN_X - $pageLabelW, self::MARGIN_TOP);
        $pdf->Cell($pageLabelW, 5.0, $pageLabel, 0, 0, 'R');

        $subParts = [];
        if (!empty($sheet['from_sheet'])) {
            $subParts[] = 'Lanjutan dari Hal. ' . $sheet['from_sheet'];
        }
        $subParts[] = 'Dicetak pada: ' . $printedAt;
        $subline = implode('  |  ', $subParts);

        $pdf->SetFont('dejavusansmono', '', 8.0);
        $pdf->SetTextColor(75, 85, 99);
        $pdf->SetXY(self::MARGIN_X, $afterTitleY + 0.3);
        $pdf->Cell($contentW, 4.0, $subline, 0, 1, 'L');

        $ruleY = $pdf->GetY() + 1.2;
        $pdf->SetDrawColor(156, 163, 175);
        $pdf->SetLineWidth(0.25);
        $pdf->Line(self::MARGIN_X, $ruleY, self::PAGE_WIDTH - self::MARGIN_X, $ruleY);

        return $ruleY;
    }

    /**
     * Menggambar footer keterangan simbol, leluhur puncak, dan sumber di bagian bawah halaman.
     *
     * @param array<string, mixed> $sheet
     */
    private function drawSheetFooter(TCPDF $pdf, array $sheet): void
    {
        $pdf->SetDrawColor(156, 163, 175);
        $pdf->SetLineWidth(0.25);
        $pdf->Line(self::MARGIN_X, self::FOOTER_TOP_Y, self::PAGE_WIDTH - self::MARGIN_X, self::FOOTER_TOP_Y);

        $labelX = self::MARGIN_X;
        $colonX = self::MARGIN_X + 32.0;
        $valueX = self::MARGIN_X + 35.0;
        $rowH = 4.5;
        $y = self::FOOTER_TOP_Y + 1.8;

        // Baris 1: CATATAN + ikon vektor simbol
        $pdf->SetFont('dejavusansmono', 'B', 8.5);
        $pdf->SetTextColor(31, 41, 55);
        $pdf->SetXY($labelX, $y);
        $pdf->Cell(31.0, $rowH, 'CATATAN', 0, 0, 'L');
        $pdf->SetXY($colonX, $y);
        $pdf->Cell(3.0, $rowH, ':', 0, 0, 'C');

        $cx = $valueX;
        $iconMidY = $y + ($rowH / 2.0);
        $pdf->SetFont('dejavusansmono', '', 8.5);

        $this->drawGenderIcon($pdf, 'L', $cx + 1.5, $iconMidY, 2.7);
        $cx += 4.2;
        $pdf->SetXY($cx, $y);
        $maleTxt = 'LAKI-LAKI';
        $maleW = $pdf->GetStringWidth($maleTxt) + 4.5;
        $pdf->Cell($maleW, $rowH, $maleTxt, 0, 0, 'L');
        $cx += $maleW;

        $this->drawGenderIcon($pdf, 'P', $cx + 1.5, $iconMidY, 2.7);
        $cx += 4.2;
        $pdf->SetXY($cx, $y);
        $femTxt = 'PEREMPUAN';
        $femW = $pdf->GetStringWidth($femTxt) + 4.5;
        $pdf->Cell($femW, $rowH, $femTxt, 0, 0, 'L');
        $cx += $femW;

        $this->drawSpouseIcon($pdf, $cx + 1.8, $iconMidY, 2.7);
        $cx += 4.8;
        $pdf->SetXY($cx, $y);
        $pdf->Cell(80.0, $rowH, 'MENIKAH / KAWIN DENGAN', 0, 0, 'L');

        // Baris 2: LELUHUR PUNCAK
        $y += $rowH + 0.5;
        /** @var Person $topRoot */
        $topRoot = $sheet['top_root'];
        $topName = mb_strtoupper((string) $topRoot->nama_lengkap, 'UTF-8');
        if (!empty($topRoot->gelar_pembeda)) {
            $topName .= ' (' . mb_strtoupper((string) $topRoot->gelar_pembeda, 'UTF-8') . ')';
        }

        $pdf->SetFont('dejavusansmono', 'B', 8.5);
        $pdf->SetXY($labelX, $y);
        $pdf->Cell(31.0, $rowH, 'LELUHUR PUNCAK', 0, 0, 'L');
        $pdf->SetXY($colonX, $y);
        $pdf->Cell(3.0, $rowH, ':', 0, 0, 'C');
        $pdf->SetFont('dejavusansmono', '', 8.5);
        $pdf->SetXY($valueX, $y);
        $pdf->Cell(self::PAGE_WIDTH - self::MARGIN_X - $valueX, $rowH, $topName, 0, 0, 'L');

        // Baris 3: SUMBER
        $y += $rowH + 0.5;
        $pdf->SetFont('dejavusansmono', 'B', 8.5);
        $pdf->SetXY($labelX, $y);
        $pdf->Cell(31.0, $rowH, 'SUMBER', 0, 0, 'L');
        $pdf->SetXY($colonX, $y);
        $pdf->Cell(3.0, $rowH, ':', 0, 0, 'C');
        $pdf->SetFont('dejavusansmono', '', 8.5);
        $pdf->SetXY($valueX, $y);
        $pdf->Cell(self::PAGE_WIDTH - self::MARGIN_X - $valueX, $rowH, 'Silsilah Keturunan Kesultanan Riau-Lingga', 0, 0, 'L');
    }

    /**
     * Menghitung ukuran font terbesar yang muat dalam area halaman lalu merender pohon dan konektor.
     *
     * @param array<string, mixed> $sheet
     */
    private function renderSheetTree(TCPDF $pdf, array $sheet, float $treeTopY, float $availW, float $availH): void
    {
        $evaluateMode = function (bool $useWrap) use ($pdf, $sheet, $availW, $availH): array {
            $low = 6.5;
            $high = 26.0;
            $bestFont = $low;

            for ($i = 0; $i < 11; $i++) {
                $mid = round((($low + $high) / 2.0) * 4.0) / 4.0;
                $layout = $this->computeLayout($pdf, $sheet, $mid, $useWrap);
                if ($layout['totalW'] <= $availW && $layout['totalH'] <= $availH) {
                    $bestFont = $mid;
                    $low = $mid;
                } else {
                    $high = $mid;
                }
                if ($high - $low < 0.25) {
                    break;
                }
            }

            $bestFont = floor($bestFont * 4.0) / 4.0;
            $layout = $this->computeLayout($pdf, $sheet, $bestFont, $useWrap);
            $scale = min(1.0, $availW / max(1.0, $layout['totalW']), $availH / max(1.0, $layout['totalH']));

            return [
                'useWrap' => $useWrap,
                'fontPt' => $bestFont,
                'scale' => $scale,
                'effectiveFont' => $bestFont * $scale,
                'layout' => $layout,
            ];
        };

        $chosen = $evaluateMode(false);
        if ($chosen['effectiveFont'] < 10.5) {
            $wrapped = $evaluateMode(true);
            if ($wrapped['effectiveFont'] > $chosen['effectiveFont'] * 1.12) {
                $chosen = $wrapped;
            }
        }

        // Jika ukuran minimum tetap melampaui batas (mis. cabang sangat lebar), skalakan huruf secara eksak
        $layout = $chosen['layout'];
        $finalFontPt = $chosen['fontPt'];
        if ($chosen['scale'] < 0.999) {
            $finalFontPt = max(4.5, round($chosen['fontPt'] * $chosen['scale'] * 4.0) / 4.0);
            $layout = $this->computeLayout($pdf, $sheet, $finalFontPt, $chosen['useWrap']);
            // Penjaga akhir agar tidak melebihi batas area walau selisih metrik kecil
            $safetyScale = min(1.0, $availW / max(1.0, $layout['totalW']), $availH / max(1.0, $layout['totalH']));
            if ($safetyScale < 0.99) {
                $finalFontPt = max(4.0, floor($finalFontPt * $safetyScale * 4.0) / 4.0);
                $layout = $this->computeLayout($pdf, $sheet, $finalFontPt, $chosen['useWrap']);
            }
        }

        $offsetX = self::MARGIN_X + max(0.0, ($availW - $layout['totalW']) / 2.0);
        $offsetY = $treeTopY;
        $fontMm = $finalFontPt * self::PT_TO_MM;

        // 1. Gambar seluruh garis penghubung ortogonal
        $pdf->SetDrawColor(17, 24, 39);
        $pdf->SetLineWidth(max(0.24, min(0.65, $fontMm * 0.085)));

        foreach ($layout['lines'] as $seg) {
            $pdf->Line(
                $offsetX + $seg['x1'],
                $offsetY + $seg['y1'],
                $offsetX + $seg['x2'],
                $offsetY + $seg['y2']
            );
        }

        // 2. Gambar seluruh kotak tokoh dan daftar daun
        foreach ($layout['boxes'] as $box) {
            $this->drawPersonBox($pdf, $box, $offsetX + $box['x'], $offsetY + $box['y'], $finalFontPt);
        }
    }

    /**
     * Menghitung posisi 2D seluruh node dan segmen garis pada skala milimeter.
     *
     * @param array<string, mixed> $sheet
     * @return array{totalW: float, totalH: float, boxes: array<int, array<string, mixed>>, lines: array<int, array<string, float>>}
     */
    private function computeLayout(TCPDF $pdf, array $sheet, float $fontPt, bool $useWrap): array
    {
        $fontMm = $fontPt * self::PT_TO_MM;
        $gaps = [
            'sibling' => max(2.2, $fontMm * 0.70),
            'branch' => max(4.8, $fontMm * 1.40),
            'single' => max(3.2, $fontMm * 0.90),
            'leaf' => max(0.6, $fontMm * 0.16),
        ];

        $rootNode = $sheet['root'];
        $childrenMap = $sheet['children_map'];
        $branchTypeMap = $sheet['branch_type_map'];
        $continuationMap = $sheet['continuation_map'] ?? [];

        $tree = $this->buildModelNode($pdf, $rootNode, $childrenMap, $branchTypeMap, $continuationMap, $fontPt, $useWrap, $gaps['leaf']);
        $this->assignLocalY($tree, 0.0, $gaps);
        $this->packSubtree2D($tree, $gaps);

        $flatNodes = [];
        $this->flattenNodes($tree, 0.0, $flatNodes);

        $minLeft = INF;
        $maxRight = -INF;
        $maxBottom = 0.0;
        foreach ($flatNodes as $n) {
            $minLeft = min($minLeft, $n['centerX'] - ($n['w'] / 2.0));
            $maxRight = max($maxRight, $n['centerX'] + ($n['w'] / 2.0));
            $maxBottom = max($maxBottom, $n['y'] + $n['h']);
        }

        $padX = 1.5;
        $shiftX = -$minLeft + $padX;
        $totalW = max(1.0, ($maxRight - $minLeft) + ($padX * 2.0));
        $totalH = max(1.0, $maxBottom + 1.0);

        $boxes = [];
        $lines = [];

        foreach ($flatNodes as $n) {
            $absCenterX = $n['centerX'] + $shiftX;
            $boxX = $absCenterX - ($n['w'] / 2.0);
            $boxY = $n['y'];

            if (!empty($n['isLeafStack'])) {
                $curY = $boxY;
                foreach ($n['leafItems'] as $item) {
                    $item['x'] = $boxX;
                    $item['y'] = $curY;
                    $boxes[] = $item;
                    $curY += $item['h'] + $gaps['leaf'];
                }
            } else {
                $n['x'] = $boxX;
                $boxes[] = $n;
            }

            if (empty($n['children'])) {
                continue;
            }

            $pyBottom = $n['y'] + $n['h'];
            if (count($n['children']) === 1) {
                $child = $n['children'][0];
                $childAbsX = $child['centerX'] + $shiftX;
                $lines[] = [
                    'x1' => $absCenterX,
                    'y1' => $pyBottom,
                    'x2' => $childAbsX,
                    'y2' => $child['y'],
                ];
            } else {
                $barY = $pyBottom + ($gaps['branch'] / 2.0);
                $firstX = $n['children'][0]['centerX'] + $shiftX;
                $lastX = $n['children'][count($n['children']) - 1]['centerX'] + $shiftX;

                $lines[] = ['x1' => $absCenterX, 'y1' => $pyBottom, 'x2' => $absCenterX, 'y2' => $barY];
                $lines[] = ['x1' => $firstX, 'y1' => $barY, 'x2' => $lastX, 'y2' => $barY];
                foreach ($n['children'] as $child) {
                    $cx = $child['centerX'] + $shiftX;
                    $lines[] = ['x1' => $cx, 'y1' => $barY, 'x2' => $cx, 'y2' => $child['y']];
                }
            }
        }

        return [
            'totalW' => $totalW,
            'totalH' => $totalH,
            'boxes' => $boxes,
            'lines' => $lines,
        ];
    }

    /**
     * Membangun model node beserta dimensi kotak terukur langsung oleh TCPDF.
     *
     * @param array<int, array<int, Person>> $childrenMap
     * @param array<int, string> $branchTypeMap
     * @param array<int, int> $continuationMap
     * @return array<string, mixed>
     */
    private function buildModelNode(
        TCPDF $pdf,
        Person $person,
        array $childrenMap,
        array $branchTypeMap,
        array $continuationMap,
        float $fontPt,
        bool $useWrap,
        float $leafGap
    ): array {
        $box = $this->measurePersonBox($pdf, $person, $continuationMap[$person->id] ?? null, $fontPt, $useWrap);
        $box['children'] = [];
        $box['relX'] = 0.0;
        $box['centerX'] = 0.0;
        $box['y'] = 0.0;
        $box['isLeafStack'] = false;

        $kids = $childrenMap[$person->id] ?? [];
        if (empty($kids)) {
            return $box;
        }

        $branchType = $branchTypeMap[$person->id] ?? 'horizontal';
        if ($branchType === 'vertical_stack') {
            $leafItems = [];
            $maxW = 0.0;
            $totalH = 0.0;
            foreach ($kids as $idx => $leafPerson) {
                $item = $this->measurePersonBox($pdf, $leafPerson, $continuationMap[$leafPerson->id] ?? null, $fontPt, $useWrap);
                $leafItems[] = $item;
                $maxW = max($maxW, $item['w']);
                $totalH += $item['h'] + ($idx > 0 ? $leafGap : 0.0);
            }

            $box['children'][] = [
                'isLeafStack' => true,
                'leafItems' => $leafItems,
                'w' => $maxW,
                'h' => $totalH,
                'children' => [],
                'relX' => 0.0,
                'centerX' => 0.0,
                'y' => 0.0,
            ];

            return $box;
        }

        foreach ($kids as $kid) {
            $box['children'][] = $this->buildModelNode($pdf, $kid, $childrenMap, $branchTypeMap, $continuationMap, $fontPt, $useWrap, $leafGap);
        }

        return $box;
    }

    /**
     * Mengukur lebar & tinggi pasti satu kotak tokoh berdasarkan metrik font PDF.
     *
     * @return array<string, mixed>
     */
    private function measurePersonBox(TCPDF $pdf, Person $person, ?int $contSheet, float $fontPt, bool $useWrap): array
    {
        $fontMm = $fontPt * self::PT_TO_MM;
        $lineH = $fontMm * 1.24;
        $iconW = $fontMm * 1.25;
        $hPad = $fontMm * 0.45;
        $vPad = $fontMm * 0.25;
        $maxTextW = $useWrap ? ($fontMm * 14.0) : null;

        $rawLines = [
            [
                'icon' => $person->jenis_kelamin === 'P' ? 'P' : 'L',
                'text' => mb_strtoupper((string) $person->nama_lengkap, 'UTF-8'),
                'style' => 'B',
                'color' => [0, 0, 0],
            ],
        ];

        if (!empty($person->gelar_pembeda)) {
            $rawLines[] = [
                'icon' => null,
                'text' => mb_strtoupper((string) $person->gelar_pembeda, 'UTF-8'),
                'style' => '',
                'color' => [31, 41, 55],
            ];
        }

        if ($person->has_duplicate_name && !empty($person->nasab)) {
            $rawLines[] = [
                'icon' => null,
                'text' => (string) $person->nasab,
                'style' => 'B',
                'color' => [146, 64, 14],
            ];
        }

        if (!empty($person->nama_pasangan)) {
            $spouses = array_filter(array_map('trim', explode(',', (string) $person->nama_pasangan)));
            foreach ($spouses as $sp) {
                $rawLines[] = [
                    'icon' => 'spouse',
                    'text' => mb_strtoupper($sp, 'UTF-8'),
                    'style' => 'I',
                    'color' => [55, 65, 81],
                ];
            }
        }

        if ($contSheet !== null) {
            $rawLines[] = [
                'icon' => null,
                'text' => '(Lanjut Hal. ' . $contSheet . ')',
                'style' => 'B',
                'color' => [0, 89, 187],
            ];
        }

        $rendered = [];
        $widestLine = 0.0;

        foreach ($rawLines as $entry) {
            $pdf->SetFont('dejavusans', $entry['style'], $fontPt);
            $wrapped = $this->wrapLineToWidth($pdf, $entry['text'], $maxTextW);
            foreach ($wrapped as $idx => $txt) {
                $w = $pdf->GetStringWidth($txt);
                $widestLine = max($widestLine, $w);
                $rendered[] = [
                    'icon' => $idx === 0 ? $entry['icon'] : null,
                    'text' => $txt,
                    'style' => $entry['style'],
                    'color' => $entry['color'],
                ];
            }
        }

        return [
            'w' => $iconW + $widestLine + ($hPad * 2.0),
            'h' => (count($rendered) * $lineH) + ($vPad * 2.0),
            'rendered' => $rendered,
            'lineH' => $lineH,
            'iconW' => $iconW,
            'hPad' => $hPad,
            'vPad' => $vPad,
        ];
    }

    /**
     * Memecah satu baris panjang menjadi beberapa baris bila mode pembungkusan aktif.
     *
     * @return array<int, string>
     */
    private function wrapLineToWidth(TCPDF $pdf, string $text, ?float $maxW): array
    {
        if ($maxW === null || $pdf->GetStringWidth($text) <= $maxW) {
            return [$text];
        }

        $words = preg_split('/\s+/', trim($text)) ?: [$text];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $candidate = $current === '' ? $word : $current . ' ' . $word;
            if ($current !== '' && $pdf->GetStringWidth($candidate) > $maxW) {
                $lines[] = $current;
                $current = $word;
            } else {
                $current = $candidate;
            }
        }

        if ($current !== '') {
            $lines[] = $current;
        }

        return $lines ?: [$text];
    }

    /**
     * Menentukan koordinat Y relatif untuk setiap node terhadap orang tuanya.
     *
     * @param array<string, mixed> $node
     * @param array<string, float> $gaps
     */
    private function assignLocalY(array &$node, float $y, array $gaps): void
    {
        $node['y'] = $y;
        $count = count($node['children']);
        if ($count === 1) {
            $this->assignLocalY($node['children'][0], $y + $node['h'] + $gaps['single'], $gaps);
        } elseif ($count > 1) {
            $childY = $y + $node['h'] + $gaps['branch'];
            foreach ($node['children'] as &$child) {
                $this->assignLocalY($child, $childY, $gaps);
            }
            unset($child);
        }
    }

    /**
     * Menata subtree secara rapat (2D contour packing) tanpa kotak saling bertabrakan.
     *
     * @param array<string, mixed> $node
     * @param array<string, float> $gaps
     * @return array<int, array<string, mixed>>
     */
    private function packSubtree2D(array &$node, array $gaps): array
    {
        $selfRect = [
            'y1' => $node['y'],
            'y2' => $node['y'] + $node['h'],
            'left' => -$node['w'] / 2.0,
            'right' => $node['w'] / 2.0,
            'isBox' => true,
        ];

        $childCount = count($node['children']);
        if ($childCount === 0) {
            return [$selfRect];
        }

        if ($childCount === 1) {
            $node['children'][0]['relX'] = 0.0;
            $childRects = $this->packSubtree2D($node['children'][0], $gaps);
            $stemRect = [
                'y1' => $node['y'] + $node['h'],
                'y2' => $node['children'][0]['y'],
                'left' => -1.5,
                'right' => 1.5,
                'isBox' => false,
            ];

            return array_merge([$selfRect, $stemRect], $childRects);
        }

        $placedRectsList = [];
        $mergedRects = [];

        foreach ($node['children'] as $index => &$child) {
            $rawRects = $this->packSubtree2D($child, $gaps);

            if ($index === 0) {
                $child['relX'] = 0.0;
                $placedRectsList[$index] = $rawRects;
                $mergedRects = array_merge($mergedRects, $rawRects);
                continue;
            }

            $shift = -INF;
            foreach ($mergedRects as $rA) {
                foreach ($rawRects as $rB) {
                    if ($rA['y1'] < $rB['y2'] + 1.5 && $rB['y1'] < $rA['y2'] + 1.5) {
                        $minGap = ($rA['isBox'] && $rB['isBox']) ? $gaps['sibling'] : min(3.0, $gaps['sibling']);
                        $candidate = $rA['right'] + $minGap - $rB['left'];
                        if ($candidate > $shift) {
                            $shift = $candidate;
                        }
                    }
                }
            }

            if (!is_finite($shift)) {
                $prev = $node['children'][$index - 1];
                $shift = $prev['relX'] + ($prev['w'] / 2.0) + $gaps['sibling'] + ($child['w'] / 2.0);
            }

            $child['relX'] = $shift;

            $shiftedRects = [];
            foreach ($rawRects as $r) {
                $r['left'] += $shift;
                $r['right'] += $shift;
                $shiftedRects[] = $r;
            }
            $placedRectsList[$index] = $shiftedRects;
            $mergedRects = array_merge($mergedRects, $shiftedRects);
        }
        unset($child);

        $firstRelX = $node['children'][0]['relX'];
        $lastRelX = $node['children'][$childCount - 1]['relX'];
        $mid = ($firstRelX + $lastRelX) / 2.0;

        foreach ($node['children'] as &$child) {
            $child['relX'] -= $mid;
        }
        unset($child);

        foreach ($mergedRects as &$r) {
            $r['left'] -= $mid;
            $r['right'] -= $mid;
        }
        unset($r);

        $barY = $node['y'] + $node['h'] + ($gaps['branch'] / 2.0);
        $connectorRects = [
            ['y1' => $node['y'] + $node['h'], 'y2' => $barY, 'left' => -1.5, 'right' => 1.5, 'isBox' => false],
            ['y1' => $barY - 1.0, 'y2' => $barY + 1.0, 'left' => $firstRelX - $mid, 'right' => $lastRelX - $mid, 'isBox' => false],
        ];
        foreach ($node['children'] as $c) {
            $connectorRects[] = [
                'y1' => $barY,
                'y2' => $c['y'],
                'left' => $c['relX'] - 1.5,
                'right' => $c['relX'] + 1.5,
                'isBox' => false,
            ];
        }

        return array_merge([$selfRect], $connectorRects, $mergedRects);
    }

    /**
     * Meratakan tree ke array linear dengan centerX absolut.
     *
     * @param array<string, mixed> $node
     * @param array<int, array<string, mixed>> $list
     */
    private function flattenNodes(array &$node, float $centerX, array &$list): void
    {
        $node['centerX'] = $centerX;
        $list[] = $node;
        foreach ($node['children'] as &$child) {
            $this->flattenNodes($child, $centerX + $child['relX'], $list);
        }
        unset($child);
    }

    /**
     * Menggambar teks dan ikon vektor untuk satu kotak tokoh pada koordinat PDF.
     *
     * @param array<string, mixed> $box
     */
    private function drawPersonBox(TCPDF $pdf, array $box, float $x, float $y, float $fontPt): void
    {
        $curY = $y + $box['vPad'];
        $textX = $x + $box['hPad'] + $box['iconW'];
        $iconCenterX = $x + $box['hPad'] + ($box['iconW'] * 0.42);
        $iconSize = $box['lineH'] * 0.62;
        $textW = max(1.0, $box['w'] - ($box['hPad'] * 2.0) - $box['iconW']);

        foreach ($box['rendered'] as $line) {
            if ($line['icon'] === 'L' || $line['icon'] === 'P') {
                $this->drawGenderIcon($pdf, $line['icon'], $iconCenterX, $curY + ($box['lineH'] * 0.50), $iconSize);
            } elseif ($line['icon'] === 'spouse') {
                $this->drawSpouseIcon($pdf, $iconCenterX, $curY + ($box['lineH'] * 0.50), $iconSize);
            }

            $pdf->SetFont('dejavusans', $line['style'], $fontPt);
            $pdf->SetTextColor($line['color'][0], $line['color'][1], $line['color'][2]);
            $pdf->SetXY($textX, $curY);
            $pdf->Cell($textW, $box['lineH'], $line['text'], 0, 0, 'L', false, '', 0, false, 'T', 'M');

            $curY += $box['lineH'];
        }
    }

    /**
     * Menggambar simbol gender vektor (Laki-laki / Perempuan) berwarna hitam tajam.
     */
    private function drawGenderIcon(TCPDF $pdf, string $gender, float $cx, float $cy, float $size): void
    {
        $r = max(0.55, $size * 0.30);
        $stroke = max(0.18, $size * 0.09);
        $pdf->SetDrawColor(17, 24, 39);
        $pdf->SetLineWidth($stroke);

        if ($gender === 'L') {
            $ox = $cx - ($r * 0.25);
            $oy = $cy + ($r * 0.25);
            $pdf->Circle($ox, $oy, $r);
            $ax1 = $ox + ($r * 0.71);
            $ay1 = $oy - ($r * 0.71);
            $ax2 = $ax1 + ($r * 0.95);
            $ay2 = $ay1 - ($r * 0.95);
            $pdf->Line($ax1, $ay1, $ax2, $ay2);
            $pdf->Line($ax2 - ($r * 0.65), $ay2, $ax2, $ay2);
            $pdf->Line($ax2, $ay2 + ($r * 0.65), $ax2, $ay2);
        } else {
            $oy = $cy - ($r * 0.30);
            $pdf->Circle($cx, $oy, $r);
            $topStem = $oy + $r;
            $botStem = $topStem + ($r * 1.25);
            $crossY = $topStem + ($r * 0.70);
            $pdf->Line($cx, $topStem, $cx, $botStem);
            $pdf->Line($cx - ($r * 0.65), $crossY, $cx + ($r * 0.65), $crossY);
        }
    }

    /**
     * Menggambar simbol rantai pasangan vektor (dua cincin bertaut).
     */
    private function drawSpouseIcon(TCPDF $pdf, float $cx, float $cy, float $size): void
    {
        $r = max(0.50, $size * 0.26);
        $stroke = max(0.16, $size * 0.08);
        $pdf->SetDrawColor(75, 85, 99);
        $pdf->SetLineWidth($stroke);
        $pdf->Circle($cx - ($r * 0.42), $cy, $r);
        $pdf->Circle($cx + ($r * 0.42), $cy, $r);
    }
}
