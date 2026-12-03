<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Buku Silsilah (Preview PDF) | {{ \App\Models\Setting::get('site_title', 'Silsilah Keluarga Raja') }}</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script id="tailwind-config">
      tailwind.config = {
        darkMode: "class",
        theme: {
          extend: {
            "colors": {
                "primary": "#001e40",
                "secondary": "#0059bb",
                "primary-fixed": "#d5e3ff",
                "background": "#e2e8f0",
                "surface": "#ffffff",
                "on-surface": "#1b1c1c",
                "on-surface-variant": "#43474f",
                "outline": "#737780",
                "outline-variant": "#c3c6d1",
                "surface-container": "#efeded",
                "surface-container-low": "#f5f3f3",
                "surface-container-high": "#eae8e7",
                "surface-container-highest": "#e4e2e2",
                "surface-container-lowest": "#ffffff"
            }
          }
        }
      }
    </script>
    <style>
        html { scroll-behavior: smooth; }
        body { font-family: 'Inter', sans-serif; background-color: #e2e8f0; }

        /* ========================================================
           STYLING BAGAN MANUSKRIP (IDENTIK DENGAN HALAMAN TRAH)
           ======================================================== */
        .trah-container {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            width: 100%;
            flex: 1 1 auto;
            padding: 6px 0 0 0;
            margin: 0 auto;
            background: #ffffff;
            white-space: nowrap;
            overflow: hidden;
            position: relative;
        }
        .trah-sheet-tree {
            display: inline-block;
            margin: 0;
            transform-origin: top center;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .trah-node-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        .trah-person-box {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            padding: 3.5px 9px;
            text-decoration: none;
            color: #111827;
            border-radius: 4px;
            text-align: left;
            transition: background-color 0.15s ease-in-out, border-color 0.15s ease-in-out;
            max-width: none;
            border: 1px solid transparent;
            line-height: 1.35;
            white-space: nowrap !important;
        }
        .trah-person-box:hover {
            background-color: #f8fafc;
            border-color: #cbd5e1;
        }
        .trah-person-box.active .trah-name {
            font-weight: 900 !important;
        }
        .trah-person-box.is-search-match {
            background-color: #fef3c7 !important;
            border-color: #d97706 !important;
        }
        .trah-name {
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: #000000;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-gelar {
            font-size: 12px;
            font-weight: 600;
            color: #111111;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-nasab {
            font-size: 11px;
            font-weight: 600;
            color: #b45309;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-spouse {
            font-size: 12px;
            font-style: italic;
            font-weight: 500;
            color: #111111;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-person-box i {
            font-size: 14px;
        }
        .trah-leaf-stack {
            display: inline-flex;
            flex-direction: column;
            align-items: stretch;
            list-style: none;
            margin: 0 auto;
            padding: 0;
            gap: 3.5px;
            white-space: nowrap;
            width: max-content;
        }
        .trah-leaf-item {
            display: flex;
            width: 100%;
            list-style: none;
            margin: 0;
            padding: 0;
        }
        .trah-leaf-item .trah-person-box {
            width: 100%;
        }

        /* Mode Tata Letak Kompak SVG */
        .trah-sheet-tree.trah-compact-active {
            position: relative !important;
            display: block !important;
            text-align: left !important;
        }
        .trah-sheet-tree.trah-compact-active .trah-node-wrapper,
        .trah-sheet-tree.trah-compact-active .trah-branch-horizontal-container,
        .trah-sheet-tree.trah-compact-active .trah-branch-horizontal,
        .trah-sheet-tree.trah-compact-active .trah-node-horizontal {
            position: static !important;
            display: block !important;
            padding: 0 !important;
            margin: 0 !important;
            width: auto !important;
            height: auto !important;
        }
        .trah-sheet-tree.trah-compact-active .trah-single-connector,
        .trah-sheet-tree.trah-compact-active .trah-node-horizontal::before,
        .trah-sheet-tree.trah-compact-active .trah-node-horizontal::after {
            display: none !important;
        }
        .trah-sheet-tree.trah-compact-active .trah-node-wrapper > .trah-person-box,
        .trah-sheet-tree.trah-compact-active .trah-leaf-stack {
            position: absolute !important;
            margin: 0 !important;
            z-index: 2;
        }
        .trah-lines-svg {
            position: absolute;
            top: 0;
            left: 0;
            pointer-events: none;
            overflow: visible;
            z-index: 1;
        }
        .trah-svg-line {
            stroke: #000000;
            stroke-width: 1.5;
            fill: none;
        }

        /* ========================================================
           LEMBAR PREVIEW KERTAS A4 LANDSCAPE (1122px x 793px)
           ======================================================== */
        .pdf-pages-stack {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 24px;
            padding: 20px 12px 48px 12px;
        }
        .pdf-sheet-viewport {
            position: relative;
            width: 1122px;
            height: 793px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(15, 23, 42, 0.16);
            border-radius: 4px;
            background: #ffffff;
            flex-shrink: 0;
        }
        .pdf-sheet-viewport.is-ebook-hidden {
            display: none;
        }
        .pdf-sheet {
            width: 1122px;
            height: 793px;
            background: #ffffff;
            padding: 18px 26px 16px 26px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            transform-origin: top left;
            overflow: hidden;
        }

        /* CETAK MULTI-HALAMAN A4 LANDSCAPE */
        @media print {
            @page {
                size: A4 landscape;
                margin: 4mm 5mm;
            }
            header,
            footer,
            nav,
            .no-print,
            .no-print * {
                display: none !important;
            }
            html, body {
                background: #ffffff !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
            .pdf-pages-stack {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .pdf-sheet-viewport {
                display: block !important;
                width: 100% !important;
                height: 100vh !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                margin: 0 !important;
                overflow: hidden !important;
                break-inside: avoid !important;
                page-break-inside: avoid !important;
                break-after: page !important;
                page-break-after: always !important;
            }
            .pdf-sheet-viewport.is-ebook-hidden {
                display: block !important;
            }
            .pdf-sheet-viewport:last-child {
                break-after: auto !important;
                page-break-after: auto !important;
            }
            .pdf-sheet {
                width: 100% !important;
                height: 100% !important;
                padding: 0 !important;
                transform: none !important;
            }
            .trah-svg-line {
                stroke: #000000 !important;
            }
            .trah-continuation {
                text-decoration: none !important;
                color: #333333 !important;
            }
            .trah-person-box.is-search-match {
                background-color: transparent !important;
                border-color: transparent !important;
            }
        }
    </style>
</head>
<body class="text-on-surface antialiased pt-16 sm:pt-20 overflow-x-hidden">

@include('public.partials.navbar')

<!-- Bilah Kontrol PDF Preview (Sticky) -->
<div class="sticky top-16 sm:top-20 z-40 bg-white/95 backdrop-blur-md border-b border-outline-variant shadow-xs no-print">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 py-2.5 flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <a href="{{ route('home') }}" class="inline-flex items-center justify-center w-9 h-9 rounded-lg bg-primary text-white hover:bg-secondary transition-colors shrink-0" title="Kembali ke Beranda" aria-label="Kembali ke Beranda">
                    <i class="bi bi-chevron-left text-sm leading-none"></i>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm sm:text-base font-extrabold text-primary truncate">
                        Buku Silsilah (Preview PDF)
                    </h1>
                    <p class="text-[11px] text-on-surface-variant truncate">
                        {{ $totalSheets }} Halaman A4 &bull; {{ $totalRoots }} Leluhur Utama &bull; {{ $totalPeople }} Tokoh
                    </p>
                </div>
            </div>

            <button type="button" onclick="window.print()" class="lg:hidden inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[40px] rounded-lg bg-primary text-white text-xs font-bold hover:bg-secondary active:scale-95 transition-all shrink-0 cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Cetak / PDF</span>
            </button>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Navigasi Halaman E-Book (< Hal X / N >) -->
            <div class="flex items-center bg-surface-container-low border border-outline-variant rounded-lg p-0.5 shrink-0">
                <button type="button" id="ebook-prev-top" onclick="prevBookSheet()" class="w-8 h-8 flex items-center justify-center text-primary hover:bg-white rounded transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                    <i class="bi bi-chevron-left text-xs leading-none"></i>
                </button>
                <span id="ebook-page-top" class="px-2 text-xs font-mono font-bold text-primary whitespace-nowrap select-none">1 / {{ $totalSheets }}</span>
                <button type="button" id="ebook-next-top" onclick="nextBookSheet()" class="w-8 h-8 flex items-center justify-center text-primary hover:bg-white rounded transition-colors disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                    <i class="bi bi-chevron-right text-xs leading-none"></i>
                </button>
            </div>

            <!-- Lompat Halaman -->
            <div class="flex-1 sm:flex-initial min-w-[170px]">
                <label for="book-sheet-select" class="sr-only">Pilih Halaman</label>
                <select id="book-sheet-select" onchange="jumpToBookSheet(Number(this.value))" class="w-full px-3 py-2 min-h-[38px] bg-surface-container-low border border-outline-variant rounded-lg text-xs font-semibold text-primary focus:ring-2 focus:ring-secondary focus:border-secondary cursor-pointer">
                    @foreach($sheets as $sheet)
                        <option value="{{ $sheet['number'] }}">
                            Hal. {{ $sheet['number'] }}: Zuriat {{ $sheet['root']->nama_lengkap }} ({{ $sheet['node_count'] }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Pencarian Tokoh untuk Lompat Halaman -->
            <div class="relative flex-1 sm:flex-initial min-w-[190px]">
                <label for="book-search-input" class="sr-only">Cari Tokoh di Buku Silsilah</label>
                <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-outline text-[17px]">search</span>
                <input id="book-search-input" type="text" placeholder="Cari tokoh & lompat halaman..." autocomplete="off" class="w-full pl-8 pr-8 py-2 min-h-[38px] bg-surface-container-low border border-outline-variant rounded-lg text-xs text-on-surface focus:ring-2 focus:ring-secondary focus:border-secondary">
                <button type="button" id="book-search-clear" class="hidden absolute right-1.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded text-outline hover:text-primary flex items-center justify-center cursor-pointer" aria-label="Bersihkan pencarian">
                    <span class="material-symbols-outlined text-[15px]">close</span>
                </button>
                <div id="book-search-dropdown" class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-outline-variant rounded-lg shadow-xl max-h-64 overflow-y-auto z-50 divide-y divide-outline-variant/40 text-xs"></div>
            </div>

            <!-- Kontrol Zoom Preview -->
            <div class="flex items-center bg-surface-container-low border border-outline-variant rounded-lg p-0.5">
                <button type="button" onclick="changePdfZoom(-0.15)" class="w-8 h-8 flex items-center justify-center text-primary hover:bg-white rounded transition-colors cursor-pointer" title="Perkecil Preview" aria-label="Perkecil Preview">
                    <i class="bi bi-dash text-sm"></i>
                </button>
                <span id="pdf-zoom-label" class="px-2 text-xs font-mono font-bold text-primary min-w-[48px] text-center select-none">100%</span>
                <button type="button" onclick="changePdfZoom(0.15)" class="w-8 h-8 flex items-center justify-center text-primary hover:bg-white rounded transition-colors cursor-pointer" title="Perbesar Preview" aria-label="Perbesar Preview">
                    <i class="bi bi-plus text-sm"></i>
                </button>
                <button type="button" onclick="fitPdfZoom()" class="px-2.5 h-8 text-[11px] font-bold text-secondary hover:bg-white rounded transition-colors cursor-pointer" title="Paskan Lebar Layar">
                    Paskan
                </button>
            </div>

            <!-- Tombol Cetak / Simpan PDF Desktop -->
            <button type="button" onclick="window.print()" class="hidden lg:inline-flex items-center justify-center gap-2 px-4 py-2 min-h-[38px] rounded-lg bg-primary text-white text-xs font-bold hover:bg-secondary active:scale-95 transition-all shadow-xs cursor-pointer">
                <span class="material-symbols-outlined text-[16px]">print</span>
                <span>Cetak / Simpan PDF</span>
            </button>
        </div>
    </div>
</div>

<!-- Area Lembar-Lembar Preview PDF A4 Landscape -->
<main>
    <div class="pdf-pages-stack" id="pdf-pages-stack">
        @forelse($sheets as $sheet)
            <div class="pdf-sheet-viewport" id="sheet-{{ $sheet['number'] }}" data-sheet-number="{{ $sheet['number'] }}">
                <article class="pdf-sheet">
                    <!-- Kepala Lembar A4 -->
                    <div class="border-b border-gray-400 pb-2 mb-1 flex items-end justify-between gap-4 shrink-0">
                        <div>
                            <h2 class="text-lg font-extrabold tracking-wide uppercase text-gray-900 font-serif leading-tight">
                                ZURIAT {{ strtoupper($sheet['root']->nama_lengkap) }}
                                @if(!empty($sheet['root']->nama_pasangan))
                                    DAN {{ strtoupper(explode(',', $sheet['root']->nama_pasangan)[0]) }}
                                @endif
                            </h2>
                            <div class="flex flex-wrap items-center gap-x-3 text-[9px] text-gray-600 font-mono mt-0.5">
                                @if(!empty($sheet['from_sheet']))
                                    <button type="button" onclick="jumpToBookSheet({{ $sheet['from_sheet'] }})" class="font-bold text-secondary hover:underline cursor-pointer">
                                        Lanjutan dari Halaman {{ $sheet['from_sheet'] }}
                                    </button>
                                    @if($sheet['root']->nasab)
                                        <span class="font-semibold text-gray-700">&bull; {{ $sheet['root']->nasab }}</span>
                                    @endif
                                @else
                                    <span>Leluhur Utama</span>
                                @endif
                                <span>&bull; {{ $sheet['node_count'] }} Tokoh pada lembar ini</span>
                            </div>
                        </div>

                        <div class="text-right shrink-0 font-mono">
                            <span class="text-[10px] font-bold px-2.5 py-1 rounded border border-gray-400 text-gray-900 bg-gray-50">
                                Halaman {{ $sheet['number'] }} / {{ $totalSheets }}
                            </span>
                        </div>
                    </div>

                    <!-- Bagan Pohon Silsilah pada Lembar -->
                    <div class="trah-container">
                        <div class="trah-sheet-tree" id="trah-sheet-tree-{{ $sheet['number'] }}">
                            @include('public.partials.trah_node', [
                                'node' => $sheet['root'],
                                'currentPersonId' => $sheet['root']->id,
                                'childrenMap' => $sheet['children_map'],
                                'branchTypeMap' => $sheet['branch_type_map'],
                                'relatives' => [],
                                'peopleById' => $peopleById,
                                'continuationMap' => $sheet['continuation_map']
                            ])
                        </div>
                    </div>

                    <!-- Catatan Kaki Sejajar (Identik dengan Halaman Trah) -->
                    <div class="pt-1.5 mt-1 border-t border-gray-400 flex items-end justify-between gap-4 shrink-0 text-left font-mono text-[8.5px] text-gray-800">
                        <div class="grid grid-cols-[max-content_auto_1fr] items-baseline gap-x-1.5 gap-y-0.5">
                            <strong class="whitespace-nowrap">CATATAN</strong>
                            <strong class="px-0.5">:</strong>
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-0.5 min-w-0">
                                <div class="inline-flex items-center gap-1"><i class="bi bi-gender-male text-black text-[9px]"></i> LAKI-LAKI</div>
                                <div class="inline-flex items-center gap-1"><i class="bi bi-gender-female text-black text-[9px]"></i> PEREMPUAN</div>
                                <div class="inline-flex items-center gap-1"><i class="bi bi-link-45deg text-[9px]"></i> MENIKAH / KAWIN DENGAN</div>
                            </div>

                            <strong class="whitespace-nowrap">LELUHUR PUNCAK</strong>
                            <strong class="px-0.5">:</strong>
                            <div class="min-w-0">{{ strtoupper($sheet['top_root']->nama_lengkap) }}{{ !empty($sheet['top_root']->gelar_pembeda) ? ' ('.strtoupper($sheet['top_root']->gelar_pembeda).')' : '' }}</div>

                            <strong class="whitespace-nowrap">SUMBER</strong>
                            <strong class="px-0.5">:</strong>
                            <div class="min-w-0">Silsilah Keturunan Kesultanan Riau-Lingga</div>
                        </div>

                        <div class="text-right text-[8.5px] text-gray-600 shrink-0">
                            Buku Silsilah &bull; Hal. {{ $sheet['number'] }} dari {{ $totalSheets }}
                        </div>
                    </div>
                </article>
            </div>
        @empty
            <div class="bg-white border border-outline-variant rounded-xl p-10 text-center max-w-md mx-auto">
                <span class="material-symbols-outlined text-4xl text-outline block mb-2">menu_book</span>
                <p class="font-bold text-primary">Belum Ada Data Bagan Silsilah</p>
                <p class="text-xs text-on-surface-variant mt-1">Tambahkan data tokoh melalui panel admin untuk menyusun buku silsilah otomatis.</p>
            </div>
        @endforelse
    </div>

    @if($totalSheets > 1)
    <!-- Kontrol Halaman Bawah ala E-Book Reader -->
    <div class="pb-10 px-4 flex items-center justify-center gap-3 no-print">
        <button type="button" id="ebook-prev-bottom" onclick="prevBookSheet()" class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-lg border border-outline-variant bg-white text-primary text-xs font-bold hover:bg-surface-container-low disabled:opacity-40 disabled:cursor-not-allowed shadow-xs transition-all cursor-pointer">
            <i class="bi bi-chevron-left text-xs leading-none"></i>
            <span>Sebelumnya</span>
        </button>

        <span id="ebook-page-bottom" class="px-3.5 py-2 rounded-lg bg-white border border-outline-variant text-xs font-mono font-bold text-primary shadow-xs select-none">
            Halaman 1 dari {{ $totalSheets }}
        </span>

        <button type="button" id="ebook-next-bottom" onclick="nextBookSheet()" class="inline-flex items-center gap-1.5 px-4 py-2.5 min-h-[42px] rounded-lg border border-primary bg-primary text-white text-xs font-bold hover:bg-secondary hover:border-secondary disabled:opacity-40 disabled:cursor-not-allowed shadow-xs transition-all cursor-pointer">
            <span>Berikutnya</span>
            <i class="bi bi-chevron-right text-xs leading-none"></i>
        </button>
    </div>
    @endif
</main>

<script>
    const SHEET_WIDTH = 1122;
    const SHEET_HEIGHT = 793;
    const PRINTABLE_TREE_WIDTH = 1060;
    const PRINTABLE_TREE_HEIGHT = 625;
    const COMPACT_SIBLING_GAP = 20;
    const COMPACT_BRANCH_GAP = 36;
    const COMPACT_SINGLE_GAP = 22;

    const TOTAL_SHEETS = {{ $totalSheets }};
    const BOOK_SEARCH_INDEX = @json($searchIndex);
    let activeSheetNumber = 1;
    let userZoomOverride = null;

    function resetCompactTree(tree) {
        tree.classList.remove('trah-compact-active');
        tree.style.width = '';
        tree.style.height = '';

        const oldSvg = tree.querySelector('.trah-lines-svg');
        if (oldSvg) oldSvg.remove();

        tree.querySelectorAll('.trah-node-wrapper > .trah-person-box, .trah-leaf-stack').forEach((el) => {
            el.style.left = '';
            el.style.top = '';
        });
    }

    function buildTreeModel(wrapperEl, depth = 0) {
        const boxEl = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-person-box'));
        if (!boxEl) return null;

        const node = {
            el: boxEl,
            w: Math.ceil(boxEl.getBoundingClientRect().width || boxEl.offsetWidth),
            h: Math.ceil(boxEl.getBoundingClientRect().height || boxEl.offsetHeight),
            depth,
            children: [],
            relX: 0,
            x: 0,
            y: 0,
            leftContour: [],
            rightContour: [],
        };

        const directChildWrapper = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-node-wrapper'));
        const directLeafStack = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-leaf-stack'));
        const branchContainer = Array.from(wrapperEl.children).find((el) => el.classList.contains('trah-branch-horizontal-container'));

        if (directChildWrapper) {
            const child = buildTreeModel(directChildWrapper, depth + 1);
            if (child) node.children.push(child);
        } else if (directLeafStack) {
            node.children.push({
                el: directLeafStack,
                w: Math.ceil(directLeafStack.getBoundingClientRect().width || directLeafStack.offsetWidth),
                h: Math.ceil(directLeafStack.getBoundingClientRect().height || directLeafStack.offsetHeight),
                depth: depth + 1,
                children: [],
                relX: 0,
                x: 0,
                y: 0,
                leftContour: [],
                rightContour: [],
            });
        } else if (branchContainer) {
            const branchList = branchContainer.querySelector(':scope > ul.trah-branch-horizontal');
            if (branchList) {
                const items = Array.from(branchList.children).filter((el) => el.classList.contains('trah-node-horizontal'));
                for (const item of items) {
                    const childWrapper = Array.from(item.children).find((el) => el.classList.contains('trah-node-wrapper'));
                    if (childWrapper) {
                        const child = buildTreeModel(childWrapper, depth + 1);
                        if (child) node.children.push(child);
                    }
                }
            }
        }

        return node;
    }

    function computeContours(node) {
        const hw = node.w / 2;

        if (node.children.length === 0) {
            node.leftContour = [-hw];
            node.rightContour = [hw];
            return;
        }

        if (node.children.length === 1) {
            const child = node.children[0];
            computeContours(child);
            child.relX = 0;
            node.leftContour = [-hw, ...child.leftContour];
            node.rightContour = [hw, ...child.rightContour];
            return;
        }

        const placed = [];
        let mergedLeft = [];
        let mergedRight = [];

        node.children.forEach((child, index) => {
            computeContours(child);

            if (index === 0) {
                child.relX = 0;
                placed.push(child);
                mergedLeft = [...child.leftContour];
                mergedRight = [...child.rightContour];
                return;
            }

            const maxSharedDepth = Math.min(mergedRight.length, child.leftContour.length);
            let shift = -Infinity;
            for (let d = 0; d < maxSharedDepth; d++) {
                const candidate = mergedRight[d] + COMPACT_SIBLING_GAP - child.leftContour[d];
                if (candidate > shift) shift = candidate;
            }

            child.relX = shift;

            const prev = placed[index - 1];
            const topGap = (child.relX - child.w / 2) - (prev.relX + prev.w / 2);
            if (topGap > COMPACT_SIBLING_GAP + 0.5) {
                let anchor = index - 1;
                while (anchor > 0 && placed[anchor].children.length === 0) {
                    anchor--;
                }
                const steps = index - anchor;
                if (steps > 1) {
                    const extra = topGap - COMPACT_SIBLING_GAP;
                    for (let s = 1; s < steps; s++) {
                        const midChild = placed[anchor + s];
                        if (midChild.children.length === 0) {
                            const delta = (extra * s) / steps;
                            midChild.relX += delta;
                            mergedRight[0] = Math.max(mergedRight[0], midChild.rightContour[0] + midChild.relX);
                        }
                    }
                }
            }

            placed.push(child);

            for (let d = 0; d < child.leftContour.length; d++) {
                const lVal = child.leftContour[d] + shift;
                const rVal = child.rightContour[d] + shift;
                if (d >= mergedLeft.length) {
                    mergedLeft.push(lVal);
                    mergedRight.push(rVal);
                } else {
                    mergedLeft[d] = Math.min(mergedLeft[d], lVal);
                    mergedRight[d] = Math.max(mergedRight[d], rVal);
                }
            }
        });

        const mid = (placed[0].relX + placed[placed.length - 1].relX) / 2;
        for (const c of placed) c.relX -= mid;

        node.leftContour = [-hw, ...mergedLeft.map((v) => v - mid)];
        node.rightContour = [hw, ...mergedRight.map((v) => v - mid)];
    }

    function collectLayoutStats(node, centerX, tierMaxH, tierHasHorizontal, allNodes) {
        node.centerX = centerX;
        allNodes.push(node);

        tierMaxH[node.depth] = Math.max(tierMaxH[node.depth] || 0, node.h);
        if (node.children.length > 1) tierHasHorizontal[node.depth] = true;

        for (const child of node.children) {
            collectLayoutStats(child, centerX + child.relX, tierMaxH, tierHasHorizontal, allNodes);
        }
    }

    function createSvgLine(x1, y1, x2, y2) {
        const line = document.createElementNS('http://www.w3.org/2000/svg', 'line');
        line.setAttribute('x1', x1.toFixed(2));
        line.setAttribute('y1', y1.toFixed(2));
        line.setAttribute('x2', x2.toFixed(2));
        line.setAttribute('y2', y2.toFixed(2));
        line.setAttribute('stroke-linecap', 'square');
        line.setAttribute('class', 'trah-svg-line');
        return line;
    }

    function layoutSheetTree(tree) {
        tree.style.transform = '';
        resetCompactTree(tree);

        const rootWrapper = Array.from(tree.children).find((el) => el.classList.contains('trah-node-wrapper'));
        if (!rootWrapper) return;

        const rootModel = buildTreeModel(rootWrapper, 0);
        if (!rootModel) return;

        computeContours(rootModel);

        const tierMaxH = [];
        const tierHasHorizontal = [];
        const allNodes = [];
        collectLayoutStats(rootModel, 0, tierMaxH, tierHasHorizontal, allNodes);

        let minLeft = Infinity;
        let maxRight = -Infinity;
        for (const n of allNodes) {
            minLeft = Math.min(minLeft, n.centerX - n.w / 2);
            maxRight = Math.max(maxRight, n.centerX + n.w / 2);
        }

        const padX = 8;
        const shiftX = -minLeft + padX;
        const totalWidth = Math.ceil(maxRight - minLeft + padX * 2);

        const tierTop = [0];
        for (let d = 0; d < tierMaxH.length - 1; d++) {
            const gapY = tierHasHorizontal[d] ? COMPACT_BRANCH_GAP : COMPACT_SINGLE_GAP;
            tierTop[d + 1] = tierTop[d] + tierMaxH[d] + gapY;
        }

        const lastDepth = tierMaxH.length - 1;
        const totalHeight = Math.ceil(tierTop[lastDepth] + tierMaxH[lastDepth] + 4);

        tree.classList.add('trah-compact-active');
        tree.style.width = totalWidth + 'px';
        tree.style.height = totalHeight + 'px';

        const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
        svg.setAttribute('class', 'trah-lines-svg');
        svg.setAttribute('width', String(totalWidth));
        svg.setAttribute('height', String(totalHeight));
        svg.setAttribute('viewBox', `0 0 ${totalWidth} ${totalHeight}`);

        for (const n of allNodes) {
            const absCenter = n.centerX + shiftX;
            n.x = absCenter - n.w / 2;
            n.y = tierTop[n.depth];
            n.el.style.left = n.x.toFixed(2) + 'px';
            n.el.style.top = n.y.toFixed(2) + 'px';
        }

        for (const n of allNodes) {
            if (n.children.length === 0) continue;

            const px = n.centerX + shiftX;
            const pyBottom = n.y + n.h;

            if (n.children.length === 1) {
                const c = n.children[0];
                svg.appendChild(createSvgLine(px, pyBottom, c.centerX + shiftX, c.y));
            } else {
                const barY = tierTop[n.depth] + tierMaxH[n.depth] + (COMPACT_BRANCH_GAP / 2);
                const firstX = n.children[0].centerX + shiftX;
                const lastX = n.children[n.children.length - 1].centerX + shiftX;

                svg.appendChild(createSvgLine(px, pyBottom, px, barY));
                svg.appendChild(createSvgLine(firstX, barY, lastX, barY));

                for (const c of n.children) {
                    svg.appendChild(createSvgLine(c.centerX + shiftX, barY, c.centerX + shiftX, c.y));
                }
            }
        }

        tree.prepend(svg);

        // Skalakan bagan agar pas memenuhi 1 lembar A4 Landscape
        const scaleX = PRINTABLE_TREE_WIDTH / totalWidth;
        const scaleY = PRINTABLE_TREE_HEIGHT / totalHeight;
        let scale = Math.min(scaleX, scaleY, 1.35);
        scale = Math.floor(scale * 100) / 100;

        tree.style.transform = `scale(${scale})`;
        tree.style.transformOrigin = 'top center';
    }

    function showActiveSheetOnly() {
        document.querySelectorAll('.pdf-sheet-viewport').forEach((vp) => {
            const num = Number(vp.getAttribute('data-sheet-number'));
            vp.classList.toggle('is-ebook-hidden', num !== activeSheetNumber);
        });

        const select = document.getElementById('book-sheet-select');
        if (select) select.value = String(activeSheetNumber);

        const topLabel = document.getElementById('ebook-page-top');
        if (topLabel) topLabel.textContent = `${activeSheetNumber} / ${TOTAL_SHEETS}`;

        const bottomLabel = document.getElementById('ebook-page-bottom');
        if (bottomLabel) bottomLabel.textContent = `Halaman ${activeSheetNumber} dari ${TOTAL_SHEETS}`;

        ['ebook-prev-top', 'ebook-prev-bottom'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.disabled = activeSheetNumber <= 1;
        });
        ['ebook-next-top', 'ebook-next-bottom'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.disabled = activeSheetNumber >= TOTAL_SHEETS;
        });
    }

    function layoutAllSheets() {
        // Buka semua lembar sesaat dalam 1 frame agar dimensi SVG dapat diukur akurat
        const viewports = document.querySelectorAll('.pdf-sheet-viewport');
        viewports.forEach((vp) => {
            vp.classList.remove('is-ebook-hidden');
            const sheet = vp.querySelector('.pdf-sheet');
            if (sheet) sheet.style.transform = '';
            vp.style.width = SHEET_WIDTH + 'px';
            vp.style.height = SHEET_HEIGHT + 'px';
        });

        document.querySelectorAll('.trah-sheet-tree').forEach((tree) => {
            layoutSheetTree(tree);
        });

        showActiveSheetOnly();
        applyPdfPreviewZoom();
    }

    function computeFitScale() {
        const available = Math.max(280, window.innerWidth - 28);
        return Math.min(1.0, Math.floor((available / SHEET_WIDTH) * 100) / 100);
    }

    function applyPdfPreviewZoom(forceNativeForPrint = false) {
        const scale = forceNativeForPrint ? 1 : (userZoomOverride ?? computeFitScale());
        const viewports = document.querySelectorAll('.pdf-sheet-viewport');

        viewports.forEach((vp) => {
            const sheet = vp.querySelector('.pdf-sheet');
            if (forceNativeForPrint) {
                vp.style.width = '';
                vp.style.height = '';
                if (sheet) sheet.style.transform = '';
                return;
            }
            vp.style.width = Math.round(SHEET_WIDTH * scale) + 'px';
            vp.style.height = Math.round(SHEET_HEIGHT * scale) + 'px';
            if (sheet) {
                sheet.style.transform = `scale(${scale})`;
            }
        });

        const label = document.getElementById('pdf-zoom-label');
        if (label && !forceNativeForPrint) {
            label.textContent = Math.round(scale * 100) + '%';
        }
    }

    function changePdfZoom(delta) {
        const base = userZoomOverride ?? computeFitScale();
        userZoomOverride = Math.max(0.25, Math.min(1.5, Math.round((base + delta) * 100) / 100));
        applyPdfPreviewZoom();
    }

    function fitPdfZoom() {
        userZoomOverride = null;
        applyPdfPreviewZoom();
    }

    function jumpToBookSheet(sheetNum, highlightName = null) {
        if (TOTAL_SHEETS < 1) return;
        activeSheetNumber = Math.max(1, Math.min(TOTAL_SHEETS, Number(sheetNum) || 1));

        document.querySelectorAll('.trah-person-box.is-search-match').forEach((el) => {
            el.classList.remove('is-search-match');
        });

        showActiveSheetOnly();
        applyPdfPreviewZoom();

        const target = document.getElementById('sheet-' + activeSheetNumber);
        if (target && highlightName) {
            const needle = highlightName.toUpperCase();
            target.querySelectorAll('.trah-person-box').forEach((box) => {
                const nameEl = box.querySelector('.trah-name');
                if (nameEl && nameEl.textContent.trim().toUpperCase() === needle) {
                    box.classList.add('is-search-match');
                }
            });
        }

        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function prevBookSheet() {
        if (activeSheetNumber > 1) {
            jumpToBookSheet(activeSheetNumber - 1);
        }
    }

    function nextBookSheet() {
        if (activeSheetNumber < TOTAL_SHEETS) {
            jumpToBookSheet(activeSheetNumber + 1);
        }
    }

    document.addEventListener('keydown', (e) => {
        const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
        if (e.key === 'ArrowLeft') prevBookSheet();
        if (e.key === 'ArrowRight') nextBookSheet();
    });

    // Pencarian cepat tokoh ke halaman PDF
    (function setupSearch() {
        const input = document.getElementById('book-search-input');
        const clearBtn = document.getElementById('book-search-clear');
        const dropdown = document.getElementById('book-search-dropdown');
        if (!input || !dropdown) return;

        function renderResults() {
            const q = input.value.trim().toLowerCase();
            clearBtn?.classList.toggle('hidden', q === '');

            if (q.length < 2) {
                dropdown.classList.add('hidden');
                dropdown.innerHTML = '';
                return;
            }

            const matches = BOOK_SEARCH_INDEX.filter((item) => {
                const blob = `${item.name} ${item.gelar || ''} ${item.nasab || ''}`.toLowerCase();
                return blob.includes(q);
            }).slice(0, 12);

            if (matches.length === 0) {
                dropdown.innerHTML = '<div class="p-3 text-on-surface-variant text-center">Tokoh tidak ditemukan di buku.</div>';
                dropdown.classList.remove('hidden');
                return;
            }

            dropdown.innerHTML = '';
            matches.forEach((m) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'w-full text-left px-3 py-2 hover:bg-surface-container-low flex items-center justify-between gap-2 cursor-pointer';
                const left = document.createElement('div');
                left.className = 'min-w-0';
                const title = document.createElement('div');
                title.className = 'font-bold text-primary truncate';
                title.textContent = m.name + (m.gelar ? ` (${m.gelar})` : '');
                left.appendChild(title);
                if (m.nasab) {
                    const sub = document.createElement('div');
                    sub.className = 'text-[11px] text-amber-700 truncate';
                    sub.textContent = m.nasab;
                    left.appendChild(sub);
                }
                const badge = document.createElement('span');
                badge.className = 'px-2 py-0.5 rounded bg-primary text-white text-[10px] font-bold shrink-0';
                badge.textContent = 'Hal. ' + m.sheet;

                btn.appendChild(left);
                btn.appendChild(badge);
                btn.addEventListener('click', () => {
                    dropdown.classList.add('hidden');
                    jumpToBookSheet(m.sheet, m.name);
                });
                dropdown.appendChild(btn);
            });
            dropdown.classList.remove('hidden');
        }

        input.addEventListener('input', renderResults);
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                dropdown.classList.add('hidden');
                if (input.value !== '') {
                    input.value = '';
                    clearBtn?.classList.add('hidden');
                }
            }
        });
        clearBtn?.addEventListener('click', () => {
            input.value = '';
            clearBtn.classList.add('hidden');
            dropdown.classList.add('hidden');
            input.focus();
        });
        document.addEventListener('click', (e) => {
            if (!input.contains(e.target) && !dropdown.contains(e.target)) {
                dropdown.classList.add('hidden');
            }
        });
    })();

    window.addEventListener('DOMContentLoaded', layoutAllSheets);
    window.addEventListener('load', layoutAllSheets);
    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(layoutAllSheets);
    }
    window.addEventListener('resize', () => {
        if (userZoomOverride === null) applyPdfPreviewZoom();
    });
    window.addEventListener('beforeprint', () => applyPdfPreviewZoom(true));
    window.addEventListener('afterprint', () => applyPdfPreviewZoom(false));
</script>

</body>
</html>
