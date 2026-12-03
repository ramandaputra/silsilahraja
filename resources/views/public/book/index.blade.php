<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Buku Silsilah | {{ \App\Models\Setting::get('site_title', 'Silsilah Keluarga Raja') }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                "primary": "#001e40",
                "primary-container": "#003366",
                "primary-fixed": "#d5e3ff",
                "on-primary-fixed": "#001b3c",
                "on-primary-container": "#799dd6",
                "secondary": "#0059bb",
                "secondary-container": "#0070ea",
                "secondary-fixed": "#d8e2ff",
                "on-secondary-fixed": "#001a41",
                "background": "#fbf9f8",
                "surface": "#fbf9f8",
                "surface-container": "#efeded",
                "surface-container-low": "#f5f3f3",
                "surface-container-high": "#eae8e7",
                "surface-container-highest": "#e4e2e2",
                "surface-container-lowest": "#ffffff",
                "on-background": "#1b1c1c",
                "on-surface": "#1b1c1c",
                "on-surface-variant": "#43474f",
                "outline": "#737780",
                "outline-variant": "#c3c6d1",
                "error": "#ba1a1a"
            },
            "spacing": {
                "gutter": "20px",
                "margin-desktop": "40px",
                "margin-mobile": "16px"
            }
          }
        }
      }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        .hero-gradient { background: linear-gradient(135deg, #001e40 0%, #0059bb 100%); }
        .book-entry { break-inside: avoid; page-break-inside: avoid; }
        .book-gen-header { break-after: avoid; page-break-after: avoid; }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm 14mm;
            }
            header,
            footer,
            .no-print,
            .no-print * {
                display: none !important;
            }
            html, body {
                background: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                font-size: 11px !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
            }
            .book-chapter {
                border: none !important;
                box-shadow: none !important;
                padding: 0 !important;
                margin-bottom: 18px !important;
            }
            .book-chapter + .book-chapter {
                break-before: page;
                page-break-before: always;
            }
            .book-entry {
                border-color: #d1d5db !important;
                padding: 6px 8px !important;
            }
        }
    </style>
</head>
<body class="bg-background text-on-background font-sans antialiased overflow-x-hidden">

@include('public.partials.navbar')

