<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pengajuan Cuti - {{ $name ?? 'Siti' }} - WorkLeave</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat+Alternates:wght@600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Poppins', sans-serif; background-color: #FFFFFF !important; } 
        .brand-font { font-family: 'Montserrat Alternates', sans-serif; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    {{-- Tailwind CDN fallback jika Vite belum dikompilasi --}}
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        /* Saat dimuat dalam iframe modal, hilangkan min-height agar tidak overflow */
        body.in-modal { background: #ffffff !important; }
        body.in-modal #mainContentWrapper { min-height: unset; }
    </style>
</head>
<body class="bg-[#FFFFFF] text-[#2D2D2D] min-h-screen flex antialiased" id="historyBody">

    <script>
        // Deteksi apakah page ini dimuat dalam iframe modal
        try {
            if (window.self !== window.top) {
                document.getElementById('historyBody').classList.add('in-modal');
            }
        } catch (e) { /* cross-origin guard */ }
    </script>

    <!-- MAIN CONTENT WRAPPER -->
    <div id="mainContentWrapper" class="flex-1 flex flex-col bg-[#FFFFFF] min-h-screen min-w-0 transition-all duration-300">
        <main class="p-6 lg:p-8 bg-[#FFFFFF] flex-1">
            <div class="space-y-6 max-w-7xl mx-auto bg-[#FFFFFF]">
                
                <!-- TOP HEADER BAR: JUDUL & TOMBOL AKSI -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-2 border-b border-gray-100">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h1 class="text-xl sm:text-2xl font-bold text-[#2D2D2D] tracking-tight">
                                Riwayat Cuti: {{ $name ?? 'Pegawai' }}
                            </h1>
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-[#10B981] border border-emerald-200">
                                {{ count($records ?? []) }} Pengajuan
                            </span>
                        </div>
                        <p class="text-xs text-[#8C8C8C] mt-1">
                            Catatan riwayat kapan cuti diajukan, hari cuti yang diambil, dan status persetujuan
                        </p>
                    </div>

                    <!-- Tombol Tahun, Download Riwayat & Tombol Tutup -->
                    <div class="flex flex-wrap items-center gap-2.5 self-start sm:self-center shrink-0">
                        <!-- Tahun {{ $currentYear ?? date('Y') }} -->
                        <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#EFF6FF] border border-blue-100 text-xs font-semibold text-[#2563EB]">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5 text-[#2563EB]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                            </svg>
                            <span>Tahun {{ $currentYear ?? date('Y') }}</span>
                        </div>

                        @if(!empty($employee))
                            <a href="{{ route('admin.employee.export', $employee->id, false) }}"
                               download
                               class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#FFF5F6] hover:bg-[#C12132] text-[#C12132] hover:text-white border border-red-100 text-xs font-semibold transition-colors shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                </svg>
                                <span>Download Riwayat {{ $currentYear ?? date('Y') }}</span>
                            </a>
                        @endif

                        <!-- Tombol Tutup (Kembali ke Dashboard) -->
                        @if(request()->boolean('modal'))
                            <button type="button"
                                    onclick="window.parent.postMessage('workleave:close-riwayat', window.location.origin)"
                                    class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-[#5D5D5D] hover:text-[#2D2D2D] transition-colors cursor-pointer shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>Tutup</span>
                            </button>
                        @else
                            <a href="{{ url('/admin/dashboard') }}"
                               class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-[#5D5D5D] hover:text-[#2D2D2D] transition-colors shadow-2xs">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                                <span>Tutup</span>
                            </a>
                        @endif
                    </div>
                </div>

                <!-- RINCIAN KUOTA PER JENIS CUTI (JATAH, TERPAKAI & SISA) -->
                @php
                    $showMaternityCard = (bool) ($quota['has_maternity'] ?? false);
                @endphp
                <div class="grid grid-cols-1 {{ $showMaternityCard ? 'md:grid-cols-3' : 'md:grid-cols-2' }} gap-4">
                    <!-- Cuti Tahunan -->
                    <div class="rounded-2xl p-4 bg-[#F4F8FF] border border-blue-100/80 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#1D4ED8]">Cuti Tahunan</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white text-blue-700 border border-blue-100">
                                Jatah: {{ $quota['annual_initial'] ?? 12 }} hari
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-blue-100/70 text-xs">
                            <div>
                                <span class="text-[11px] text-[#5D5D5D] block">Terpakai</span>
                                <span class="font-bold text-[#2D2D2D] text-sm">{{ $quota['annual_used'] ?? 0 }} hari</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-[#5D5D5D] block">Sisa Kuota</span>
                                <span class="font-bold text-sm {{ ($quota['annual_remaining'] ?? 12) === 0 ? 'text-[#DC2626]' : 'text-[#2563EB]' }}">
                                    {{ $quota['annual_remaining'] ?? 12 }} hari
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Cuti Sakit -->
                    <div class="rounded-2xl p-4 bg-[#F1FBF6] border border-emerald-100/80 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#047857]">Cuti Sakit</span>
                            <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white text-emerald-700 border border-emerald-100">
                                Jatah: {{ $quota['sick_initial'] ?? 7 }} hari
                            </span>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-1 border-t border-emerald-100/70 text-xs">
                            <div>
                                <span class="text-[11px] text-[#5D5D5D] block">Terpakai</span>
                                <span class="font-bold text-[#2D2D2D] text-sm">{{ $quota['sick_used'] ?? 0 }} hari</span>
                            </div>
                            <div class="text-right">
                                <span class="text-[11px] text-[#5D5D5D] block">Sisa Kuota</span>
                                <span class="font-bold text-sm {{ ($quota['sick_remaining'] ?? 7) === 0 ? 'text-[#DC2626]' : 'text-[#059669]' }}">
                                    {{ $quota['sick_remaining'] ?? 7 }} hari
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Cuti Bersalin (Hanya tampil jika pegawai mengajukan/mengambil cuti bersalin) -->
                    @if($showMaternityCard)
                        <div class="rounded-2xl p-4 bg-[#FFF9EE] border border-amber-100/80 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-[#B45309]">Cuti Bersalin</span>
                                <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md bg-white text-amber-700 border border-amber-100">
                                    Jatah: {{ $quota['maternity_initial'] ?? 90 }} hari
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 pt-1 border-t border-amber-100/70 text-xs">
                                <div>
                                    <span class="text-[11px] text-[#5D5D5D] block">Terpakai</span>
                                    <span class="font-bold text-[#2D2D2D] text-sm">{{ $quota['maternity_used'] ?? 0 }} hari</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-[11px] text-[#5D5D5D] block">Sisa Kuota</span>
                                    <span class="font-bold text-sm {{ ($quota['maternity_remaining'] ?? 90) === 0 ? 'text-[#DC2626]' : 'text-[#B45309]' }}">
                                        {{ $quota['maternity_remaining'] ?? 90 }} hari
                                    </span>
                                    @if(($quota['maternity_remaining'] ?? 90) === 0 && !empty($quota['maternity_reset_date']))
                                        <span class="text-[10px] text-[#DC2626] block">Reset otomatis: {{ $quota['maternity_reset_date'] }}</span>
                                    @elseif(($quota['maternity_used'] ?? 0) > 0)
                                        <span class="text-[10px] text-[#059669] block">Kuota telah direset (90 hari)</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>

                @if(request('approved'))
                <!-- Banner Konfirmasi Berhasil Disetujui -->
                <div id="approvedAlert" class="p-3.5 rounded-2xl bg-[#E6F8F0] border border-emerald-200 text-emerald-900 flex items-center justify-between text-xs font-medium shadow-xs">
                    <div class="flex items-center gap-2.5">
                        <div class="w-6 h-6 rounded-full bg-emerald-100 flex items-center justify-center text-[#10B981] shrink-0">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                            </svg>
                        </div>
                        <div>
                            <span class="font-bold text-[#10B981]">Pengajuan Berhasil Disetujui!</span>
                            <span class="text-[#2D2D2D] ml-1">Pengajuan cuti {{ $name ?? 'pegawai' }} telah masuk dan dicatat di tabel riwayat.</span>
                        </div>
                    </div>
                    <button type="button" onclick="document.getElementById('approvedAlert').remove()" class="text-gray-400 hover:text-gray-600 p-1 cursor-pointer text-sm font-bold">
                        ✕
                    </button>
                </div>
                @endif

                <!-- TABEL RIWAYAT PENGAJUAN CUTI LENGKAP -->
                @include('admin.employee.table')

            </div>
        </main>
    </div>

</body>
</html>
