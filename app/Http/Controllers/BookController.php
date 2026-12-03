<?php

namespace App\Http\Controllers;

use App\Models\Person;
use Illuminate\Support\Collection;

class BookController extends Controller
{
    /**
     * Menampilkan halaman Buku Silsilah otomatis dari database,
     * dikelompokkan per Bab Leluhur Utama dan Generasi.
     */
    public function index()
    {
        $allPeople = Person::with(['father', 'mother'])
            ->orderBy('tanggal_lahir', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $peopleById = $allPeople->keyBy('id');
        $childrenMap = [];
        $femaleNames = [];
        $nameCounts = [];

        foreach ($allPeople as $person) {
            if ($person->jenis_kelamin === 'P') {
                $femaleNames[mb_strtolower(trim($person->nama_lengkap))] = true;
            }
            $cleanName = mb_strtolower(trim($person->nama_lengkap));
            $nameCounts[$cleanName] = ($nameCounts[$cleanName] ?? 0) + 1;

            // Kelompokkan anak mengikuti garis ayah terlebih dahulu (patrilineal), fallback ke ibu jika ayah tidak ada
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

        // Tentukan seluruh Leluhur Utama (tidak memiliki orang tua yang tercatat di map)
        $roots = $allPeople->filter(function (Person $p) use ($peopleById) {
            $hasFather = !empty($p->father_id) && $peopleById->has($p->father_id);
            $hasMother = !empty($p->mother_id) && $peopleById->has($p->mother_id);

            return !$hasFather && !$hasMother;
        })->values();

        $chapters = [];
        $globalVisited = [];
        $maxGenerationOverall = 0;

        foreach ($roots as $root) {
            $chapterData = $this->buildChapter($root, $childrenMap, $femaleNames, $nameCounts, $globalVisited);
            $maxGenerationOverall = max($maxGenerationOverall, $chapterData['max_generation']);
            $chapters[] = $chapterData;
        }

        // Urutkan bab berdasarkan jumlah anggota terbanyak agar garis utama tampil lebih dulu
        usort($chapters, fn (array $a, array $b) => $b['total_members'] <=> $a['total_members']);

        $romanNumerals = ['I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];
        foreach ($chapters as $idx => &$chapter) {
            $chapter['number'] = $idx + 1;
            $chapter['roman'] = $romanNumerals[$idx] ?? (string) ($idx + 1);
            $chapter['slug'] = 'bab-' . ($idx + 1);
        }
        unset($chapter);

        $totalPeople = $allPeople->count();
        $totalChapters = count($chapters);

        return view('public.book.index', compact(
            'chapters',
            'totalPeople',
            'totalChapters',
            'maxGenerationOverall'
        ));
    }

    /**
     * Menyusun struktur satu Bab Buku Silsilah dari seorang Leluhur Utama hingga seluruh keturunannya.
     *
     * @param array<int, array<int, Person>> $childrenMap
     * @param array<string, bool> $femaleNames
     * @param array<string, int> $nameCounts
     * @param array<int, bool> $globalVisited
     * @return array<string, mixed>
     */
    private function buildChapter(
        Person $root,
        array $childrenMap,
        array $femaleNames,
        array $nameCounts,
        array &$globalVisited
    ): array {
        $generations = [];
        $maxGeneration = 1;
        $totalMembers = 0;

        $queue = [[
            'person' => $root,
            'generation' => 1,
            'code' => '1',
            'parent_name' => null,
        ]];

        while (!empty($queue)) {
            $item = array_shift($queue);
            /** @var Person $person */
            $person = $item['person'];

            if (isset($globalVisited[$person->id])) {
                continue;
            }
            $globalVisited[$person->id] = true;

            $gen = $item['generation'];
            $maxGeneration = max($maxGeneration, $gen);
            $totalMembers++;

            $directChildren = $childrenMap[$person->id] ?? [];
            $cleanName = mb_strtolower(trim($person->nama_lengkap));

            $generations[$gen][] = [
                'person' => $person,
                'code' => $item['code'],
                'generation' => $gen,
                'nasab' => $this->resolveNasab($person, $femaleNames),
                'has_duplicate' => ($nameCounts[$cleanName] ?? 0) > 1,
                'parent_name' => $item['parent_name'],
                'children_count' => count($directChildren),
                'spouses' => !empty($person->nama_pasangan)
                    ? array_values(array_filter(array_map('trim', explode(',', $person->nama_pasangan))))
                    : [],
            ];

            foreach ($directChildren as $childIdx => $child) {
                if (!isset($globalVisited[$child->id])) {
                    $queue[] = [
                        'person' => $child,
                        'generation' => $gen + 1,
                        'code' => $item['code'] . '.' . ($childIdx + 1),
                        'parent_name' => $person->nama_lengkap,
                    ];
                }
            }
        }

        ksort($generations);

        return [
            'root' => $root,
            'generations' => $generations,
            'max_generation' => $maxGeneration,
            'total_members' => $totalMembers,
        ];
    }

    /**
     * Menentukan teks nasab sesuai syariat Islam (Bin/binti wajib kepada ayah laki-laki).
     *
     * @param array<string, bool> $femaleNames
     */
    private function resolveNasab(Person $person, array $femaleNames): ?string
    {
        $partikel = ($person->jenis_kelamin === 'P') ? 'binti' : 'Bin';

        if ($person->father && $person->father->jenis_kelamin === 'L' && !empty($person->father->nama_lengkap)) {
            return "{$partikel} {$person->father->nama_lengkap}";
        }

        if (!$person->father && $person->mother && !empty($person->mother->nama_pasangan)) {
            $spouses = array_values(array_filter(array_map('trim', explode(',', $person->mother->nama_pasangan))));
            if (count($spouses) === 1) {
                $suami = $spouses[0];
                if (!isset($femaleNames[mb_strtolower($suami)])) {
                    return "{$partikel} {$suami}";
                }
            }
        }

        return null;
    }
}