<main class="pt-16 sm:pt-20">
    <!-- Tombol Kembali Mobile -->
    <div class="block md:hidden px-4 py-3 bg-surface-container-lowest border-b border-outline-variant/40 no-print">
        <a href="{{ route('home') }}" class="group inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-primary hover:bg-secondary shadow-xs active:scale-95 transition-all min-h-[44px]">
            <span class="w-5 h-5 rounded-md bg-white/15 flex items-center justify-center text-white group-hover:-translate-x-0.5 transition-transform">
                <i class="bi bi-chevron-left text-[12px] leading-none"></i>
            </span>
            <span>Kembali ke Beranda</span>
        </a>
    </div>

    <!-- Header Sampul Buku -->
    <section class="hero-gradient py-8 sm:py-12 px-4 sm:px-margin-mobile md:px-margin-desktop text-white no-print">
        <div class="max-w-7xl mx-auto flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-3xl space-y-3">
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-extrabold tracking-tight leading-tight">
                    Buku Induk Silsilah Keluarga Raja
                </h1>
                <p class="text-xs sm:text-sm md:text-base text-primary-fixed leading-relaxed">
                    Susunan lengkap seluruh catatan keturunan yang dikelompokkan berdasarkan bab leluhur utama dan urutan generasi, tersinkronisasi langsung dengan pangkalan data arsip.
                </p>
                <div class="flex flex-wrap items-center gap-2 sm:gap-3 pt-1 text-xs font-semibold">
                    <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/20">
                        {{ $totalChapters }} Bab Leluhur Utama
                    </span>
                    <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/20">
                        {{ $totalPeople }} Tokoh Tercatat
                    </span>
                    <span class="px-3 py-1.5 rounded-lg bg-white/10 border border-white/20">
                        Hingga {{ $maxGenerationOverall }} Generasi
                    </span>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <button type="button" onclick="window.print()" class="inline-flex items-center justify-center gap-2 px-5 py-3 min-h-[44px] rounded-lg bg-white text-primary font-bold text-xs sm:text-sm hover:bg-primary-fixed active:scale-95 transition-all shadow-md cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">print</span>
                    <span>Cetak Buku (A4)</span>
                </button>
            </div>
        </div>
    </section>

    <!-- Header Khusus Versi Cetak -->
    <section class="hidden print:block border-b-2 border-black pb-4 mb-6 text-center">
        <h1 class="text-2xl font-serif font-extrabold uppercase tracking-wide text-black">
            BUKU INDUK SILSILAH KESULTANAN RIAU-LINGGA
        </h1>
        <p class="text-xs text-gray-700 mt-1">
            {{ $totalChapters }} Bab Leluhur Utama &bull; {{ $totalPeople }} Tokoh Tercatat &bull; Dicetak pada {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB
        </p>
    </section>

    <!-- Konten Utama & Daftar Isi -->
    <section class="max-w-7xl mx-auto px-4 sm:px-margin-mobile md:px-margin-desktop py-6 sm:py-10">

        <!-- Bilah Pencarian & Filter Bab -->
        <div class="bg-white border border-outline-variant rounded-xl p-4 sm:p-5 shadow-xs mb-6 sm:mb-8 no-print">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="md:col-span-6">
                    <label for="book-search" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">
                        Cari di Dalam Buku Silsilah
                    </label>
                    <div class="relative">
                        <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-outline text-[20px]">search</span>
                        <input id="book-search" type="text" placeholder="Ketik nama tokoh, gelar, atau nasab (bin/binti)..." class="w-full pl-10 pr-11 py-2.5 min-h-[44px] bg-surface-container-low border border-outline-variant rounded-lg text-sm text-on-surface focus:ring-2 focus:ring-secondary focus:border-secondary focus-visible:outline-none">
                        <button type="button" id="book-search-clear" class="hidden absolute right-1.5 top-1/2 -translate-y-1/2 w-9 h-9 rounded-lg text-outline hover:text-primary hover:bg-surface-container-high flex items-center justify-center cursor-pointer" aria-label="Bersihkan pencarian">
                            <span class="material-symbols-outlined text-[18px]">close</span>
                        </button>
                    </div>
                </div>

                <div class="md:col-span-4">
                    <label for="book-chapter-filter" class="block text-xs font-bold uppercase tracking-wider text-on-surface-variant mb-1.5">
                        Pilih Bab Leluhur
                    </label>
                    <select id="book-chapter-filter" class="w-full px-3.5 py-2.5 min-h-[44px] bg-surface-container-low border border-outline-variant rounded-lg text-sm text-on-surface focus:ring-2 focus:ring-secondary focus:border-secondary focus-visible:outline-none cursor-pointer">
                        <option value="all">Semua Bab ({{ $totalChapters }} Bab)</option>
                        @foreach($chapters as $chapter)
                            <option value="{{ $chapter['slug'] }}">Bab {{ $chapter['roman'] }}: {{ $chapter['root']->nama_lengkap }} ({{ $chapter['total_members'] }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-2 flex items-center justify-between md:justify-end gap-2">
                    <div class="text-xs font-semibold text-on-surface-variant" id="book-match-count">
                        {{ $totalPeople }} tokoh
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 sm:gap-8 items-start">

            <!-- Sidebar Daftar Isi Sticky (Desktop) / Ringkas (Mobile) -->
            <aside class="lg:col-span-3 lg:sticky lg:top-24 no-print">
                <div class="bg-white border border-outline-variant rounded-xl p-4 sm:p-5 shadow-xs space-y-3">
                    <div class="flex items-center gap-2 pb-2.5 border-b border-outline-variant/60">
                        <span class="material-symbols-outlined text-primary text-[20px]">menu_book</span>
                        <h2 class="text-sm font-extrabold text-primary uppercase tracking-wider">Daftar Isi</h2>
                    </div>

                    @if(!empty($chapters))
                        <nav aria-label="Daftar Isi Buku Silsilah" class="space-y-3 max-h-[65vh] overflow-y-auto pr-1">
                            @foreach($chapters as $chapter)
                                <div class="space-y-1.5">
                                    <a href="#{{ $chapter['slug'] }}" class="flex items-center justify-between gap-2 px-2.5 py-2 rounded-lg text-xs font-bold text-primary bg-surface-container-low hover:bg-primary-fixed hover:text-on-primary-fixed transition-colors min-h-[40px]">
                                        <span class="truncate">Bab {{ $chapter['roman'] }}. {{ $chapter['root']->nama_lengkap }}</span>
                                        <span class="text-[11px] font-semibold text-secondary shrink-0">{{ $chapter['total_members'] }}</span>
                                    </a>
                                    <div class="pl-3 flex flex-wrap gap-1.5">
                                        @foreach($chapter['generations'] as $genNumber => $genEntries)
                                            <a href="#{{ $chapter['slug'] }}-gen-{{ $genNumber }}" class="px-2 py-1 rounded border border-outline-variant/60 text-[11px] font-medium text-on-surface-variant hover:border-secondary hover:text-secondary transition-colors">
                                                Gen {{ $genNumber }} ({{ count($genEntries) }})
                                            </a>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </nav>
                    @else
                        <p class="text-xs text-on-surface-variant">Belum ada bab silsilah tercatat.</p>
                    @endif
                </div>
            </aside>

            <!-- Isi Buku per Bab & Generasi -->
            <div class="lg:col-span-9 space-y-8 print:col-span-12" id="book-content">

                <!-- State Kosong Pencarian -->
                <div id="book-empty-state" class="hidden bg-white border border-outline-variant rounded-xl p-8 sm:p-12 text-center space-y-3 no-print">
                    <span class="material-symbols-outlined text-4xl text-outline block">search_off</span>
                    <h3 class="text-base sm:text-lg font-bold text-primary">Tidak Ditemukan di Buku Silsilah</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant max-w-md mx-auto">
                        Tidak ada tokoh yang cocok dengan kata kunci pencarian atau filter bab yang dipilih.
                    </p>
                    <button type="button" id="book-reset-btn" class="inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[44px] rounded-lg bg-primary text-white text-xs font-bold hover:bg-secondary transition-colors cursor-pointer">
                        <span>Reset Pencarian</span>
                    </button>
                </div>

                @forelse($chapters as $chapter)
                    <article id="{{ $chapter['slug'] }}" data-chapter="{{ $chapter['slug'] }}" class="book-chapter bg-white border border-outline-variant rounded-xl p-4 sm:p-6 md:p-8 shadow-xs space-y-6">
                        <!-- Kepala Bab -->
                        <header class="border-b-2 border-primary/20 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <div class="text-xs font-bold uppercase tracking-widest text-secondary mb-1">
                                    Bab {{ $chapter['roman'] }} &bull; {{ $chapter['total_members'] }} Anggota &bull; {{ $chapter['max_generation'] }} Generasi
                                </div>
                                <h2 class="text-xl sm:text-2xl font-serif font-extrabold text-primary uppercase tracking-wide">
                                    Zuriat {{ $chapter['root']->nama_lengkap }}
                                </h2>
                                @if(!empty($chapter['root']->gelar_pembeda))
                                    <p class="text-xs sm:text-sm text-on-surface-variant font-medium mt-0.5">
                                        {{ $chapter['root']->gelar_pembeda }}
                                    </p>
                                @endif
                            </div>

                            <a href="{{ route('person.trah', $chapter['root']->id) }}" class="no-print inline-flex items-center justify-center gap-1.5 px-4 py-2.5 min-h-[44px] rounded-lg bg-primary text-white text-xs font-bold hover:bg-secondary active:scale-95 transition-all shrink-0 self-start sm:self-center">
                                <span class="material-symbols-outlined text-[16px]">account_tree</span>
                                <span>Buka Bagan Trah</span>
                                <i class="bi bi-chevron-right text-[12px] leading-none"></i>
                            </a>
                        </header>

                        <!-- Daftar Generasi dalam Bab -->
                        <div class="space-y-6">
                            @foreach($chapter['generations'] as $genNumber => $entries)
                                <section id="{{ $chapter['slug'] }}-gen-{{ $genNumber }}" class="book-generation space-y-3" data-generation="{{ $genNumber }}">
                                    <div class="book-gen-header flex items-center justify-between gap-2 bg-surface-container-low px-3.5 py-2 rounded-lg border border-outline-variant/50">
                                        <h3 class="text-xs sm:text-sm font-extrabold uppercase tracking-wider text-primary">
                                            Generasi {{ $genNumber }}{{ $genNumber === 1 ? ' (Leluhur Utama)' : '' }}
                                        </h3>
                                        <span class="text-xs font-semibold text-on-surface-variant">
                                            {{ count($entries) }} Tokoh
                                        </span>
                                    </div>

                                    <div class="divide-y divide-outline-variant/40 border border-outline-variant/50 rounded-lg overflow-hidden">
                                        @foreach($entries as $entry)
                                            @php
                                                $p = $entry['person'];
                                                $searchBlob = mb_strtolower(trim(
                                                    $p->nama_lengkap . ' ' .
                                                    ($p->gelar_pembeda ?? '') . ' ' .
                                                    ($entry['nasab'] ?? '') . ' ' .
                                                    implode(' ', $entry['spouses']) . ' ' .
                                                    ($p->tempat_lahir ?? '')
                                                ));
                                            @endphp
                                            <div class="book-entry p-3.5 sm:p-4 bg-white hover:bg-surface-container-low/50 transition-colors flex flex-col sm:flex-row sm:items-start justify-between gap-3" data-search="{{ $searchBlob }}">
                                                <div class="min-w-0 space-y-1.5 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-surface-container text-primary border border-outline-variant/60 tabular-nums">
                                                            #{{ $entry['code'] }}
                                                        </span>
                                                        <span class="inline-flex items-center text-sm text-primary" title="{{ $p->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}">
                                                            @if($p->jenis_kelamin === 'L')
                                                                <i class="bi bi-gender-male text-secondary"></i>
                                                            @else
                                                                <i class="bi bi-gender-female text-rose-700"></i>
                                                            @endif
                                                        </span>
                                                        <span class="text-sm sm:text-base font-bold text-primary">
                                                            {{ strtoupper($p->nama_lengkap) }}
                                                        </span>
                                                        @if(!empty($p->gelar_pembeda))
                                                            <span class="text-xs font-semibold text-on-surface-variant bg-surface-container-low px-2 py-0.5 rounded border border-outline-variant/50">
                                                                {{ $p->gelar_pembeda }}
                                                            </span>
                                                        @endif
                                                    </div>

                                                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-on-surface-variant">
                                                        @if($entry['nasab'])
                                                            <span class="font-semibold text-amber-800">
                                                                {{ $entry['nasab'] }}
                                                            </span>
                                                        @endif

                                                        @if(!empty($entry['spouses']))
                                                            <span class="inline-flex items-center gap-1">
                                                                <i class="bi bi-link-45deg text-sm text-outline"></i>
                                                                <span>Pasangan: {{ implode(', ', $entry['spouses']) }}</span>
                                                            </span>
                                                        @endif

                                                        @if($entry['children_count'] > 0)
                                                            <span class="font-medium text-primary">
                                                                {{ $entry['children_count'] }} anak tercatat
                                                            </span>
                                                        @endif

                                                        @if(!empty($p->tempat_lahir))
                                                            <span>Asal: {{ $p->tempat_lahir }}</span>
                                                        @endif
                                                    </div>

                                                    @if(!empty($p->biografi))
                                                        <p class="text-xs text-on-surface-variant leading-relaxed pt-0.5">
                                                            {{ Str::limit($p->biografi, 220) }}
                                                        </p>
                                                    @endif
                                                </div>

                                                <div class="flex items-center gap-2 shrink-0 no-print pt-1 sm:pt-0">
                                                    <a href="{{ route('person.detail', $p->id) }}" class="inline-flex items-center justify-center px-3 py-2 min-h-[40px] rounded-lg border border-outline-variant bg-white text-primary text-xs font-bold hover:bg-surface-container transition-colors">
                                                        Profil
                                                    </a>
                                                    <a href="{{ route('person.trah', $p->id) }}" class="inline-flex items-center justify-center gap-1 px-3 py-2 min-h-[40px] rounded-lg border border-primary bg-primary text-white text-xs font-bold hover:bg-secondary hover:border-secondary transition-colors">
                                                        <span>Pohon</span>
                                                        <i class="bi bi-chevron-right text-[11px] leading-none"></i>
                                                    </a>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    </article>
                @empty
                    <div class="bg-white border border-outline-variant rounded-xl p-10 text-center text-on-surface-variant">
                        <span class="material-symbols-outlined text-4xl text-outline block mb-2">menu_book</span>
                        <p class="font-bold text-primary">Belum Ada Data Buku Silsilah</p>
                        <p class="text-xs mt-1">Data silsilah akan otomatis disusun ke dalam bab dan generasi setelah tokoh ditambahkan melalui panel admin.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</main>

<footer class="w-full py-8 sm:py-12 px-4 sm:px-margin-mobile md:px-margin-desktop bg-primary text-white border-t-4 border-secondary no-print">
    <div class="max-w-7xl mx-auto flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
        <div>
            <div class="text-lg sm:text-xl md:text-2xl font-bold mb-1 tracking-tight">Silsilah Keluarga Raja</div>
            <p class="opacity-70 text-xs sm:text-sm max-w-md leading-relaxed">
                Pusat Data Genealogi Digital untuk pelestarian sejarah keturunan nusantara dan warisan agung leluhur.
            </p>
        </div>
        <div class="text-xs opacity-60 font-medium">
            &copy; 2026 Silsilah Keluarga Digital. Hak Cipta Dilindungi.
        </div>
    </div>
</footer>

<script>
    (function () {
        const searchInput = document.getElementById('book-search');
        const clearBtn = document.getElementById('book-search-clear');
        const chapterFilter = document.getElementById('book-chapter-filter');
        const matchCountEl = document.getElementById('book-match-count');
        const emptyStateEl = document.getElementById('book-empty-state');
        const resetBtn = document.getElementById('book-reset-btn');
        const chapters = Array.from(document.querySelectorAll('.book-chapter'));

        function applyBookFilter() {
            const query = (searchInput?.value || '').trim().toLowerCase();
            const selectedChapter = chapterFilter?.value || 'all';

            if (clearBtn) {
                clearBtn.classList.toggle('hidden', query === '');
            }

            let visibleEntries = 0;

            chapters.forEach((chapterEl) => {
                const chapterSlug = chapterEl.getAttribute('data-chapter');
                const chapterAllowed = selectedChapter === 'all' || selectedChapter === chapterSlug;

                if (!chapterAllowed) {
                    chapterEl.classList.add('hidden');
                    return;
                }

                let chapterVisibleCount = 0;
                const generations = Array.from(chapterEl.querySelectorAll('.book-generation'));

                generations.forEach((genEl) => {
                    let genVisibleCount = 0;
                    const entries = Array.from(genEl.querySelectorAll('.book-entry'));

                    entries.forEach((entryEl) => {
                        const haystack = entryEl.getAttribute('data-search') || '';
                        const matches = query === '' || haystack.includes(query);
                        entryEl.classList.toggle('hidden', !matches);
                        if (matches) {
                            genVisibleCount++;
                            chapterVisibleCount++;
                            visibleEntries++;
                        }
                    });

                    genEl.classList.toggle('hidden', genVisibleCount === 0);
                });

                chapterEl.classList.toggle('hidden', chapterVisibleCount === 0);
            });

            if (matchCountEl) {
                matchCountEl.textContent = visibleEntries + ' tokoh';
            }
            if (emptyStateEl) {
                emptyStateEl.classList.toggle('hidden', visibleEntries > 0 || chapters.length === 0);
            }
        }

        function resetBookFilter() {
            if (searchInput) searchInput.value = '';
            if (chapterFilter) chapterFilter.value = 'all';
            applyBookFilter();
            searchInput?.focus();
        }

        searchInput?.addEventListener('input', applyBookFilter);
        searchInput?.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && searchInput.value !== '') {
                searchInput.value = '';
                applyBookFilter();
            }
        });
        clearBtn?.addEventListener('click', () => {
            if (searchInput) searchInput.value = '';
            applyBookFilter();
            searchInput?.focus();
        });
        chapterFilter?.addEventListener('change', applyBookFilter);
        resetBtn?.addEventListener('click', resetBookFilter);
    })();
</script>

</body>
</html>
