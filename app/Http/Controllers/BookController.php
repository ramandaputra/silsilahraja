<?php

namespace App\Http\Controllers;

use App\Models\Person;

class BookController extends Controller
{
    private const SMALL_TREE_THRESHOLD = 42;
    private const MAX_NODES_PER_SHEET = 36;
    private const INLINE_SUBTREE_LIMIT = 18;

    /**
     * Menampilkan halaman Buku Silsilah sebagai tampilan preview PDF
     * yang merekap seluruh bagan trah menjadi lembar-lembar A4 siap cetak.
     */
    public function index()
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

        // Hitung ukuran subtree tiap tokoh untuk keputusan pemecahan halaman PDF
        $subtreeCounts = [];
        foreach ($allPeople as $person) {
            $this->countSubtree($person->id, $childrenMap, $subtreeCounts);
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

        return view('public.book.index', compact(
            'sheets',
            'totalSheets',
            'totalPeople',
            'totalRoots',
            'peopleById',
            'searchIndex'
        ));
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
        array &$sheets,
        array &$personSheetMap,
        ?int $fromSheet = null
    ): int {
        $sheetNumber = count($sheets) + 1;
        $totalSub = $subtreeCounts[$startPerson->id] ?? 1;

        $includedIds = [$startPerson->id => true];
        $sheetChildrenMap = [];
        $continuationChildIds = [];

        // DFS/BFS terkontrol untuk menentukan cabang mana yang muat pada halaman ini
        $queue = [['id' => $startPerson->id, 'depth' => 0]];
        while (!empty($queue)) {
            $curr = array_shift($queue);
            $cid = $curr['id'];
            $depth = $curr['depth'];
            $kids = $childrenMap[$cid] ?? [];

            if (empty($kids)) {
                continue;
            }

            if ($totalSub <= self::SMALL_TREE_THRESHOLD) {
                $sheetChildrenMap[$cid] = $kids;
                foreach ($kids as $k) {
                    if (!isset($includedIds[$k->id])) {
                        $includedIds[$k->id] = true;
                        $queue[] = ['id' => $k->id, 'depth' => $depth + 1];
                    }
                }
                continue;
            }

            $sheetChildrenMap[$cid] = $kids;
            foreach ($kids as $k) {
                if (isset($includedIds[$k->id])) {
                    continue;
                }
                $includedIds[$k->id] = true;

                $kKids = $childrenMap[$k->id] ?? [];
                if (empty($kKids)) {
                    continue;
                }

                $kSub = $subtreeCounts[$k->id] ?? 1;
                $fitsInline = ($kSub <= self::INLINE_SUBTREE_LIMIT
                        && (count($includedIds) + $kSub - 1) <= self::MAX_NODES_PER_SHEET
                        && $depth < 4)
                    || ($depth < 2 && count($kKids) === 1 && count($includedIds) < 28)
                    || ($depth <= 2 && (count($includedIds) + count($kKids)) <= 22);

                if ($fitsInline) {
                    $queue[] = ['id' => $k->id, 'depth' => $depth + 1];
                } else {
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
