<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Services\BookPdfService;
use Illuminate\Http\Response;

class BookController extends Controller
{
    private const SMALL_TREE_THRESHOLD = 28;
    private const MAX_NODES_PER_SHEET = 28;
    private const INLINE_SUBTREE_LIMIT = 14;
    private const MAX_SHEET_COLUMNS = 10;

    /**
     * Menampilkan halaman Buku Silsilah sebagai tampilan preview PDF
     * yang merekap seluruh bagan trah menjadi lembar-lembar A4 siap cetak.
     */
    public function index()
    {
        return view('public.book.index', $this->buildBookData());
    }

    /**
     * Menghasilkan dan mengunduh file PDF Buku Silsilah secara langsung tanpa preview.
     */
    public function download(BookPdfService $pdfService): Response
    {
        $data = $this->buildBookData();
        $pdfBinary = $pdfService->render($data['sheets'], $data['totalSheets']);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Buku-Silsilah-Kesultanan-Riau-Lingga.pdf"',
            'Cache-Control' => 'private, max-age=0, must-revalidate',
        ]);
    }

    /**
     * Menyusun seluruh lembar bagan trah dan indeks pencarian buku secara konsisten.
     *
     * @return array<string, mixed>
     */
    private function buildBookData(): array
    {
        $allPeople = Person::with(['father', 'mother'])
            ->orderBy('tanggal_lahir', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $peopleById = $allPeople->keyBy('id');
        $childrenMap = [];

        foreach ($allPeople as $person) {
            $primaryParentId = null;
            if (!empty($person->father_id) && $peopleById->has($person->father_id)) {
                $primaryParentId = $person->father_id;
            } elseif (!empty($person->mother_id) && $peopleById->has($person->mother_id)) {
                $primaryParentId = $person->mother_id;
            }

            if ($primaryParentId !== null) {
                $childrenMap[$primaryParentId][] = $person;
            }
        }

        // Pre-warm cache nama ganda agar tidak ada query berulang saat merender semua node
        if ($allPeople->isNotEmpty()) {
            $allPeople->first()->has_duplicate_name;
        }

        // Hitung ukuran subtree dan perkiraan lebar kolom horizontal tiap tokoh untuk pemecahan halaman PDF
        $subtreeCounts = [];
        $columnCounts = [];
        foreach ($allPeople as $person) {
            $this->countSubtree($person->id, $childrenMap, $subtreeCounts);
            $this->countLeafColumns($person->id, $childrenMap, $columnCounts);
        }

        // Kumpulkan seluruh Leluhur Utama secara kronologis/urutan ID
        $roots = $allPeople->filter(function (Person $p) use ($peopleById) {
            $hasFather = !empty($p->father_id) && $peopleById->has($p->father_id);
            $hasMother = !empty($p->mother_id) && $peopleById->has($p->mother_id);

            return !$hasFather && !$hasMother;
        })->sortBy('id')->values();

        $sheets = [];
        $personSheetMap = [];

        foreach ($roots as $root) {
            $this->collectSheetsForRoot(
                $root,
                $root,
                $allPeople,
                $peopleById,
                $childrenMap,
                $subtreeCounts,
                $columnCounts,
                $sheets,
                $personSheetMap
            );
        }

        $totalSheets = count($sheets);
        $totalPeople = $allPeople->count();
        $totalRoots = $roots->count();

        // Bangun daftar indeks pencarian cepat tokoh -> nomor halaman
        $searchIndex = [];
        foreach ($allPeople as $p) {
            $searchIndex[] = [
                'id' => $p->id,
                'name' => $p->nama_lengkap,
                'gelar' => $p->gelar_pembeda,
                'nasab' => $p->nasab,
                'sheet' => $personSheetMap[$p->id] ?? 1,
            ];
        }

        return compact(
            'sheets',
            'totalSheets',
            'totalPeople',
            'totalRoots',
            'peopleById',
            'searchIndex'
        );
    }

    /**
     * Memecah satu pohon leluhur besar secara rekursif (DFS) menjadi lembar-lembar PDF A4 yang terbaca jelas.
     *
     * @param \Illuminate\Support\Collection<int, Person> $allPeople
     * @param \Illuminate\Support\Collection<int, Person> $peopleById
     * @param array<int, array<int, Person>> $childrenMap
     * @param array<int, int> $subtreeCounts
     * @param array<int, array<string, mixed>> $sheets
     * @param array<int, int> $personSheetMap
     */
    private function collectSheetsForRoot(
        Person $topRoot,
        Person $startPerson,
        $allPeople,
        $peopleById,
        array $childrenMap,
        array $subtreeCounts,
        array $columnCounts,
        array &$sheets,
        array &$personSheetMap,
        ?int $fromSheet = null
    ): int {
        $sheetNumber = count($sheets) + 1;
        $totalSub = $subtreeCounts[$startPerson->id] ?? 1;
        $totalCols = $columnCounts[$startPerson->id] ?? 1;

        $includedIds = [$startPerson->id => true];
        $sheetChildrenMap = [];
        $continuationChildIds = [];
        $reservedNodes = 1;
        $reservedCols = 1;

        // Helper lokal untuk memperluas seluruh subtree tokoh ke lembar aktif saat sudah dipastikan muat
        $includeWholeSubtree = function (int $rootId) use (&$childrenMap, &$sheetChildrenMap, &$includedIds): void {
            $stack = [$rootId];
            while (!empty($stack)) {
                $currId = array_pop($stack);
                $kids = $childrenMap[$currId] ?? [];
                if (empty($kids)) {
                    continue;
                }
                $sheetChildrenMap[$currId] = $kids;
                foreach ($kids as $child) {
                    if (!isset($includedIds[$child->id])) {
                        $includedIds[$child->id] = true;
                        $stack[] = $child->id;
                    }
                }
            }
        };

        // Jika seluruh zuriat masih ringkas secara jumlah tokoh dan lebar kolom, tampilkan utuh 1 lembar
        if ($totalSub <= self::SMALL_TREE_THRESHOLD && $totalCols <= self::MAX_SHEET_COLUMNS) {
            $includeWholeSubtree($startPerson->id);
        } else {
            // BFS terkontrol dengan reservasi kuota node & kolom agar lembar padat terpecah seimbang
            $queue = [['id' => $startPerson->id, 'depth' => 0]];
            while (!empty($queue)) {
                $curr = array_shift($queue);
                $cid = $curr['id'];
                $depth = $curr['depth'];
                $kids = $childrenMap[$cid] ?? [];

                if (empty($kids)) {
                    continue;
                }

                $sheetChildrenMap[$cid] = $kids;
                foreach ($kids as $k) {
                    if (!isset($includedIds[$k->id])) {
                        $includedIds[$k->id] = true;
                        if ($depth === 0) {
                            $reservedNodes++;
                        }
                    }
                }

                if ($depth === 0) {
                    // Hitung kolom awal tingkat 1 (horizontal jika ada anak yang beranak, atau 1 kolom jika daun semua)
                    $anyChildHasKids = false;
                    foreach ($kids as $k) {
                        if (!empty($childrenMap[$k->id])) {
                            $anyChildHasKids = true;
                            break;
                        }
                    }
                    $reservedCols = $anyChildHasKids ? count($kids) : 1;
                }

                foreach ($kids as $k) {
                    $kKids = $childrenMap[$k->id] ?? [];
                    if (empty($kKids)) {
                        continue;
                    }

                    $kSub = $subtreeCounts[$k->id] ?? 1;
                    $extraNodes = max(0, $kSub - 1);
                    $kCols = $columnCounts[$k->id] ?? 1;
                    $extraCols = max(0, $kCols - 1);

                    // 1. Jika seluruh subtree anak muat ke sisa kuota node dan tidak melebar berlebih, masukkan utuh
                    $wholeSubtreeFits = $extraNodes <= self::INLINE_SUBTREE_LIMIT
                        && ($reservedNodes + $extraNodes) <= self::MAX_NODES_PER_SHEET
                        && ($extraCols === 0 || ($reservedCols + $extraCols) <= self::MAX_SHEET_COLUMNS)
                        && $depth < 5;

                    if ($wholeSubtreeFits) {
                        $reservedNodes += $extraNodes;
                        $reservedCols += $extraCols;
                        $includeWholeSubtree($k->id);
                        continue;
                    }

                    // 2. Pada tingkat teratas atau rantai anak tunggal, perluas 1 tingkat agar lembar tidak kosong/2 kotak saja
                    $directKidsCount = count($kKids);
                    $anyGrandChildHasKids = false;
                    foreach ($kKids as $gk) {
                        if (!empty($childrenMap[$gk->id])) {
                            $anyGrandChildHasKids = true;
                            break;
                        }
                    }
                    $directExtraCols = $anyGrandChildHasKids ? max(0, $directKidsCount - 1) : 0;

                    $canExpandDirectLevel = (count($kids) === 1 && ($reservedNodes + $directKidsCount) <= self::MAX_NODES_PER_SHEET)
                        || ($depth === 0 && ($reservedNodes + $directKidsCount) <= 18 && ($directExtraCols === 0 || ($reservedCols + $directExtraCols) <= self::MAX_SHEET_COLUMNS));

                    if ($canExpandDirectLevel) {
                        $reservedNodes += $directKidsCount;
                        $reservedCols += $directExtraCols;
                        $queue[] = ['id' => $k->id, 'depth' => $depth + 1];
                        continue;
                    }

                    // 3. Sisanya dipecah rapi ke halaman lanjutan tersendiri
                    $continuationChildIds[] = $k->id;
                }
            }
        }

        foreach (array_keys($includedIds) as $pid) {
            // Prioritaskan halaman paling awal tempat tokoh menjadi fokus atau pertama kali muncul dengan keturunannya
            if (!isset($personSheetMap[$pid]) || $pid === $startPerson->id) {
                $personSheetMap[$pid] = $sheetNumber;
            }
        }

        $branchTypeMap = $this->buildBranchTypes($sheetChildrenMap);

        // Pesan slot halaman di array dulu agar nomor urut halaman tetap sesuai urutan DFS
        $sheetSlotIndex = count($sheets);
        $sheets[$sheetSlotIndex] = [
            'number' => $sheetNumber,
            'root' => $startPerson,
            'top_root' => $topRoot,
            'from_sheet' => $fromSheet,
            'node_count' => count($includedIds),
            'children_map' => $sheetChildrenMap,
            'branch_type_map' => $branchTypeMap,
            'continuation_map' => [],
        ];

        $continuationMap = [];
        foreach ($continuationChildIds as $contId) {
            $contPerson = $peopleById->get($contId);
            if ($contPerson) {
                $targetSheet = $this->collectSheetsForRoot(
                    $topRoot,
                    $contPerson,
                    $allPeople,
                    $peopleById,
                    $childrenMap,
                    $subtreeCounts,
                    $columnCounts,
                    $sheets,
                    $personSheetMap,
                    $sheetNumber
                );
                $continuationMap[$contId] = $targetSheet;
            }
        }

        $sheets[$sheetSlotIndex]['continuation_map'] = $continuationMap;

        return $sheetNumber;
    }

    /**
     * Menghitung jumlah anggota dalam subtree (aman dari siklus).
     *
     * @param array<int, array<int, Person>> $childrenMap
     * @param array<int, int> $cache
     * @param array<int, bool> $seen
     */
    private function countSubtree(int $personId, array &$childrenMap, array &$cache, array $seen = []): int
    {
        if (isset($cache[$personId])) {
            return $cache[$personId];
        }
        if (isset($seen[$personId])) {
            return 0;
        }
        $seen[$personId] = true;

        $count = 1;
        foreach ($childrenMap[$personId] ?? [] as $child) {
            $count += $this->countSubtree($child->id, $childrenMap, $cache, $seen);
        }

        return $cache[$personId] = $count;
    }

    /**
     * Memperkirakan jumlah kolom horizontal efektif pada subtree (aman dari siklus).
     * Cabang daun vertikal dihitung 1 kolom, sedangkan cabang horizontal menjumlahkan kolom anaknya.
     *
     * @param array<int, array<int, Person>> $childrenMap
     * @param array<int, int> $cache
     * @param array<int, bool> $seen
     */
    private function countLeafColumns(int $personId, array &$childrenMap, array &$cache, array $seen = []): int
    {
        if (isset($cache[$personId])) {
            return $cache[$personId];
        }
        if (isset($seen[$personId])) {
            return 1;
        }
        $seen[$personId] = true;

        $kids = $childrenMap[$personId] ?? [];
        if (empty($kids)) {
            return $cache[$personId] = 1;
        }
        if (count($kids) === 1) {
            return $cache[$personId] = $this->countLeafColumns($kids[0]->id, $childrenMap, $cache, $seen);
        }

        $anyChildHasKids = false;
        foreach ($kids as $k) {
            if (!empty($childrenMap[$k->id])) {
                $anyChildHasKids = true;
                break;
            }
        }

        if (!$anyChildHasKids) {
            return $cache[$personId] = 1;
        }

        $cols = 0;
        foreach ($kids as $k) {
            $cols += $this->countLeafColumns($k->id, $childrenMap, $cache, $seen);
        }

        return $cache[$personId] = max(1, $cols);
    }

    /**
     * Menentukan tipe percabangan per node (none, single, vertical_stack, horizontal).
     *
     * @param array<int, array<int, Person>> $childrenMap
     * @return array<int, string>
     */
    private function buildBranchTypes(array $childrenMap): array
    {
        $branchTypeMap = [];

        foreach ($childrenMap as $parentId => $kids) {
            $count = count($kids);
            if ($count === 0) {
                $branchTypeMap[$parentId] = 'none';
            } elseif ($count === 1) {
                $branchTypeMap[$parentId] = 'single';
            } else {
                $anyChildHasKids = false;
                foreach ($kids as $k) {
                    if (!empty($childrenMap[$k->id])) {
                        $anyChildHasKids = true;
                        break;
                    }
                }
                $branchTypeMap[$parentId] = $anyChildHasKids ? 'horizontal' : 'vertical_stack';
            }
        }

        return $branchTypeMap;
    }
}
