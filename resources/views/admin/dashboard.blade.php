<x-app-layout>
    @slot('page-title') Dashboard Utama @endslot

    @php
        $totalPeople = \App\Models\Person::count();
        $maleCount = \App\Models\Person::where('jenis_kelamin', 'L')->count();
        $femaleCount = \App\Models\Person::where('jenis_kelamin', 'P')->count();
        $latestMembers = \App\Models\Person::with(['father', 'mother'])
            ->latest()
            ->orderByDesc('id')
            ->take(15)
            ->get();
        if ($latestMembers->isNotEmpty()) {
            $latestMembers->first()->has_duplicate_name;
        }
    @endphp

    <div class="space-y-4 sm:space-y-6">
        <!-- Bilah Kembali & Tombol Aksi Cepat Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 mb-1">
            <a href="{{ route('home') }}" class="group inline-flex items-center gap-2 px-3 py-1.5 rounded-lg text-xs font-bold text-white bg-primary hover:bg-secondary shadow-xs active:scale-95 transition-all self-start">
                <span class="w-5 h-5 rounded-md bg-white/15 flex items-center justify-center text-white group-hover:-translate-x-0.5 transition-transform">
                    <i class="bi bi-chevron-left text-[12px] leading-none"></i>
                </span>
                <span>Kembali ke Beranda Situs</span>
            </a>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.people.create') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[38px] bg-secondary hover:bg-primary text-white rounded-lg text-xs font-bold shadow-xs active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[16px]">person_add</span>
                    <span>Tambah Tokoh</span>
                </a>
                <a href="{{ route('admin.people.index') }}" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[38px] bg-white border border-outline-variant text-primary hover:bg-surface-container-low rounded-lg text-xs font-bold shadow-xs active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[16px]">groups</span>
                    <span>Data Anggota</span>
                </a>
                <a href="{{ route('book.index') }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 min-h-[38px] bg-white border border-outline-variant text-primary hover:bg-surface-container-low rounded-lg text-xs font-bold shadow-xs active:scale-95 transition-all">
                    <span class="material-symbols-outlined text-[16px]">menu_book</span>
                    <span>Buku Silsilah</span>
                </a>
            </div>
        </div>
        <div class="bento-card bg-gradient-to-r from-surface-container-lowest to-surface-container-low p-4 sm:p-6 md:p-8 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 md:gap-6 border-l-4 border-primary">
            <div class="space-y-1.5 sm:space-y-2">
                <h2 class="font-headline-md text-xl sm:text-2xl font-black text-primary">Selamat Datang, {{ auth()->user()->name }}!</h2>
                <p class="font-body-md text-xs sm:text-sm text-on-surface-variant max-w-2xl leading-relaxed">
                    Panel kendali Silsilah Raja siap digunakan. Anda memiliki hak akses sebagai <span class="bg-primary-fixed text-on-primary-fixed px-2 py-0.5 rounded-md font-semibold text-xs">{{ auth()->user()?->role === 'superadmin' ? 'Superadmin' : 'Admin' }}</span> untuk memperbarui silsilah kerajaan.
                </p>
            </div>
            <div class="hidden md:block bg-surface-container-high p-4 rounded-2xl border border-outline-variant/30 text-primary/40 shadow-inner shrink-0">
                <span class="material-symbols-outlined text-[44px] block">admin_panel_settings</span>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 sm:gap-5">
            <div class="bento-card p-4 sm:p-5 bg-surface-container-lowest border-t-4 border-primary flex flex-col justify-between group hover:border-primary-variant transition-all">
                <div class="flex justify-between items-start gap-2">
                    <div class="space-y-1">
                        <span class="font-label-md text-[11px] sm:text-xs font-bold text-outline uppercase tracking-wider block">Total Anggota Silsilah</span>
                        <h2 class="font-headline-lg text-3xl sm:text-4xl font-black text-primary tracking-tight group-hover:scale-105 transition-transform origin-left">{{ $totalPeople }}</h2>
                    </div>
                    <div class="bg-primary/10 text-primary p-3 rounded-xl shrink-0">
                        <span class="material-symbols-outlined text-[24px] sm:text-[28px] block">schema</span>
                    </div>
                </div>
                <div class="mt-4 pt-2.5 border-t border-outline-variant/30 flex items-center gap-1.5 text-xs text-on-surface-variant font-medium">
                    <span class="material-symbols-outlined text-[14px]">database</span> Semua tokoh terdaftar di database
                </div>
            </div>

            <div class="bento-card p-4 sm:p-5 bg-surface-container-lowest border-t-4 border-secondary flex flex-col justify-between group hover:border-secondary-variant transition-all">
                <div class="flex justify-between items-start gap-2">
                    <div class="space-y-1">
                        <span class="font-label-md text-[11px] sm:text-xs font-bold text-outline uppercase tracking-wider flex items-center gap-1"><i class="bi bi-gender-male text-secondary"></i> Tokoh Laki-Laki</span>
                        <h2 class="font-headline-lg text-3xl sm:text-4xl font-black text-secondary tracking-tight group-hover:scale-105 transition-transform origin-left">{{ $maleCount }}</h2>
                    </div>
                    <div class="bg-secondary/10 text-secondary p-3 rounded-xl shrink-0">
                        <i class="bi bi-gender-male text-[24px] sm:text-[28px] block"></i>
                    </div>
                </div>
                <div class="mt-4 pt-2.5 border-t border-outline-variant/30 flex items-center gap-1.5 text-xs text-on-surface-variant font-medium">
                    <span class="material-symbols-outlined text-[14px]">shield</span> Garis utama pemegang takhta keturunan
                </div>
            </div>

            <div class="bento-card p-4 sm:p-5 bg-surface-container-lowest border-t-4 border-error flex flex-col justify-between group hover:border-error-variant transition-all sm:col-span-2 lg:col-span-1">
                <div class="flex justify-between items-start gap-2">
                    <div class="space-y-1">
                        <span class="font-label-md text-[11px] sm:text-xs font-bold text-outline uppercase tracking-wider flex items-center gap-1"><i class="bi bi-gender-female text-error"></i> Tokoh Perempuan</span>
                        <h2 class="font-headline-lg text-3xl sm:text-4xl font-black text-error tracking-tight group-hover:scale-105 transition-transform origin-left">{{ $femaleCount }}</h2>
                    </div>
                    <div class="bg-error/10 text-error p-3 rounded-xl shrink-0">
                        <i class="bi bi-gender-female text-[24px] sm:text-[28px] block"></i>
                    </div>
                </div>
                <div class="mt-4 pt-2.5 border-t border-outline-variant/30 flex items-center gap-1.5 text-xs text-on-surface-variant font-medium">
                    <span class="material-symbols-outlined text-[14px]">family_history</span> Putri, permaisuri, dan selir kerajaan
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 sm:gap-6">
            <div class="bento-card p-4 sm:p-6 bg-surface-container-lowest flex flex-col justify-between space-y-4">
                <div class="space-y-1.5">
                    <h5 class="font-title-lg text-sm sm:text-base font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary text-[20px]">bolt</span> Akses Cepat Pengelolaan
                    </h5>
                    <p class="font-body-md text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        Tombol tindakan cepat untuk mengelola data anggota, memantau buku silsilah, serta membuka pengaturan panel.
                    </p>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                    <a href="{{ route('admin.people.create') }}"
                       class="min-h-[42px] px-3.5 py-2.5 bg-primary text-white hover:bg-secondary active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 shadow-sm transition-all text-center">
                        <span class="material-symbols-outlined text-[18px]">person_add</span>
                        <span>Tambah Tokoh Baru</span>
                    </a>
                    <a href="{{ route('admin.people.index') }}"
                       class="min-h-[42px] px-3.5 py-2.5 bg-secondary text-white hover:bg-primary active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 shadow-sm transition-all text-center">
                        <span class="material-symbols-outlined text-[18px]">groups</span>
                        <span>Semua Data Anggota</span>
                    </a>
                    <a href="{{ route('book.index') }}" target="_blank"
                       class="min-h-[42px] px-3.5 py-2.5 bg-surface-bright border border-outline-variant text-primary hover:bg-surface-container-low active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 transition-all text-center">
                        <span class="material-symbols-outlined text-[18px] text-secondary">menu_book</span>
                        <span>Pratinjau Buku Silsilah</span>
                    </a>
                    <a href="{{ route('relation.index') }}" target="_blank"
                       class="min-h-[42px] px-3.5 py-2.5 bg-surface-bright border border-outline-variant text-primary hover:bg-surface-container-low active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 transition-all text-center">
                        <span class="material-symbols-outlined text-[18px] text-secondary">device_hub</span>
                        <span>Cek Relasi Silsilah</span>
                    </a>
                    <a href="{{ route('admin.settings.index') }}"
                       class="min-h-[42px] px-3.5 py-2.5 bg-surface-bright border border-outline-variant text-primary hover:bg-surface-container-low active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 transition-all text-center {{ auth()->check() && auth()->user()->role === 'superadmin' ? '' : 'sm:col-span-2' }}">
                        <span class="material-symbols-outlined text-[18px] text-secondary">settings</span>
                        <span>Pengaturan Aplikasi</span>
                    </a>
                    @if(auth()->check() && auth()->user()->role === 'superadmin')
                    <a href="{{ route('admin.users.index') }}"
                       class="min-h-[42px] px-3.5 py-2.5 bg-surface-bright border border-outline-variant text-primary hover:bg-surface-container-low active:scale-[0.98] rounded-xl font-label-md text-xs font-bold flex items-center justify-center gap-2 transition-all text-center">
                        <span class="material-symbols-outlined text-[18px] text-secondary">manage_accounts</span>
                        <span>Kelola Pengguna</span>
                    </a>
                    @endif
                </div>
            </div>

            <div class="bento-card p-4 sm:p-6 bg-surface-container-lowest space-y-3.5 border border-outline-variant/40">
                <div class="space-y-1.5">
                    <h5 class="font-title-lg text-sm sm:text-base font-bold text-primary flex items-center gap-2">
                        <span class="material-symbols-outlined text-secondary text-[20px]">swap_vert</span> Panduan Alur Input Data (Dua Arah)
                    </h5>
                    <p class="font-body-md text-xs sm:text-sm text-on-surface-variant">
                        Sistem mendukung penambahan data silsilah secara fleksibel baik dari atas ke bawah maupun dari bawah ke atas:
                    </p>
                </div>
                <div class="bg-surface-container-low p-3.5 sm:p-4 rounded-xl border border-outline-variant/60 space-y-3">
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-md bg-primary text-white font-bold flex items-center justify-center text-[10px] shrink-0 mt-0.5">
                            <i class="bi bi-chevron-down text-[11px] leading-none"></i>
                        </span>
                        <div class="text-xs text-on-surface-variant leading-relaxed">
                            <strong class="text-primary block font-bold">1. Dari Leluhur Utama ke Bawah (Top-Down)</strong>
                            Input data leluhur/raja tetua terlebih dahulu, lalu saat menambahkan anak keturunannya, tautkan ke <em>Ayah/Ibu Kandung</em> yang sah.
                        </div>
                    </div>
                    <div class="h-px bg-outline-variant/40"></div>
                    <div class="flex items-start gap-2.5">
                        <span class="w-5 h-5 rounded-md bg-secondary text-white font-bold flex items-center justify-center text-[10px] shrink-0 mt-0.5">
                            <i class="bi bi-chevron-up text-[11px] leading-none"></i>
                        </span>
                        <div class="text-xs text-on-surface-variant leading-relaxed">
                            <strong class="text-secondary block font-bold">2. Dari Generasi Terakhir ke Atas (Bottom-Up)</strong>
                            Input anggota generasi muda/terakhir terlebih dahulu, lalu saat menambah orang tua/leluhur ke atas, pilih anak-anak yang sudah ada di bagian <em>Pilih Anak</em>. Tokoh baru otomatis menjadi Ayah/Ibu bagi anak tersebut.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Daftar 15 Anggota Terbaru dari Halaman Data Anggota -->
        <div class="bento-card overflow-hidden">
            <div class="px-4 sm:px-6 py-3.5 border-b border-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 bg-surface-container-low">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-secondary text-[20px]">groups</span>
                    <h3 class="font-title-lg text-sm sm:text-base font-bold text-primary">
                        15 Anggota Terbaru
                    </h3>
                    <span class="text-xs font-mono text-on-surface-variant">({{ $latestMembers->count() }} / {{ $totalPeople }})</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('admin.people.create') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-primary hover:bg-secondary text-white rounded-lg text-xs font-bold transition-all">
                        <span class="material-symbols-outlined text-[15px]">person_add</span>
                        <span>Tambah Tokoh</span>
                    </a>
                    <a href="{{ route('admin.people.index') }}" class="inline-flex items-center gap-1 px-3 py-1.5 bg-white border border-outline-variant hover:bg-surface-container text-primary rounded-lg text-xs font-bold transition-all">
                        <span>Semua Data Anggota</span>
                        <i class="bi bi-chevron-right text-[11px] leading-none"></i>
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto custom-scrollbar">
                <table class="w-full text-left font-data-table text-sm min-w-[740px]">
                    <thead class="bg-primary-container/10 text-primary border-b border-outline-variant text-[11px] sm:text-xs font-bold uppercase tracking-wider">
                        <tr>
                            <th class="px-4 sm:px-6 py-3">Nama Tokoh</th>
                            <th class="px-4 sm:px-6 py-3">Jenis Kelamin</th>
                            <th class="px-4 sm:px-6 py-3">Hubungan Orang Tua</th>
                            <th class="px-4 sm:px-6 py-3 text-center">Status</th>
                            <th class="px-4 sm:px-6 py-3 text-right">Aksi Cepat</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-outline-variant/30 text-xs">
                        @forelse($latestMembers as $person)
                            <tr class="hover:bg-primary-container/5 transition-colors group">
                                <td class="px-4 sm:px-6 py-3">
                                    <div class="flex items-center gap-2.5">
                                        <div class="w-8 h-8 rounded-lg bg-primary-fixed text-primary flex items-center justify-center font-bold uppercase shrink-0">
                                            {{ Str::substr($person->nama_lengkap, 0, 1) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5 flex-wrap">
                                                <span class="font-semibold text-on-surface text-xs sm:text-sm">{{ $person->nama_lengkap }}</span>
                                                @if($person->has_duplicate_name && $person->nasab)
                                                    <span class="text-[11px] font-bold text-primary bg-primary/10 px-2 py-0.5 rounded-md border border-primary/20">
                                                        {{ $person->nasab }}
                                                    </span>
                                                @elseif(!empty($person->gelar_pembeda))
                                                    <span class="text-[11px] font-bold text-primary bg-primary/10 px-2 py-0.5 rounded-md border border-primary/20">
                                                        {{ $person->gelar_pembeda }}
                                                    </span>
                                                @endif
                                            </div>
                                            <span class="text-[10px] text-outline block mt-0.5 font-mono">
                                                ID: #{{ $person->id }} &bull; {{ $person->created_at ? $person->created_at->diffForHumans() : 'Baru tercatat' }}
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-3 whitespace-nowrap">
                                    @if($person->jenis_kelamin === 'L')
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-secondary-fixed text-on-secondary-fixed rounded-full font-bold text-[10px]">
                                            <i class="bi bi-gender-male"></i>
                                            <span>LAKI-LAKI</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 bg-error-container text-on-error-container rounded-full font-bold text-[10px]">
                                            <i class="bi bi-gender-female"></i>
                                            <span>PEREMPUAN</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3 text-on-surface-variant">
                                    <div class="space-y-0.5 text-xs">
                                        <div><span class="text-outline font-bold">Ayah:</span> {{ $person->father ? $person->father->nama_lengkap : '-' }}</div>
                                        <div><span class="text-outline font-bold">Ibu:</span> {{ $person->mother ? $person->mother->nama_lengkap : ($person->nama_ibu_non_raja ?: '-') }}</div>
                                    </div>
                                </td>
                                <td class="px-4 sm:px-6 py-3 text-center whitespace-nowrap">
                                    @if(!$person->father_id && !$person->mother_id)
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-tertiary-fixed text-on-tertiary-fixed rounded-full text-[10px] font-black tracking-wider">
                                            <span class="material-symbols-outlined text-[12px]">crown</span>
                                            <span>LELUHUR PUNCAK</span>
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 bg-surface-container-highest text-on-surface-variant rounded-full text-[10px] font-medium">
                                            <i class="bi bi-link-45deg text-xs"></i>
                                            <span>KETURUNAN</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 sm:px-6 py-3 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1 opacity-100 sm:opacity-85 sm:group-hover:opacity-100 transition-opacity">
                                        <a href="{{ route('admin.people.create', ['as_parent_of' => $person->id]) }}" class="p-1.5 hover:bg-secondary/15 text-secondary rounded-lg transition-colors" title="Tambah Orang Tua / Leluhur ke Atas">
                                            <i class="bi bi-chevron-up text-[15px] block leading-none"></i>
                                        </a>
                                        <a href="{{ route('admin.people.create', ['as_child_of' => $person->id]) }}" class="p-1.5 hover:bg-primary/15 text-primary rounded-lg transition-colors" title="Tambah Keturunan / Anak ke Bawah">
                                            <i class="bi bi-chevron-down text-[15px] block leading-none"></i>
                                        </a>
                                        <a href="{{ route('person.trah', $person->id) }}" target="_blank" class="p-1.5 hover:bg-secondary/15 text-secondary rounded-lg transition-colors" title="Lihat Bagan Trah">
                                            <span class="material-symbols-outlined text-[18px] block">account_tree</span>
                                        </a>
                                        <a href="{{ route('admin.people.edit', $person->id) }}" class="p-1.5 hover:bg-primary-fixed text-primary rounded-lg transition-colors" title="Edit Data">
                                            <span class="material-symbols-outlined text-[18px] block">edit_square</span>
                                        </a>
                                        <form action="{{ route('admin.people.destroy', $person->id) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data ini?')" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="p-1.5 hover:bg-error-container text-error rounded-lg transition-colors cursor-pointer" title="Hapus Data">
                                                <span class="material-symbols-outlined text-[18px] block">delete</span>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-10 text-center text-on-surface-variant">
                                    <span class="material-symbols-outlined text-2xl block text-outline mb-1">groups</span>
                                    Belum ada data anggota yang tercatat.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-4 sm:px-6 py-3 border-t border-outline-variant bg-surface-container-low flex flex-col sm:flex-row items-center justify-between gap-2 text-xs">
                <p class="font-label-md text-on-surface-variant">
                    Menampilkan {{ $latestMembers->count() }} anggota terbaru dari halaman Data Anggota
                </p>
                <a href="{{ route('admin.people.index') }}" class="text-xs text-secondary hover:underline font-bold inline-flex items-center gap-1">
                    <span>Kelola Seluruh Data Anggota</span>
                    <i class="bi bi-chevron-right text-[12px] leading-none"></i>
                </a>
            </div>
        </div>

        @if(auth()->check() && auth()->user()->role === 'superadmin')
        @php
            $recentLogs = \App\Models\ActivityLog::latest()->take(5)->get();
        @endphp
        <div class="bento-card overflow-hidden">
            <div class="px-4 sm:px-6 py-3 sm:py-3.5 border-b border-outline-variant flex flex-col sm:flex-row sm:items-center justify-between gap-2 bg-surface-container-low">
                <h3 class="font-title-lg text-xs sm:text-sm font-bold text-primary flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-secondary text-[18px]">history</span>
                    Aktivitas Sistem Terbaru
                </h3>
                <a href="{{ route('admin.logs.index') }}" class="text-xs text-secondary hover:underline font-bold flex items-center gap-1">
                    Lihat Semua Log <i class="bi bi-chevron-right text-[12px] leading-none"></i>
                </a>
            </div>
            <div class="divide-y divide-outline-variant/30 text-xs">
                @forelse($recentLogs as $log)
                <div class="p-3 sm:p-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 sm:gap-3 hover:bg-surface-container-low/50 transition-colors">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-full bg-primary-container text-on-primary-container flex items-center justify-center font-bold text-xs shrink-0">
                            {{ Str::substr($log->user_name ?? 'A', 0, 1) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-bold text-primary text-xs">{{ $log->user_name }}</span>
                                <span class="px-1.5 py-0.2 text-[9px] font-bold rounded uppercase
                                    {{ $log->user_role === 'superadmin' ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-blue-50 text-blue-700 border border-blue-200' }}">
                                    {{ $log->user_role }}
                                </span>
                                <span class="px-1.5 py-0.2 text-[9px] font-extrabold rounded bg-gray-100 text-gray-700">
                                    {{ $log->action }}
                                </span>
                            </div>
                            <p class="text-on-surface-variant text-[11px] mt-0.5 truncate max-w-sm sm:max-w-md">{{ $log->description }}</p>
                        </div>
                    </div>
                    <div class="text-right text-[11px] text-gray-400 whitespace-nowrap self-end sm:self-center shrink-0">
                        <span class="flex items-center gap-1">
                            <span class="material-symbols-outlined text-[13px]">schedule</span>
                            {{ $log->created_at->diffForHumans() }}
                        </span>
                    </div>
                </div>
                @empty
                <div class="p-6 text-center text-gray-400 text-xs">
                    Belum ada riwayat aktivitas tercatat.
                </div>
                @endforelse
            </div>
        </div>
        @endif
    </div>
</x-app-layout>