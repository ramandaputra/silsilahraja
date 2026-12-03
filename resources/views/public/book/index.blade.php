<!DOCTYPE html>
<html class="light" lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Silsilah (E-Book) - Kesultanan Riau-Lingga</title>

    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    "colors": {
                        "primary": "#001e40",
                        "secondary": "#0059bb",
                        "background": "#f8f7f5",
                        "surface": "#ffffff",
                        "surface-container": "#efeded",
                        "surface-container-low": "#f5f3f3",
                        "outline": "#737780",
                        "outline-variant": "#c3c6d1",
                        "on-surface": "#1b1c1c",
                        "on-surface-variant": "#43474f"
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8f7f5; }

        /* ========================================================
           BAGAN SILSILAH MANUSKRIP DIRAJA (IDENTIK DENGAN HALAMAN TRAH)
           ======================================================== */
        .trah-container {
            display: flex;
            justify-content: flex-start;
            align-items: flex-start;
            overflow-x: auto;
            overflow-y: hidden;
            padding: 24px 16px;
            white-space: nowrap;
            -webkit-overflow-scrolling: touch;
            cursor: grab;
            position: relative;
            background-color: #ffffff;
            min-height: 250px;
        }
        .trah-container.is-grabbing {
            cursor: grabbing !important;
            user-select: none;
        }
        .trah-sheet-tree {
            display: inline-block;
            text-align: center;
            margin: 0 auto;
            flex-shrink: 0;
        }
        .trah-node-wrapper {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }

        /* Kotak Tokoh (Format Manuskrip Klasik & Berwibawa - 1 Baris Rata Kiri) */
        .trah-person-box {
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            justify-content: center;
            padding: 3px 8px;
            text-decoration: none;
            color: #111827;
            border-radius: 4px;
            text-align: left;
            transition: all 0.15s ease-in-out;
            max-width: none;
            border: 1px solid transparent;
            line-height: 1.3;
            white-space: nowrap !important;
        }
        .trah-person-box:hover {
            background-color: #f8fafc;
            border-color: #cbd5e1;
            color: #0059bb;
        }
        .trah-person-box.active {
            border: 1px solid transparent;
            background-color: transparent;
            box-shadow: none;
        }
        .trah-person-box.is-search-match {
            background-color: #fef3c7 !important;
            border-color: #d97706 !important;
        }
        .trah-name {
            font-size: 11.5px;
            font-weight: 600;
            letter-spacing: 0.02em;
            color: #0f172a;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-person-box.active .trah-name {
            font-weight: 900 !important;
            letter-spacing: 0.025em;
            color: #0f172a;
        }
        .trah-gelar {
            font-size: 9.5px;
            font-weight: 600;
            color: #334155;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-nasab {
            font-size: 8.5px;
            font-weight: 600;
            color: #b45309;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }
        .trah-spouse {
            font-size: 9.5px;
            font-style: italic;
            font-weight: 500;
            color: #475569;
            display: block;
            text-align: left;
            white-space: nowrap !important;
        }

        /* Garis Penghubung Tunggal & Horizontal Fallback */
        .trah-single-connector {
            width: 0;
            height: 18px;
            border-left: 1.5px solid #111827;
            margin: 0 auto;
        }
        .trah-branch-horizontal-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            position: relative;
        }
        .trah-branch-horizontal {
            display: flex;
            justify-content: center;
            position: relative;
            padding: 0;
            margin: 0;
            list-style: none;
            white-space: nowrap;
        }
        .trah-node-horizontal {
            position: relative;
            padding: 18px 12px 0 12px;
            display: flex;
            flex-direction: column;
            align-items: center;
            list-style: none;
        }
        .trah-node-horizontal::before,
        .trah-node-horizontal::after {
            content: '';
            position: absolute;
            top: 0;
            right: 50%;
            border-top: 1.5px solid #111827;
            width: 50%;
            height: 18px;
        }
        .trah-node-horizontal::after {
            right: auto;
            left: 50%;
            border-left: 1.5px solid #111827;
        }
        .trah-node-horizontal:first-child::before,
        .trah-node-horizontal:last-child::after {
            border-top: 0 none;
        }
        .trah-node-horizontal:only-child::before,
        .trah-node-horizontal:only-child::after {
            display: none;
        }

        /* Daftar Daun Vertikal */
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
            display: inline-flex;
            flex-direction: column;
            align-items: flex-start;
            text-align: left;
            width: 100%;
            white-space: nowrap !important;
        }

        /* Mode Tata Letak Kompak (Reingold-Tilford Contour Packing) */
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
            stroke: #111827;
            stroke-width: 1.5;
            fill: none;
        }

        /* Mode E-Book: hanya 1 halaman aktif yang tampil di layar */
        .trah-main-card.is-ebook-hidden {
            display: none;
        }

        /* Ukuran Font Khusus Persiapan & Tampilan Cetak Bagan (Dimaksimalkan Otomatis per Lembar) */
        body.is-printing-tree .trah-main-card {
            padding: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
        body.is-printing-tree .book-sheet-header {
            padding: 0 0 4px 0 !important;
            margin: 0 0 4px 0 !important;
        }
        body.is-printing-tree .book-print-timestamp {
            display: inline !important;
        }
        body.is-printing-tree .book-sheet-footer {
            padding: 4px 0 0 0 !important;
            margin: 4px 0 0 0 !important;
            row-gap: 1px !important;
        }
        body.is-printing-tree .book-sheet-header *,
        body.is-printing-tree .book-sheet-footer,
        body.is-printing-tree .book-sheet-footer * {
            font-size: 14px !important;
            line-height: 1.2 !important;
        }
        body.is-printing-tree .trah-sheet-tree,
        body.is-printing-tree .trah-sheet-tree *,
        body.is-printing-tree .trah-sheet-tree .trah-name,
        body.is-printing-tree .trah-sheet-tree .trah-gelar,
        body.is-printing-tree .trah-sheet-tree .trah-spouse,
        body.is-printing-tree .trah-sheet-tree .trah-nasab,
        body.is-printing-tree .trah-sheet-tree .trah-continuation,
        body.is-printing-tree .trah-sheet-tree .trah-person-box i {
            font-size: var(--book-print-font-size, 14px) !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-person-box {
            padding: 0.12em 0.28em !important;
            line-height: 1.15 !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-person-box > div {
            gap: 0.25em !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-person-box > div + div {
            margin-top: 0.08em !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-person-box > div > span:first-child {
            width: 1em !important;
            min-width: 1em !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-leaf-stack {
            gap: 0.14em !important;
        }
        body.is-printing-tree .trah-sheet-tree .trah-svg-line {
            stroke-width: var(--book-print-stroke-width, 1.5);
        }
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-person-box {
            max-width: 14em !important;
            white-space: normal !important;
            box-sizing: border-box !important;
        }
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-person-box *,
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-name,
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-gelar,
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-spouse,
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-nasab,
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-continuation {
            white-space: normal !important;
        }
        body.is-printing-tree .trah-sheet-tree.book-print-wrap .trah-person-box > div {
            align-items: flex-start !important;
        }

        /* GAYA KHUSUS CETAK MULTI-HALAMAN A4 LANDSCAPE (IDENTIK DENGAN HALAMAN TRAH) */
        @media print {
            @page {
                size: A4 landscape;
                margin: 3.5mm 4mm;
            }

            nav,
            .no-print,
            .no-print * {
                display: none !important;
            }

            html, body {
                width: 100% !important;
                background: #ffffff !important;
                background-color: #ffffff !important;
                color: #000000 !important;
                padding: 0 !important;
                margin: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            main {
                max-width: 100% !important;
                width: 100% !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .trah-main-card,
            .trah-main-card.is-ebook-hidden {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                margin: 0 !important;
                height: 100vh !important;
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                overflow: hidden !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
                page-break-after: always !important;
                break-after: page !important;
            }
            .trah-main-card:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }

            .trah-container {
                overflow: visible !important;
                display: flex !important;
                align-items: flex-start !important;
                justify-content: center !important;
                width: 100% !important;
                flex: 1 1 auto !important;
                padding: 6px 0 0 0 !important;
                margin: 0 auto !important;
                background: #ffffff !important;
                white-space: nowrap !important;
            }

            .trah-sheet-tree {
                display: inline-block !important;
                margin: 0 !important;
                transform-origin: top center !important;
                white-space: nowrap !important;
            }

            /* Header & footer cetak tetap rapi 14px agar area pohon maksimal */
            .book-sheet-header {
                padding: 0 0 4px 0 !important;
                margin: 0 0 4px 0 !important;
            }
            .book-sheet-footer {
                padding: 4px 0 0 0 !important;
                margin: 4px 0 0 0 !important;
                row-gap: 1px !important;
            }
            .book-sheet-header *,
            .book-sheet-footer,
            .book-sheet-footer * {
                font-size: 14px !important;
                line-height: 1.2 !important;
            }

            /* Ukuran tipografi bagan cetak dimaksimalkan per halaman & pertajam kontras cetak */
            .trah-sheet-tree,
            .trah-sheet-tree *,
            .trah-sheet-tree .trah-person-box i {
                font-size: var(--book-print-font-size, 14px) !important;
            }
            .trah-sheet-tree .trah-person-box {
                padding: 0.12em 0.28em !important;
                line-height: 1.15 !important;
            }
            .trah-sheet-tree .trah-person-box > div {
                gap: 0.25em !important;
            }
            .trah-sheet-tree .trah-person-box > div + div {
                margin-top: 0.08em !important;
            }
            .trah-sheet-tree .trah-person-box > div > span:first-child {
                width: 1em !important;
                min-width: 1em !important;
            }
            .trah-sheet-tree .trah-leaf-stack {
                gap: 0.14em !important;
            }
            .trah-sheet-tree .trah-name {
                font-size: var(--book-print-font-size, 14px) !important;
                color: #000000 !important;
                -webkit-font-smoothing: antialiased !important;
            }
            .trah-sheet-tree .trah-person-box.active .trah-name {
                font-size: var(--book-print-font-size, 14px) !important;
                font-weight: 900 !important;
                color: #000000 !important;
            }
            .trah-sheet-tree .trah-gelar,
            .trah-sheet-tree .trah-spouse {
                font-size: var(--book-print-font-size, 14px) !important;
                color: #111111 !important;
            }
            .trah-sheet-tree .trah-nasab,
            .trah-sheet-tree .trah-continuation {
                font-size: var(--book-print-font-size, 14px) !important;
                color: #222222 !important;
                text-decoration: none !important;
            }
            .trah-sheet-tree.book-print-wrap .trah-person-box {
                max-width: 14em !important;
                white-space: normal !important;
                box-sizing: border-box !important;
            }
            .trah-sheet-tree.book-print-wrap .trah-person-box *,
            .trah-sheet-tree.book-print-wrap .trah-name,
            .trah-sheet-tree.book-print-wrap .trah-gelar,
            .trah-sheet-tree.book-print-wrap .trah-spouse,
            .trah-sheet-tree.book-print-wrap .trah-nasab,
            .trah-sheet-tree.book-print-wrap .trah-continuation {
                white-space: normal !important;
            }
            .trah-sheet-tree.book-print-wrap .trah-person-box > div {
                align-items: flex-start !important;
            }

            .trah-svg-line {
                stroke: #000000 !important;
                stroke-width: var(--book-print-stroke-width, 1.5) !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .trah-person-box.active,
            .trah-person-box.is-search-match {
                border: 1px solid transparent !important;
                background-color: transparent !important;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#f8f7f5] text-gray-900 min-h-screen flex flex-col pt-16 sm:pt-20">

    <!-- Navbar -->
    @include('public.partials.navbar')

    <!-- Main Content -->
    <main class="flex-grow max-w-7xl mx-auto w-full px-3 sm:px-4 py-3 sm:py-6">

        <!-- Toolbar Kontrol Atas Ringkas (Pencarian & Zoom) -->
        <div class="space-y-2 mb-4 no-print">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-center">
                <!-- Pencarian Cepat Tokoh -->
                <div class="md:col-span-7 relative">
                    <label for="book-search-input" class="sr-only">Cari tokoh di buku silsilah</label>
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-[18px]">search</span>
                    <input id="book-search-input" type="text" placeholder="Cari tokoh & lompat halaman..." autocomplete="off" class="w-full pl-9 pr-8 py-2 min-h-[40px] bg-white border border-gray-200 rounded-xl shadow-xs text-xs text-gray-800 focus:ring-2 focus:ring-secondary focus:border-secondary">
                    <button type="button" id="book-search-clear" class="hidden absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded text-gray-400 hover:text-primary flex items-center justify-center cursor-pointer" aria-label="Bersihkan pencarian">
                        <span class="material-symbols-outlined text-[15px]">close</span>
                    </button>
                    <div id="book-search-dropdown" class="hidden absolute left-0 right-0 top-full mt-1 bg-white border border-gray-200 rounded-xl shadow-xl max-h-64 overflow-y-auto z-50 divide-y divide-gray-100 text-xs"></div>
                </div>

                <!-- Kontrol Zoom (Identik dengan Halaman Trah) -->
                <div class="md:col-span-5 flex items-center justify-between bg-white border border-gray-200 rounded-xl shadow-xs p-1 min-h-[40px]">
                    <div class="flex items-center">
                        <button type="button" onclick="zoomBookTree(-0.1)" class="w-8 h-8 flex items-center justify-center text-gray-700 hover:bg-gray-100 rounded-lg active:scale-90 transition" title="Perkecil">
                            <i class="fa-solid fa-minus text-xs"></i>
                        </button>
                        <span id="zoom-badge" class="px-2 py-1 text-xs font-bold text-primary min-w-[46px] text-center select-none font-mono">100%</span>
                        <button type="button" onclick="zoomBookTree(0.1)" class="w-8 h-8 flex items-center justify-center text-gray-700 hover:bg-gray-100 rounded-lg active:scale-90 transition" title="Perbesar">
                            <i class="fa-solid fa-plus text-xs"></i>
                        </button>
                    </div>
                    <div class="h-4 w-px bg-gray-200 mx-1"></div>
                    <div class="flex items-center gap-1">
                        <button type="button" onclick="fitBookTreeToScreen()" class="px-2.5 py-1.5 text-xs font-bold text-secondary bg-blue-50 hover:bg-blue-100 rounded-lg inline-flex items-center gap-1 active:scale-95 transition" title="Sesuaikan dengan Lebar Layar">
                            <span class="material-symbols-outlined text-[15px]">fit_screen</span>
                            <span>Paskan</span>
                        </button>
                        <button type="button" onclick="resetBookZoom()" class="px-2 py-1.5 text-xs font-semibold text-gray-600 hover:bg-gray-100 rounded-lg active:scale-95 transition" title="Reset 100%">
                            <span>Reset</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kumpulan Kartu Bagan Silsilah (Mode E-Book: tampil 1 halaman per waktu di layar, cetak semua saat PDF) -->
        <div id="ebook-sheets-wrapper">
            @forelse($sheets as $sheet)
                <div id="sheet-{{ $sheet['number'] }}"
                     data-sheet-number="{{ $sheet['number'] }}"
                     class="bg-white border border-gray-200 rounded-xl overflow-hidden shadow-sm p-4 sm:p-6 md:p-8 trah-main-card">

                    <!-- Header Judul Silsilah Zuriat (Format Persis Halaman Trah) -->
                    <div class="book-sheet-header text-center sm:text-left border-b border-gray-200 pb-3 sm:pb-4 mb-4 sm:mb-6 print:pb-1 print:mb-1 print:border-b-gray-400 flex flex-col sm:flex-row sm:items-end justify-between gap-2">
                        <div>
                            <h2 class="text-lg sm:text-xl md:text-2xl print:text-[14px] font-extrabold tracking-wide uppercase text-gray-900 font-serif leading-tight">
                                ZURIAT {{ strtoupper($sheet['root']->nama_lengkap) }}
                                @if(!empty($sheet['root']->nama_pasangan))
                                    DAN {{ strtoupper(explode(',', $sheet['root']->nama_pasangan)[0]) }}
                                @endif
                            </h2>
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-x-2 text-[10px] print:text-[14px] text-gray-500 mt-0.5 font-mono">
                                @if(!empty($sheet['from_sheet']))
                                    <button type="button" onclick="jumpToBookSheet({{ $sheet['from_sheet'] }})" class="font-bold text-secondary print:text-gray-700 hover:underline cursor-pointer">
                                        Lanjutan dari Hal. {{ $sheet['from_sheet'] }}
                                    </button>
                                    <span>&bull;</span>
                                @endif
                                <span class="book-print-timestamp hidden print:inline">Dicetak pada: {{ \Carbon\Carbon::now()->translatedFormat('d F Y, H:i') }} WIB</span>
                            </div>
                        </div>
                        <div class="text-[11px] print:text-[14px] font-mono font-bold text-gray-500 shrink-0">
                            Halaman {{ $sheet['number'] }} / {{ $totalSheets }}
                        </div>
                    </div>

                    <!-- Area Diagram Pohon (Identik dengan Halaman Trah) -->
                    <div class="trah-container">
                        <div class="trah-sheet-tree" id="trah-sheet-tree-{{ $sheet['number'] }}" style="display: inline-block;">
                            @include('public.partials.trah_node', [
                                'node' => $sheet['root'],
                                'currentPersonId' => 0,
                                'childrenMap' => $sheet['children_map'],
                                'branchTypeMap' => $sheet['branch_type_map'],
                                'relatives' => [],
                                'peopleById' => $peopleById,
                                'continuationMap' => $sheet['continuation_map']
                            ])
                        </div>
                    </div>

                    <!-- Catatan & Sumber (Format Buku Silsilah Sejajar) -->
                    <div class="book-sheet-footer mt-12 pt-4 print:mt-1 print:pt-1 border-t border-gray-300 print:border-t-gray-400 text-left font-mono text-xs print:text-[14px] print:leading-tight text-gray-700 grid grid-cols-[max-content_auto_1fr] items-baseline gap-x-1.5 gap-y-1 print:gap-y-0">
                        <strong class="whitespace-nowrap">CATATAN</strong>
                        <strong class="px-0.5">:</strong>
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 print:gap-x-3 print:gap-y-0.5 min-w-0">
                            <div class="inline-flex items-center gap-1"><i class="bi bi-gender-male text-black text-sm print:text-[14px]"></i> LAKI-LAKI</div>
                            <div class="inline-flex items-center gap-1"><i class="bi bi-gender-female text-black text-sm print:text-[14px]"></i> PEREMPUAN</div>
                            <div class="inline-flex items-center gap-1"><i class="bi bi-link-45deg text-sm print:text-[14px]"></i> MENIKAH / KAWIN DENGAN</div>
                        </div>

                        <strong class="whitespace-nowrap">LELUHUR PUNCAK</strong>
                        <strong class="px-0.5">:</strong>
                        <div class="min-w-0">{{ strtoupper($sheet['top_root']->nama_lengkap) }}{{ !empty($sheet['top_root']->gelar_pembeda) ? ' ('.strtoupper($sheet['top_root']->gelar_pembeda).')' : '' }}</div>

                        <strong class="whitespace-nowrap">SUMBER</strong>
                        <strong class="px-0.5">:</strong>
                        <div class="min-w-0">Silsilah Keturunan Kesultanan Riau-Lingga</div>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-gray-200 rounded-xl p-10 text-center text-gray-500">
                    Belum ada data silsilah tercatat.
                </div>
            @endforelse
        </div>

        <!-- Navigasi Halaman Chevron & Tombol Cetak Bawah -->
        <div class="mt-4 flex flex-col sm:flex-row items-center justify-between gap-3 no-print">
            @if($totalSheets > 1)
                <div class="flex items-center justify-center gap-2.5">
                    <button type="button" id="ebook-prev-bottom" onclick="prevBookSheet()" class="w-11 h-11 inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white text-primary hover:bg-surface-container disabled:opacity-40 disabled:cursor-not-allowed shadow-xs active:scale-95 transition-all cursor-pointer" title="Halaman Sebelumnya" aria-label="Halaman Sebelumnya">
                        <i class="bi bi-chevron-left text-base leading-none"></i>
                    </button>

                    <span id="ebook-page-bottom" class="px-4 py-2.5 rounded-xl bg-white border border-gray-200 text-xs font-mono font-bold text-primary shadow-xs select-none">
                        Halaman 1 dari {{ $totalSheets }}
                    </span>

                    <button type="button" id="ebook-next-bottom" onclick="nextBookSheet()" class="w-11 h-11 inline-flex items-center justify-center rounded-xl border border-primary bg-primary text-white hover:bg-secondary hover:border-secondary disabled:opacity-40 disabled:cursor-not-allowed shadow-xs active:scale-95 transition-all cursor-pointer" title="Halaman Berikutnya" aria-label="Halaman Berikutnya">
                        <i class="bi bi-chevron-right text-base leading-none"></i>
                    </button>
                </div>
            @else
                <div></div>
            @endif

            <button type="button" onclick="printBookSheets()" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-2.5 min-h-[44px] rounded-xl text-xs font-bold text-white bg-primary hover:bg-secondary shadow-xs active:scale-95 transition-all cursor-pointer" title="Cetak atau Simpan Semua Trah ke PDF A4">
                <i class="fa-solid fa-print text-xs"></i>
                <span>Cetak Semua PDF</span>
            </button>
        </div>
    </main>

    <footer class="w-full mt-auto py-8 sm:py-12 px-4 sm:px-margin-mobile md:px-margin-desktop bg-primary text-white border-t-4 border-secondary no-print">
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

    @include('public.partials.trah_layout_script')
    <script>
        const TOTAL_SHEETS = {{ $totalSheets }};
        const BOOK_SEARCH_INDEX = @json($searchIndex);
        let activeSheetNumber = 1;
        let currentZoom = 1;
        let autoFitActive = true;

        function layoutSheetTree(tree, gapOptions = null) {
            layoutCompactTreeOnElement(tree, gapOptions);
        }

        function getActiveSheetElements() {
            const card = document.getElementById('sheet-' + activeSheetNumber);
            if (!card) return {};
            return {
                card,
                container: card.querySelector('.trah-container'),
                tree: card.querySelector('.trah-sheet-tree'),
            };
        }

        function showActiveSheetOnly() {
            document.querySelectorAll('.trah-main-card').forEach((card) => {
                const num = Number(card.getAttribute('data-sheet-number'));
                card.classList.toggle('is-ebook-hidden', num !== activeSheetNumber);
            });

            const bottomLabel = document.getElementById('ebook-page-bottom');
            if (bottomLabel) bottomLabel.textContent = `Halaman ${activeSheetNumber} dari ${TOTAL_SHEETS}`;

            const prevBtn = document.getElementById('ebook-prev-bottom');
            if (prevBtn) prevBtn.disabled = activeSheetNumber <= 1;

            const nextBtn = document.getElementById('ebook-next-bottom');
            if (nextBtn) nextBtn.disabled = activeSheetNumber >= TOTAL_SHEETS;
        }

        function applyBookZoom(zoomLevel) {
            const { tree } = getActiveSheetElements();
            if (!tree) return;

            if ('zoom' in tree.style) {
                tree.style.zoom = zoomLevel;
                tree.style.transform = '';
                tree.style.transformOrigin = '';
            } else {
                tree.style.transform = `scale(${zoomLevel})`;
                tree.style.transformOrigin = 'top center';
            }

            const badge = document.getElementById('zoom-badge');
            if (badge) badge.innerText = Math.round(zoomLevel * 100) + '%';
        }

        function zoomBookTree(step) {
            autoFitActive = false;
            currentZoom = Math.max(0.15, Math.min(2.0, Math.round((currentZoom + step) * 100) / 100));
            applyBookZoom(currentZoom);
        }

        function centerActiveSheetRoot() {
            const { card, container } = getActiveSheetElements();
            const rootBox = card?.querySelector('.trah-sheet-tree > .trah-node-wrapper > .trah-person-box');
            if (container && rootBox) {
                const rootBoxRect = rootBox.getBoundingClientRect();
                const containerRect = container.getBoundingClientRect();
                const scrollTarget = container.scrollLeft + (rootBoxRect.left - containerRect.left) - (container.clientWidth / 2) + (rootBox.offsetWidth / 2);
                container.scrollLeft = Math.max(0, scrollTarget);
            }
        }

        function resetBookZoom() {
            autoFitActive = false;
            currentZoom = 1;
            applyBookZoom(1);
            centerActiveSheetRoot();
        }

        function fitBookTreeToScreen() {
            autoFitActive = true;
            const { tree, container } = getActiveSheetElements();
            fitTreeContainerSync(
                tree,
                container,
                (z) => {
                    currentZoom = z;
                    applyBookZoom(z);
                },
                () => {
                    currentZoom = 1;
                    applyBookZoom(1);
                    centerActiveSheetRoot();
                }
            );
        }

        function layoutActiveSheet() {
            const { tree } = getActiveSheetElements();
            if (!tree) return;
            layoutSheetTree(tree);
            if (autoFitActive) {
                fitBookTreeToScreen();
            } else {
                applyBookZoom(currentZoom);
                centerActiveSheetRoot();
            }
        }

        function jumpToBookSheet(sheetNum, highlightName = null) {
            if (TOTAL_SHEETS < 1) return;
            activeSheetNumber = Math.max(1, Math.min(TOTAL_SHEETS, Number(sheetNum) || 1));
            autoFitActive = true;

            document.querySelectorAll('.trah-person-box.is-search-match').forEach((el) => {
                el.classList.remove('is-search-match');
            });

            showActiveSheetOnly();
            layoutActiveSheet();

            if (highlightName) {
                const { card } = getActiveSheetElements();
                const needle = highlightName.toUpperCase();
                card?.querySelectorAll('.trah-person-box').forEach((box) => {
                    const nameEl = box.querySelector('.trah-name');
                    if (nameEl && nameEl.textContent.trim().toUpperCase() === needle) {
                        box.classList.add('is-search-match');
                    }
                });
            }

            window.scrollTo({ top: 0, behavior: 'smooth' });
        }

        function prevBookSheet() {
            if (activeSheetNumber > 1) jumpToBookSheet(activeSheetNumber - 1);
        }

        function nextBookSheet() {
            if (activeSheetNumber < TOTAL_SHEETS) jumpToBookSheet(activeSheetNumber + 1);
        }

        function prepareBookPrintScale() {
            if (document.body.classList.contains('is-printing-tree')) return;
            document.body.classList.add('is-printing-tree');

            // Cari ukuran huruf maksimal tiap lembar agar tulisan jelas & muat tepat 1 halaman A4 Landscape
            const cards = document.querySelectorAll('.trah-main-card');
            cards.forEach((card) => {
                card.classList.remove('is-ebook-hidden');
                const tree = card.querySelector('.trah-sheet-tree');
                const container = card.querySelector('.trah-container');
                if (!tree) return;

                card.style.width = '1084px';
                tree.style.transform = '';
                tree.style.transformOrigin = '';
                if ('zoom' in tree.style) tree.style.zoom = '';
                tree.style.removeProperty('--book-print-font-size');
                tree.style.removeProperty('--book-print-stroke-width');
                if (container) {
                    container.style.height = '';
                    container.style.overflow = '';
                }

                const headerEl = card.querySelector('.book-sheet-header');
                const footerEl = card.querySelector('.book-sheet-footer');
                const headerH = headerEl ? Math.ceil(headerEl.getBoundingClientRect().height) : 44;
                const footerH = footerEl ? Math.ceil(footerEl.getBoundingClientRect().height) : 64;
                const printableWidth = 1076;
                const printableHeight = Math.max(520, 748 - headerH - footerH - 10);

                const measureAtFont = (fontPx) => {
                    tree.style.setProperty('--book-print-font-size', fontPx + 'px');
                    const gaps = {
                        siblingGap: Math.max(7, Math.round(fontPx * 0.65)),
                        branchGap: Math.max(15, Math.round(fontPx * 1.3)),
                        singleGap: Math.max(10, Math.round(fontPx * 0.85)),
                    };
                    layoutSheetTree(tree, gaps);
                    const w = tree.scrollWidth || tree.offsetWidth;
                    const h = tree.scrollHeight || tree.offsetHeight;
                    return { w, h, fits: w <= printableWidth && h <= printableHeight };
                };

                const findBestForMode = (useWrap) => {
                    tree.classList.toggle('book-print-wrap', useWrap);
                    let low = 10;
                    let high = 72;
                    let bestFont = low;

                    for (let i = 0; i < 11; i++) {
                        const mid = Math.round(((low + high) / 2) * 4) / 4;
                        const res = measureAtFont(mid);
                        if (res.fits) {
                            bestFont = mid;
                            low = mid;
                        } else {
                            high = mid;
                        }
                        if (high - low < 0.25) break;
                    }

                    bestFont = Math.floor(bestFont * 4) / 4;
                    const metrics = measureAtFont(bestFont);
                    let scale = Math.min(printableWidth / metrics.w, printableHeight / metrics.h);
                    scale = Math.min(scale, 1.00);
                    scale = Math.floor(scale * 100) / 100;
                    if (!Number.isFinite(scale) || scale <= 0) scale = 1;

                    return {
                        useWrap,
                        fontPx: bestFont,
                        scale,
                        effectiveFont: bestFont * scale,
                        metrics,
                    };
                };

                let chosen = findBestForMode(false);
                if (chosen.effectiveFont < 16) {
                    const wrapped = findBestForMode(true);
                    if (wrapped.effectiveFont > chosen.effectiveFont * 1.12) {
                        chosen = wrapped;
                    } else {
                        chosen = findBestForMode(false);
                    }
                } else {
                    tree.classList.remove('book-print-wrap');
                }

                const finalMetrics = chosen.metrics;
                const scale = chosen.scale;

                const strokePx = scale < 1 ? Math.max(1.4, Math.min(3.5, 1.35 / scale)) : 1.5;
                tree.style.setProperty('--book-print-stroke-width', strokePx.toFixed(2));

                if (scale < 1) {
                    tree.style.transform = `scale(${scale})`;
                    tree.style.transformOrigin = 'top center';
                    if (container) {
                        container.style.height = Math.ceil(finalMetrics.h * scale) + 'px';
                        container.style.overflow = 'hidden';
                    }
                } else {
                    tree.style.transform = '';
                    tree.style.transformOrigin = '';
                    if (container) {
                        container.style.height = Math.ceil(finalMetrics.h) + 'px';
                        container.style.overflow = 'visible';
                    }
                }

                card.style.width = '';
            });
        }

        function resetBookPrintScale() {
            document.body.classList.remove('is-printing-tree');

            document.querySelectorAll('.trah-main-card').forEach((card) => {
                card.style.width = '';
                const tree = card.querySelector('.trah-sheet-tree');
                const container = card.querySelector('.trah-container');
                if (tree) {
                    tree.classList.remove('book-print-wrap');
                    if ('zoom' in tree.style) tree.style.zoom = '';
                    tree.style.transform = '';
                    tree.style.transformOrigin = '';
                    tree.style.removeProperty('--book-print-font-size');
                    tree.style.removeProperty('--book-print-stroke-width');
                }
                if (container) {
                    container.style.height = '';
                    container.style.overflow = '';
                }
            });

            showActiveSheetOnly();
            layoutActiveSheet();
            centerActiveSheetRoot();
        }

        function printBookSheets() {
            prepareBookPrintScale();
            setTimeout(() => {
                window.print();
            }, 120);
        }

        window.addEventListener('beforeprint', prepareBookPrintScale);
        window.addEventListener('afterprint', resetBookPrintScale);

        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
            if (e.key === 'ArrowLeft') prevBookSheet();
            if (e.key === 'ArrowRight') nextBookSheet();
        });

        // Pencarian cepat tokoh ke halaman e-book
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
                    dropdown.innerHTML = '<div class="p-3 text-gray-500 text-center">Tokoh tidak ditemukan di buku.</div>';
                    dropdown.classList.remove('hidden');
                    return;
                }

                dropdown.innerHTML = '';
                matches.forEach((m) => {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'w-full text-left px-3 py-2 hover:bg-gray-50 flex items-center justify-between gap-2 cursor-pointer';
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

        // Drag-to-scroll & Ctrl+Scroll Zoom untuk tiap container (identik dengan halaman Trah)
        document.querySelectorAll('.trah-container').forEach((container) => {
            let isDown = false;
            let startX, scrollLeft;
            let hasDragged = false;

            container.addEventListener('mousedown', (e) => {
                if (e.target.closest('button')) return;
                isDown = true;
                hasDragged = false;
                container.classList.add('is-grabbing');
                startX = e.pageX - container.offsetLeft;
                scrollLeft = container.scrollLeft;
            });

            window.addEventListener('mouseup', () => {
                if (isDown) {
                    isDown = false;
                    container.classList.remove('is-grabbing');
                }
            });

            container.addEventListener('mousemove', (e) => {
                if (!isDown) return;
                e.preventDefault();
                const x = e.pageX - container.offsetLeft;
                const walk = (x - startX) * 1.3;
                if (Math.abs(walk) > 4) hasDragged = true;
                container.scrollLeft = scrollLeft - walk;
            });

            container.addEventListener('click', (e) => {
                if (hasDragged && e.target.closest('a')) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);

            container.addEventListener('wheel', (e) => {
                if (e.ctrlKey) {
                    e.preventDefault();
                    zoomBookTree(e.deltaY < 0 ? 0.08 : -0.08);
                }
            }, { passive: false });
        });

        function initBookPage() {
            showActiveSheetOnly();
            layoutActiveSheet();
        }

        window.addEventListener('DOMContentLoaded', initBookPage);
        window.addEventListener('load', initBookPage);
        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(initBookPage);
        }
        window.addEventListener('resize', () => {
            if (autoFitActive) fitBookTreeToScreen();
        });
    </script>
</body>
</html>
