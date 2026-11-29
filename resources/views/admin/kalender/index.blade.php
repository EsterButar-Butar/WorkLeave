<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kalender Cuti - WorkLeave</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Google Fonts -->
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat+Alternates:wght@600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #FFFFFF !important;
        }

        .brand-font {
            font-family: 'Montserrat Alternates', sans-serif;
        }
    </style>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'wl-red-dark': '#9B0010',
                        'wl-red-light': '#FA232B',
                        'wl-black': '#2D2D2D',
                        'wl-grey-dark': '#5D5D5D',
                        'wl-grey-light': '#B2B3B8',
                        'wl-white': '#FFFFFF',
                        'wl-sidebar-bg': '#FFFBFB'
                    }
                }
            }
        }
    </script>
    <!-- Alpine.js untuk Dropdown Profil & Logout -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-[#FFFFFF] text-[#2D2D2D] min-h-screen flex antialiased">

    <!-- Sidebar Admin Kalender -->
    @include('admin.sidebar-kalender')

    <!-- Main Content Wrapper -->
    <div id="mainContentWrapper"
        class="flex-1 flex flex-col pl-72 bg-[#FFFFFF] min-h-screen min-w-0 transition-all duration-300">
        <main class="p-8 lg:p-10 bg-[#FFFFFF] flex-1">
            <div class="space-y-5 max-w-6xl mx-auto bg-[#FFFFFF]">

                <!-- Header Title & Profile Dropdown -->
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-extrabold text-[#2D2D2D] tracking-tight brand-font italic">Kalender Cuti
                        </h1>

                        <!-- Tab Navigation Switcher -->
                        <div class="flex items-center gap-6 mt-3">
                            <a href="{{ url('/admin/kalender') }}"
                                class="pb-2 text-sm font-semibold {{ request()->is('admin/kalender') && !request()->is('admin/kalender/panduan') ? 'text-[#C12132] border-b-2 border-[#C12132]' : 'text-[#5D5D5D] hover:text-[#C12132]' }} transition-all">
                                Edit Kalender Cuti
                            </a>
                            <a href="{{ url('/admin/kalender/panduan') }}"
                                class="pb-2 text-sm font-medium {{ request()->is('admin/kalender/panduan') ? 'text-[#C12132] border-b-2 border-[#C12132] font-semibold' : 'text-[#5D5D5D] hover:text-[#C12132]' }} transition-all">
                                Panduan Update
                            </a>
                        </div>
                    </div>

                    <!-- Profil Admin Button & Dropdown Logout -->
                    <div class="relative shrink-0" x-data="{ openDropdown: false }">
                        <button @click="openDropdown = !openDropdown" type="button"
                            class="relative w-11 h-11 bg-white border border-gray-100 shadow-sm text-gray-500 hover:bg-gray-50 rounded-2xl transition-colors cursor-pointer focus:outline-none flex items-center justify-center"
                            title="Menu Profil Admin">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                        </button>

                        <!-- Menu Dropdown Logout -->
                        <div x-show="openDropdown" @click.away="openDropdown = false"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-44 bg-white rounded-2xl shadow-[0_10px_30px_rgba(0,0,0,0.1)] border border-gray-100 py-2 z-50 hidden"
                            :class="{ 'hidden': !openDropdown }">

                            <div class="px-4 py-2 border-b border-gray-100 mb-1">
                                <div class="text-xs font-semibold text-[#2D2D2D] leading-tight">{{ Auth::user()->name ?? 'Admin' }}</div>
                                <div class="text-[10px] text-gray-400 leading-tight mt-0.5">Administrator</div>
                            </div>

                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit"
                                    class="w-full flex items-center gap-2.5 px-4 py-2 text-xs font-semibold text-[#C12132] hover:bg-red-50/60 transition-colors cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                        stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                                    </svg>
                                    <span>Logout</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Container Utama -->
                <div class="bg-[#FFF5F6]/60 rounded-3xl p-6 lg:p-8 border border-red-100/40 space-y-5">

                    <div>
                        <h2 class="text-xl font-bold text-[#2D2D2D]">Update Kalender Cuti</h2>
                        <p class="text-xs text-[#5D5D5D] mt-1">Pilih tanggal dan tambahkan keterangan hari khusus.</p>
                    </div>

                    <!-- Grid: Kalender + Edit Panel -->
                    <div class="flex gap-6 items-start">

                        <!-- Kalender -->
                        <div
                            class="flex-1 bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)]">

                            <!-- Header Bulan -->
                            <div class="flex items-center justify-between mb-4">
                                <h3 id="calMonthTitle" class="text-base font-bold text-[#2D2D2D]">{{ \Carbon\Carbon::now()->translatedFormat('F Y') }}</h3>
                                <div class="flex items-center gap-1">
                                    <button id="calPrev" type="button"
                                        class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-500 hover:text-[#C12132] hover:border-[#C12132] transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M15.75 19.5 8.25 12l7.5-7.5" />
                                        </svg>
                                    </button>
                                    <button id="calNext" type="button"
                                        class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-500 hover:text-[#C12132] hover:border-[#C12132] transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                            viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Hari Header -->
                            <div class="grid grid-cols-7 text-center mb-2">
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Sen</div>
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Sel</div>
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Rab</div>
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Kam</div>
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Jum</div>
                                <div class="text-xs font-semibold text-[#5D5D5D] py-2">Sab</div>
                                <div class="text-xs font-semibold text-[#C12132] py-2">Min</div>
                            </div>

                            <!-- Grid Tanggal -->
                            <div id="calendarDaysGrid" class="grid grid-cols-7 text-center text-sm">
                                <!-- Render otomatis via JavaScript -->
                            </div>

                            <!-- Legend (Sama Persis dengan Halaman Mitra) -->
                            <div class="flex flex-wrap items-center gap-4 mt-4 pt-3 border-t border-gray-100 text-[11px] text-[#5D5D5D]">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#C12132] inline-block"></span>
                                    <span>Libur Nasional</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#BE123C] inline-block"></span>
                                    <span>Cuti Bersama</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block"></span>
                                    <span>Sabtu</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block"></span>
                                    <span>Minggu</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600 inline-block"></span>
                                    <span>Hari Ini</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Edit Tanggal (Kanan) -->
                        <div class="w-72 shrink-0">

                            <!-- State: Belum ada tanggal dipilih -->
                            <div id="editPanelEmpty"
                                class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)]">
                                <h3 class="text-base font-bold text-[#2D2D2D]">Edit kalender cuti</h3>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Pilih salah satu tanggal pada kalender untuk melihat atau mengedit keterangan hari khusus.</p>
                                <button
                                    onclick="handleSelectToday()"
                                    class="w-full mt-4 flex items-center justify-center gap-2 px-4 py-2.5 bg-[#C12132] hover:bg-[#9B0010] active:scale-[0.99] text-white font-semibold rounded-xl shadow-[0_4px_15px_rgba(193,33,50,0.25)] transition-all text-xs cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>Pilih Tanggal Hari Ini</span>
                                </button>
                            </div>

                            <!-- State: Detail Hari Libur (Setelah disimpan atau saat klik hari libur) -->
                            <div id="editPanelDetail"
                                class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)] hidden space-y-4">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 class="text-base font-bold text-[#2D2D2D]">Detail Hari Libur</h3>
                                        <p class="text-[11px] text-[#5D5D5D] mt-0.5">Informasi acuan libur kalender.</p>
                                    </div>
                                    <button onclick="handleCloseEditPanel()" type="button"
                                        class="w-7 h-7 -mr-1 -mt-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition-all cursor-pointer"
                                        title="Tutup (Esc)">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Tanggal Terpilih -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5 flex items-center justify-between">
                                        <span>Tanggal</span>
                                        <span id="detailSourceBadge" class="text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700">Disesuaikan Admin</span>
                                    </label>
                                    <div id="detailDateDisplay"
                                        class="px-4 py-2.5 bg-[#FFF5F6] border border-red-100 rounded-xl text-sm font-semibold text-[#C12132]">
                                        -
                                    </div>
                                </div>

                                <!-- Jenis Hari -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">Jenis Hari</label>
                                    <div id="detailJenisBadgeContainer">
                                        <span id="detailJenisBadge" class="px-3.5 py-1.5 rounded-xl text-xs font-bold inline-flex items-center gap-1.5">
                                            <!-- Diisi via JS -->
                                        </span>
                                    </div>
                                </div>

                                <!-- Keterangan -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">Keterangan</label>
                                    <div id="detailKeteranganDisplay" class="px-4 py-3 bg-gray-50 border border-gray-200 rounded-xl text-xs font-medium text-[#2D2D2D] leading-relaxed whitespace-pre-wrap min-h-[48px]">
                                        -
                                    </div>
                                </div>

                                <!-- Tombol Aksi: Edit & Hapus -->
                                <div class="pt-2 space-y-2">
                                    <button onclick="handleOpenEditForm()" type="button"
                                        class="w-full py-2.5 bg-[#FFF5F6] hover:bg-[#FDE8EA] active:scale-[0.99] text-[#C12132] border border-red-200 font-semibold rounded-xl transition-all text-xs cursor-pointer flex items-center justify-center gap-2 shadow-xs">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                        </svg>
                                        <span>Edit Keterangan</span>
                                    </button>

                                    <button onclick="handleOpenConfirmDeleteModal()" type="button"
                                        class="w-full py-2.5 bg-red-50 hover:bg-red-100 text-[#C12132] border border-red-200 rounded-xl transition-all text-xs font-semibold cursor-pointer flex items-center justify-center gap-1.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#C12132]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                        <span>Hapus Hari Libur</span>
                                    </button>
                                </div>
                            </div>

                            <!-- State: Form Tambah / Edit Hari Libur (Sesuai Panduan) -->
                            <div id="editPanelForm"
                                class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)] hidden space-y-4">
                                <div class="flex items-start justify-between">
                                    <div>
                                        <h3 id="formPanelTitle" class="text-base font-bold text-[#2D2D2D]">Edit tanggal khusus</h3>
                                        <p class="text-[11px] text-[#5D5D5D] mt-0.5">Penyesuaian acuan cuti pegawai.</p>
                                    </div>
                                    <button onclick="handleCloseEditPanel()" type="button"
                                        class="w-7 h-7 -mr-1 -mt-1 rounded-lg text-gray-400 hover:text-gray-700 hover:bg-gray-100 flex items-center justify-center transition-all cursor-pointer"
                                        title="Tutup (Esc)">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <!-- Langkah 1: Tanggal Terpilih -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5 flex items-center justify-between">
                                        <span>1. Tanggal terpilih</span>
                                        <span id="holidaySourceBadge" class="text-[10px] font-normal px-2 py-0.5 rounded-full bg-gray-100 text-gray-600">Hari Kerja</span>
                                    </label>
                                    <div id="selectedDateDisplay"
                                        class="px-4 py-2.5 bg-[#FFF5F6] border border-red-100 rounded-xl text-sm font-semibold text-[#C12132]">
                                        -
                                    </div>
                                </div>

                                <!-- Langkah 2: Jenis Libur -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">2. Tentukan jenis hari</label>
                                    <div class="flex gap-2">
                                        <label
                                            class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border cursor-pointer transition-all text-xs font-medium libur-option"
                                            data-value="nasional">
                                            <input type="radio" name="jenis_libur" value="nasional" class="hidden" checked>
                                            <span class="w-3.5 h-3.5 rounded-full border-2 border-[#C12132] flex items-center justify-center shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#C12132] radio-dot"></span>
                                            </span>
                                            <span>Libur Nasional</span>
                                        </label>
                                        <label
                                            class="flex-1 flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl border cursor-pointer transition-all text-xs font-medium libur-option"
                                            data-value="bersama">
                                            <input type="radio" name="jenis_libur" value="bersama" class="hidden">
                                            <span class="w-3.5 h-3.5 rounded-full border-2 border-gray-300 flex items-center justify-center shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-transparent radio-dot"></span>
                                            </span>
                                            <span>Cuti Bersama</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Langkah 3: Tambahkan Keterangan -->
                                <div>
                                    <label class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">3. Tambahkan keterangan</label>
                                    <textarea id="keteranganInput" rows="2" placeholder="Contoh: Idul Fitri / Cuti Bersama"
                                        class="w-full px-3.5 py-2 bg-white border border-gray-200 rounded-xl text-xs text-[#2D2D2D] placeholder:text-[11px] placeholder:text-gray-400 focus:outline-none focus:ring-1 focus:ring-[#C12132] focus:border-[#C12132] resize-none"></textarea>
                                    <p class="text-[10px] text-[#8C8C8C] mt-1">Isi nama atau alasan penyesuaian hari libur.</p>
                                </div>

                                <!-- Langkah 4: Tombol Aksi Simpan & Batal -->
                                <div class="pt-1 space-y-2">
                                    <button id="btnSubmitDate" onclick="handleSubmitDate()" type="button"
                                        class="w-full py-2.5 bg-[#C12132] hover:bg-[#9B0010] active:scale-[0.99] text-white font-semibold rounded-xl shadow-[0_4px_15px_rgba(193,33,50,0.25)] transition-all text-xs cursor-pointer flex items-center justify-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                        <span id="btnSubmitDateText">4. Simpan Perubahan</span>
                                    </button>

                                    <button id="btnCancelEditForm" onclick="handleCancelEditForm()" type="button"
                                        class="w-full py-2.5 bg-gray-50 hover:bg-gray-100 text-gray-700 border border-gray-200 rounded-xl transition-all text-xs font-semibold cursor-pointer">
                                        Batal
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Tanggal Khusus Bulan Ini -->
                    <div class="pt-3 border-t border-red-100/60 space-y-2">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-[#2D2D2D]">Daftar Hari Libur & Cuti Bersama Bulan Ini</span>
                            <span class="text-[11px] text-[#8C8C8C]">Klik nama hari libur untuk menandai di kalender</span>
                        </div>
                        <div id="specialDatesContainer" class="flex flex-wrap items-center gap-2 pt-1 min-h-[32px]">
                            <!-- Render otomatis via JS -->
                        </div>
                    </div>

                </div>

            </div>
        </main>
    </div>

    <!-- Script Kalender Terintegrasi API (Sama Persis dengan Halaman Mitra) -->
    <script>
        document.addEventListener('DOMContentLoaded', async function () {
            const now = new Date();
            let currYear = now.getFullYear();
            let currMonth = now.getMonth();
            let selectedDate = null;

            const monthNames = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
            ];
            const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

            const titleEl = document.getElementById('calMonthTitle');
            const gridEl = document.getElementById('calendarDaysGrid');
            const prevBtn = document.getElementById('calPrev');
            const nextBtn = document.getElementById('calNext');
            const editPanelEmpty = document.getElementById('editPanelEmpty');
            const editPanelForm = document.getElementById('editPanelForm');
            const selectedDateDisplay = document.getElementById('selectedDateDisplay');
            const specialDatesContainer = document.getElementById('specialDatesContainer');
            const keteranganInput = document.getElementById('keteranganInput');

            // ============================================================
            // 1. DATA LIBUR NASIONAL & CUTI BERSAMA RESMI (PERSIS MITRA)
            // ============================================================
            const FIXED_HOLIDAYS_INDO = {
                '01-01': 'Tahun Baru Masehi',
                '05-01': 'Hari Buruh Internasional',
                '06-01': 'Hari Lahir Pancasila',
                '08-17': 'Hari Kemerdekaan Republik Indonesia',
                '12-25': 'Hari Raya Natal',
            };

            const MULTI_YEAR_LUNAR_HOLIDAYS = {
                // 2025
                '2025-01-27': 'Isra Mi\'raj Nabi Muhammad SAW',
                '2025-01-29': 'Tahun Baru Imlek 2576 Kongzili',
                '2025-03-29': 'Hari Suci Nyepi Saka 1947',
                '2025-03-31': 'Hari Raya Idul Fitri 1446 H',
                '2025-04-01': 'Hari Raya Idul Fitri 1446 H',
                '2025-05-12': 'Hari Raya Waisak 2569 BE',
                '2025-06-06': 'Hari Raya Idul Adha 1446 H',
                '2025-06-27': 'Tahun Baru Islam 1447 Hijriah',
                '2025-09-05': 'Maulid Nabi Muhammad SAW',

                // 2026
                '2026-01-28': 'Isra Mi\'raj Nabi Muhammad SAW',
                '2026-02-17': 'Tahun Baru Imlek 2577 Kongzili',
                '2026-03-20': 'Hari Raya Idul Fitri 1447 H',
                '2026-03-21': 'Hari Raya Idul Fitri 1447 H',
                '2026-03-21': 'Hari Suci Nyepi Saka 1948',
                '2026-05-27': 'Hari Raya Idul Adha 1447 H',
                '2026-05-31': 'Hari Raya Waisak 2570 BE',
                '2026-06-16': 'Tahun Baru Islam 1448 Hijriah',
                '2026-08-25': 'Maulid Nabi Muhammad SAW',

                // 2027 (Sinkron Google Calendar)
                '2027-01-05': 'Isra Mi\'raj Nabi Muhammad SAW',
                '2027-02-06': 'Tahun Baru Imlek 2578 Kongzili',
                '2027-03-09': 'Hari Raya Idul Fitri 1448 H',
                '2027-03-10': 'Hari Raya Idul Fitri 1448 H',
                '2027-03-10': 'Hari Suci Nyepi Saka 1949',
                '2027-05-16': 'Hari Raya Idul Adha 1448 H',
                '2027-05-20': 'Hari Raya Waisak 2571 BE',
                '2027-06-06': 'Tahun Baru Islam 1449 Hijriah',
                '2027-08-15': 'Maulid Nabi Muhammad SAW',
                '2027-12-26': 'Isra Mi\'raj Nabi Muhammad SAW',
            };

            function getComputusHolidays(year) {
                const a = year % 19;
                const b = Math.floor(year / 100);
                const c = year % 100;
                const d = Math.floor(b / 4);
                const e = b % 4;
                const f = Math.floor((b + 8) / 25);
                const g = Math.floor((b - f + 1) / 3);
                const h = (19 * a + b - d - g + 15) % 30;
                const i = Math.floor(c / 4);
                const k = c % 4;
                const l = (32 + 2 * e + 2 * i - h - k) % 7;
                const m = Math.floor((a + 11 * h + 22 * l) / 451);
                const month = Math.floor((h + l - 7 * m + 114) / 31);
                const day = ((h + l - 7 * m + 114) % 31) + 1;

                const easterDate = new Date(year, month - 1, day);
                const goodFriday = new Date(easterDate);
                goodFriday.setDate(easterDate.getDate() - 2);
                const ascension = new Date(easterDate);
                ascension.setDate(easterDate.getDate() + 39);

                const format = (dt) => {
                    const mm = String(dt.getMonth() + 1).padStart(2, '0');
                    const dd = String(dt.getDate()).padStart(2, '0');
                    return `${dt.getFullYear()}-${mm}-${dd}`;
                };

                const holidays = {};
                holidays[format(goodFriday)] = 'Wafat Yesus Kristus';
                holidays[format(easterDate)] = 'Hari Paskah';
                holidays[format(ascension)] = 'Kenaikan Yesus Kristus';
                return holidays;
            }

            const OFFICIAL_CUTI_BERSAMA = {
                // 2025
                '2025-01-28': 'Cuti Bersama Tahun Baru Imlek 2576 Kongzili',
                '2025-03-28': 'Cuti Bersama Hari Suci Nyepi Saka 1947',
                '2025-04-02': 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
                '2025-04-03': 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
                '2025-04-04': 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
                '2025-04-07': 'Cuti Bersama Hari Raya Idul Fitri 1446 H',
                '2025-05-13': 'Cuti Bersama Hari Raya Waisak 2569 BE',
                '2025-05-30': 'Cuti Bersama Kenaikan Yesus Kristus',
                '2025-06-09': 'Cuti Bersama Hari Raya Idul Adha 1446 H',
                '2025-12-26': 'Cuti Bersama Hari Raya Natal',

                // 2026
                '2026-02-16': 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili',
                '2026-03-19': 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
                '2026-03-23': 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
                '2026-03-24': 'Cuti Bersama Hari Raya Idul Fitri 1447 H',
                '2026-05-28': 'Cuti Bersama Hari Raya Idul Adha 1447 H',
                '2026-12-24': 'Cuti Bersama Hari Raya Natal',
            };

            // Token CSRF untuk request API admin
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            // Custom Admin Holidays (diambil dari server & dicache di localStorage)
            let adminCustomDates = {};
            try {
                const saved = localStorage.getItem('workleave_admin_custom_holidays');
                if (saved) adminCustomDates = JSON.parse(saved);
            } catch(e) {}

            // Sinkronisasi data custom holidays resmi dari backend
            fetch('/admin/kalender/custom-holidays')
                .then(res => res.ok ? res.json() : null)
                .then(data => {
                    if (data && typeof data === 'object') {
                        Object.assign(adminCustomDates, data);
                        renderCalendar(currYear, currMonth);
                    }
                })
                .catch(() => {});

            // Cache data API libur
            const apiHolidaysCache = {};

            function getStoredHolidays(year) {
                try {
                    const stored = sessionStorage.getItem(`workleave_holidays_${year}`);
                    if (stored) return JSON.parse(stored);
                } catch (e) {}
                return null;
            }

            // Ambil data API di background tanpa memblokir tampilan awal kalender
            function fetchYearHolidaysInBackground(year) {
                if (apiHolidaysCache[year]) return;

                const stored = getStoredHolidays(year);
                if (stored) {
                    apiHolidaysCache[year] = stored;
                    return;
                }

                fetch(`/holidays/${year}`)
                    .then(res => res.ok ? res.json() : null)
                    .then(data => {
                        if (data && typeof data === 'object') {
                            apiHolidaysCache[year] = data;
                            try {
                                sessionStorage.setItem(`workleave_holidays_${year}`, JSON.stringify(data));
                            } catch (e) {}
                            if (currYear === year) {
                                renderCalendar(currYear, currMonth);
                            }
                        }
                    })
                    .catch(() => {});
            }

            function resolveHoliday(dateKey, year, mStr, dStr) {
                // 1. Cek custom admin override
                if (adminCustomDates[dateKey]) {
                    if (adminCustomDates[dateKey].is_deleted) {
                        return null; // Telah dihapus/dijadikan hari kerja oleh admin
                    }
                    return adminCustomDates[dateKey];
                }

                // 2. Cek API backend / sessionStorage
                if (!apiHolidaysCache[year]) {
                    const stored = getStoredHolidays(year);
                    if (stored) apiHolidaysCache[year] = stored;
                }

                if (apiHolidaysCache[year] && apiHolidaysCache[year][dateKey]) {
                    const item = apiHolidaysCache[year][dateKey];
                    return typeof item === 'object' ? item : { name: item, is_cuti: false };
                }

                // 3. Cek Cuti Bersama SKB 3 Menteri
                if (OFFICIAL_CUTI_BERSAMA[dateKey]) {
                    return { name: OFFICIAL_CUTI_BERSAMA[dateKey], is_cuti: true };
                }

                // 4. Fixed & Lunar & Computus
                const mmDd = `${mStr}-${dStr}`;
                if (FIXED_HOLIDAYS_INDO[mmDd]) {
                    return { name: FIXED_HOLIDAYS_INDO[mmDd], is_cuti: false };
                }
                if (MULTI_YEAR_LUNAR_HOLIDAYS[dateKey]) {
                    return { name: MULTI_YEAR_LUNAR_HOLIDAYS[dateKey], is_cuti: false };
                }
                const computus = getComputusHolidays(year);
                if (computus[dateKey]) {
                    return { name: computus[dateKey], is_cuti: false };
                }

                return null;
            }

            // ============================================================
            // 2. RENDER KALENDER LENGKAP SECARA INSTAN (0ms TANPA BLANK)
            // ============================================================
            function renderCalendar(y, m) {
                if (titleEl) titleEl.textContent = `${monthNames[m]} ${y}`;
                if (!gridEl) return;

                // Muat data API di background
                fetchYearHolidaysInBackground(y);

                const fragment = document.createDocumentFragment();

                const firstDayIndex = new Date(y, m, 1).getDay();
                let startDay = firstDayIndex - 1; // Senin = 0
                if (startDay < 0) startDay = 6;

                const totalDays = new Date(y, m + 1, 0).getDate();
                const prevTotalDays = new Date(y, m, 0).getDate();

                const today = new Date();
                const isTodayThisMonth = (today.getFullYear() === y && today.getMonth() === m);

                // Hari bulan sebelumnya
                for (let i = startDay - 1; i >= 0; i--) {
                    const dayNum = prevTotalDays - i;
                    const cell = document.createElement('div');
                    cell.className = 'py-3 text-gray-300 text-xs flex items-center justify-center';
                    cell.textContent = dayNum;
                    fragment.appendChild(cell);
                }

                const monthlySpecialDates = [];

                // Hari bulan ini
                for (let d = 1; d <= totalDays; d++) {
                    const mStr = String(m + 1).padStart(2, '0');
                    const dStr = String(d).padStart(2, '0');
                    const dateKey = `${y}-${mStr}-${dStr}`;
                    const holiday = resolveHoliday(dateKey, y, mStr, dStr);

                    if (holiday) {
                        monthlySpecialDates.push({
                            day: d,
                            dateKey: dateKey,
                            name: holiday.name,
                            is_cuti: holiday.is_cuti
                        });
                    }

                    const dow = new Date(y, m, d).getDay();
                    const isSunday = dow === 0;
                    const isSaturday = dow === 6;
                    const isToday = isTodayThisMonth && d === today.getDate();
                    const isSelected = selectedDate && selectedDate.year === y && selectedDate.month === m && selectedDate.day === d;

                    const cell = document.createElement('div');
                    let baseClasses = 'relative w-9 h-9 sm:w-10 sm:h-10 rounded-2xl mx-auto flex flex-col items-center justify-center text-xs font-semibold cursor-pointer transition-all ';

                    if (isSelected) {
                        baseClasses += 'bg-[#C12132] text-white font-bold shadow-md shadow-red-500/30 scale-105 ring-2 ring-[#9B0010] ';
                    } else if (holiday && holiday.is_cuti) {
                        baseClasses += 'bg-[#FFF1F2] text-[#BE123C] font-bold border border-rose-200 hover:bg-rose-100 ';
                    } else if (holiday) {
                        baseClasses += 'bg-[#FEF2F2] text-[#C12132] font-bold border border-red-300 hover:bg-red-100 ';
                    } else if (isToday) {
                        baseClasses += 'bg-blue-50 text-blue-700 font-extrabold ring-2 ring-blue-500 ';
                    } else if (isSunday) {
                        baseClasses += 'text-rose-600 hover:bg-rose-50 ';
                    } else if (isSaturday) {
                        baseClasses += 'text-amber-600 hover:bg-amber-50 ';
                    } else {
                        baseClasses += 'text-[#2D2D2D] hover:bg-gray-100 ';
                    }

                    cell.className = baseClasses;
                    cell.textContent = d;
                    cell.setAttribute('data-day', d);

                    // Tambahkan dot indikator jika libur
                    if (holiday) {
                        cell.title = holiday.name;
                        const dot = document.createElement('span');
                        dot.className = `w-1.5 h-1.5 rounded-full absolute bottom-1 ${isSelected ? 'bg-white' : (holiday.is_cuti ? 'bg-[#BE123C]' : 'bg-[#C12132]')}`;
                        cell.appendChild(dot);
                    } else if (isToday) {
                        cell.title = 'Hari Ini';
                    }

                    cell.addEventListener('click', function () {
                        selectDateOnCalendar(y, m, d, dateKey, holiday);
                    });

                    const wrapper = document.createElement('div');
                    wrapper.className = 'py-1 flex items-center justify-center';
                    wrapper.appendChild(cell);
                    fragment.appendChild(wrapper);
                }

                // Hari bulan berikutnya
                const totalCells = startDay + totalDays;
                const remainingCells = (totalCells % 7 === 0) ? 0 : (7 - (totalCells % 7));
                for (let n = 1; n <= remainingCells; n++) {
                    const cell = document.createElement('div');
                    cell.className = 'py-3 text-gray-300 text-xs flex items-center justify-center';
                    cell.textContent = n;
                    fragment.appendChild(cell);
                }

                // Ganti seluruh grid secara atomik sekaligus (bebas blank / jeda)
                gridEl.replaceChildren(fragment);

                // Render daftar tanggal khusus bulan ini
                renderMonthlySpecialList(monthlySpecialDates);
            }

            let selectedHoliday = null;

            function selectDateOnCalendar(y, m, d, dateKey, holiday) {
                selectedDate = { year: y, month: m, day: d, dateKey: dateKey };
                selectedHoliday = holiday;
                const dateObj = new Date(y, m, d);
                const dayName = dayNames[dateObj.getDay()];
                const fullDateStr = `${dayName}, ${d} ${monthNames[m]} ${y}`;

                selectedDateDisplay.textContent = fullDateStr;
                const detailDateDisplay = document.getElementById('detailDateDisplay');
                if (detailDateDisplay) detailDateDisplay.textContent = fullDateStr;

                const isCustom = adminCustomDates[dateKey] && !adminCustomDates[dateKey].is_deleted;
                const hasHoliday = holiday && !holiday.is_deleted;

                const editPanelDetail = document.getElementById('editPanelDetail');

                if (hasHoliday) {
                    // Tampilkan State DETAIL (lengkap dengan tombol Edit dan Hapus)
                    editPanelEmpty.classList.add('hidden');
                    editPanelForm.classList.add('hidden');
                    if (editPanelDetail) editPanelDetail.classList.remove('hidden');

                    const detailJenisBadge = document.getElementById('detailJenisBadge');
                    const detailKeteranganDisplay = document.getElementById('detailKeteranganDisplay');
                    const detailSourceBadge = document.getElementById('detailSourceBadge');

                    if (detailKeteranganDisplay) {
                        detailKeteranganDisplay.textContent = holiday.name || '-';
                    }

                    if (detailJenisBadge) {
                        if (holiday.is_cuti) {
                            detailJenisBadge.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#FFF1F2] text-[#BE123C] border border-rose-200 inline-flex items-center gap-1.5';
                            detailJenisBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-[#BE123C]"></span><span>Cuti Bersama</span>';
                        } else {
                            detailJenisBadge.className = 'px-3.5 py-1.5 rounded-xl text-xs font-bold bg-[#FEF2F2] text-[#C12132] border border-red-200 inline-flex items-center gap-1.5';
                            detailJenisBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-[#C12132]"></span><span>Libur Nasional</span>';
                        }
                    }

                    if (detailSourceBadge) {
                        if (isCustom) {
                            detailSourceBadge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-blue-100 text-blue-700';
                            detailSourceBadge.textContent = 'Disesuaikan Admin';
                        } else if (holiday.is_cuti) {
                            detailSourceBadge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700';
                            detailSourceBadge.textContent = 'Cuti Bersama SKB';
                        } else {
                            detailSourceBadge.className = 'text-[10px] font-semibold px-2 py-0.5 rounded-full bg-red-100 text-red-700';
                            detailSourceBadge.textContent = 'Libur Nasional';
                        }
                    }
                } else {
                    // Tanggal hari kerja biasa -> buka form tambah libur
                    if (editPanelDetail) editPanelDetail.classList.add('hidden');
                    editPanelEmpty.classList.add('hidden');
                    editPanelForm.classList.remove('hidden');

                    const formPanelTitle = document.getElementById('formPanelTitle');
                    if (formPanelTitle) formPanelTitle.textContent = 'Tambah Hari Libur';

                    const btnSubmitDateText = document.getElementById('btnSubmitDateText');
                    if (btnSubmitDateText) btnSubmitDateText.textContent = 'Simpan Sebagai Hari Libur';

                    const holidaySourceBadge = document.getElementById('holidaySourceBadge');
                    if (holidaySourceBadge) {
                        holidaySourceBadge.className = 'text-[10px] font-normal px-2 py-0.5 rounded-full bg-gray-100 text-gray-600';
                        holidaySourceBadge.textContent = 'Hari Kerja Normal';
                    }

                    document.querySelector('input[name="jenis_libur"][value="nasional"]').checked = true;
                    keteranganInput.value = '';
                }

                updateRadioStyles();
                renderCalendar(y, m);
            }

            function renderMonthlySpecialList(dates) {
                specialDatesContainer.innerHTML = '';
                if (!dates.length) {
                    specialDatesContainer.innerHTML = '<span class="text-xs text-gray-400 italic">Tidak ada hari libur nasional atau cuti bersama di bulan ini.</span>';
                    return;
                }

                dates.forEach(item => {
                    const badge = document.createElement('button');
                    badge.type = 'button';
                    const isCuti = item.is_cuti;
                    const badgeClass = isCuti
                        ? 'bg-[#FFF1F2] text-[#BE123C] border border-rose-200 hover:bg-rose-100'
                        : 'bg-[#FEF2F2] text-[#C12132] border border-red-200 hover:bg-red-100';

                    badge.className = `px-3 py-1.5 rounded-xl text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer ${badgeClass}`;
                    badge.innerHTML = `<span class="w-2 h-2 rounded-full ${isCuti ? 'bg-[#BE123C]' : 'bg-[#C12132]'} shrink-0"></span><span><strong>${item.day} ${monthNames[currMonth].substring(0, 3)}:</strong> ${item.name}</span>`;

                    badge.addEventListener('click', () => {
                        const mStr = String(currMonth + 1).padStart(2, '0');
                        const dStr = String(item.day).padStart(2, '0');
                        const key = `${currYear}-${mStr}-${dStr}`;
                        selectDateOnCalendar(currYear, currMonth, item.day, key, { name: item.name, is_cuti: item.is_cuti });
                    });

                    specialDatesContainer.appendChild(badge);
                });
            }

            // Radio button styling
            function updateRadioStyles() {
                document.querySelectorAll('.libur-option').forEach(opt => {
                    const radio = opt.querySelector('input[type="radio"]');
                    const outerCircle = opt.querySelector('.w-3\\.5');
                    const innerDot = opt.querySelector('.radio-dot');

                    if (radio.checked) {
                        opt.classList.add('border-[#C12132]', 'bg-[#FFF5F6]', 'text-[#C12132]');
                        opt.classList.remove('border-gray-200', 'text-[#5D5D5D]');
                        if (outerCircle) {
                            outerCircle.classList.add('border-[#C12132]');
                            outerCircle.classList.remove('border-gray-300');
                        }
                        if (innerDot) {
                            innerDot.classList.add('bg-[#C12132]');
                            innerDot.classList.remove('bg-transparent');
                        }
                    } else {
                        opt.classList.remove('border-[#C12132]', 'bg-[#FFF5F6]', 'text-[#C12132]');
                        opt.classList.add('border-gray-200', 'text-[#5D5D5D]');
                        if (outerCircle) {
                            outerCircle.classList.remove('border-[#C12132]');
                            outerCircle.classList.add('border-gray-300');
                        }
                        if (innerDot) {
                            innerDot.classList.remove('bg-[#C12132]');
                            innerDot.classList.add('bg-transparent');
                        }
                    }
                });
            }

            document.querySelectorAll('.libur-option').forEach(opt => {
                opt.addEventListener('click', function () {
                    const radio = this.querySelector('input[type="radio"]');
                    radio.checked = true;
                    updateRadioStyles();
                });
            });

            // Navigasi bulan (instan tanpa await)
            prevBtn.addEventListener('click', () => {
                currMonth--;
                if (currMonth < 0) { currMonth = 11; currYear--; }
                renderCalendar(currYear, currMonth);
            });

            nextBtn.addEventListener('click', () => {
                currMonth++;
                if (currMonth > 11) { currMonth = 0; currYear++; }
                renderCalendar(currYear, currMonth);
            });

            // Handle Simpan Tanggal (Langkah 4: Submit & Sinkronisasi ke Backend)
            // Buka form edit dari view detail
            window.handleOpenEditForm = function () {
                const editPanelDetail = document.getElementById('editPanelDetail');
                if (editPanelDetail) editPanelDetail.classList.add('hidden');
                editPanelForm.classList.remove('hidden');

                const formPanelTitle = document.getElementById('formPanelTitle');
                if (formPanelTitle) formPanelTitle.textContent = 'Edit Tanggal Khusus';

                const btnSubmitDateText = document.getElementById('btnSubmitDateText');
                if (btnSubmitDateText) btnSubmitDateText.textContent = 'Simpan Perubahan';

                if (selectedHoliday) {
                    if (selectedHoliday.is_cuti) {
                        document.querySelector('input[name="jenis_libur"][value="bersama"]').checked = true;
                    } else {
                        document.querySelector('input[name="jenis_libur"][value="nasional"]').checked = true;
                    }
                    keteranganInput.value = selectedHoliday.name || '';
                }

                updateRadioStyles();
                keteranganInput.focus();
            };

            // Batal edit form
            window.handleCancelEditForm = function () {
                if (selectedHoliday && !selectedHoliday.is_deleted) {
                    editPanelForm.classList.add('hidden');
                    const editPanelDetail = document.getElementById('editPanelDetail');
                    if (editPanelDetail) editPanelDetail.classList.remove('hidden');
                } else {
                    handleCloseEditPanel();
                }
            };

            // Modal Konfirmasi Hapus Libur (In-App Modal)
            window.handleOpenConfirmDeleteModal = function () {
                if (!selectedDate) return;
                const modal = document.getElementById('modalConfirmDelete');
                const message = document.getElementById('deleteConfirmMessage');
                const holidayName = selectedHoliday ? selectedHoliday.name : 'hari libur ini';

                if (message) {
                    message.innerHTML = `Apakah Anda yakin ingin menghapus status libur <strong>"${holidayName}"</strong> pada tanggal <strong>${selectedDateDisplay.textContent}</strong> dan menjadikannya <strong>Hari Kerja Normal</strong>?`;
                }

                if (modal) modal.classList.remove('hidden');
            };

            window.closeConfirmDeleteModal = function () {
                const modal = document.getElementById('modalConfirmDelete');
                if (modal) modal.classList.add('hidden');
            };

            // Eksekusi Hapus Hari Libur
            window.executeDeleteHoliday = async function () {
                if (!selectedDate) return;

                const btn = document.getElementById('btnConfirmDeleteExec');
                if (btn) {
                    btn.disabled = true;
                    btn.textContent = 'Menghapus...';
                }

                try {
                    const res = await fetch('/admin/kalender/delete', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            date: selectedDate.dateKey
                        })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        adminCustomDates[selectedDate.dateKey] = {
                            name: 'Hari Kerja Normal',
                            is_cuti: false,
                            is_deleted: true
                        };

                        try {
                            localStorage.setItem('workleave_admin_custom_holidays', JSON.stringify(adminCustomDates));
                            sessionStorage.removeItem(`workleave_holidays_${selectedDate.year}`);
                        } catch(e) {}

                        if (apiHolidaysCache[selectedDate.year]) {
                            delete apiHolidaysCache[selectedDate.year][selectedDate.dateKey];
                        }

                        closeConfirmDeleteModal();

                        const deletedDateStr = selectedDateDisplay.textContent;
                        handleCloseEditPanel();

                        // Buka Pop-Up Notifikasi Sukses
                        openNoticeModal(
                            'Berhasil Dihapus!',
                            `Status libur pada tanggal ${deletedDateStr} telah dihapus dan resmi menjadi Hari Kerja Normal.`,
                            true
                        );
                    } else {
                        closeConfirmDeleteModal();
                        openNoticeModal('Gagal', json.message || 'Gagal menghapus hari libur.', false);
                    }
                } catch (err) {
                    console.error('Error deleting holiday:', err);
                    closeConfirmDeleteModal();
                    openNoticeModal('Error', 'Terjadi kesalahan saat menghapus libur di server.', false);
                } finally {
                    if (btn) {
                        btn.disabled = false;
                        btn.textContent = 'Ya, Hapus';
                    }
                }
            };

            // Handle Simpan Tanggal (Submit)
            window.handleSubmitDate = async function () {
                if (!selectedDate) return;
                const jenisLibur = document.querySelector('input[name="jenis_libur"]:checked').value;
                const keterangan = keteranganInput.value.trim();

                if (!keterangan) {
                    openNoticeModal('Perhatian', 'Harap masukkan keterangan hari libur terlebih dahulu.', false);
                    return;
                }

                const btn = document.getElementById('btnSubmitDate');
                const btnText = document.getElementById('btnSubmitDateText');
                if (btn) btn.disabled = true;
                if (btnText) btnText.textContent = 'Menyimpan ke server...';

                try {
                    const res = await fetch('/admin/kalender/save', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            date: selectedDate.dateKey,
                            name: keterangan,
                            is_cuti: (jenisLibur === 'bersama')
                        })
                    });

                    const json = await res.json();
                    if (res.ok && json.success) {
                        const newHoliday = {
                            name: keterangan,
                            is_cuti: (jenisLibur === 'bersama'),
                            is_custom: true,
                            is_deleted: false
                        };
                        adminCustomDates[selectedDate.dateKey] = newHoliday;

                        try {
                            localStorage.setItem('workleave_admin_custom_holidays', JSON.stringify(adminCustomDates));
                            sessionStorage.removeItem(`workleave_holidays_${selectedDate.year}`);
                        } catch(e) {}

                        if (apiHolidaysCache[selectedDate.year]) {
                            apiHolidaysCache[selectedDate.year][selectedDate.dateKey] = {
                                name: keterangan,
                                is_cuti: (jenisLibur === 'bersama')
                            };
                        }

                        renderCalendar(selectedDate.year, selectedDate.month);
                        selectDateOnCalendar(selectedDate.year, selectedDate.month, selectedDate.day, selectedDate.dateKey, newHoliday);

                        // Buka Pop-Up Notifikasi Sukses
                        openNoticeModal(
                            'Berhasil Disimpan!',
                            `"${keterangan}" (${selectedDate.day} ${monthNames[selectedDate.month]} ${selectedDate.year}) berhasil disimpan ke kalender dan disinkronkan ke seluruh sistem.`
                        );
                    } else {
                        openNoticeModal('Gagal Menyimpan', json.message || 'Gagal menyimpan hari libur.', false);
                    }
                } catch (err) {
                    console.error('Error saving holiday:', err);
                    openNoticeModal('Error', 'Terjadi kesalahan saat menyimpan ke server. Silakan coba lagi.', false);
                } finally {
                    if (btn) btn.disabled = false;
                    if (btnText) btnText.textContent = '4. Simpan Perubahan';
                }
            };

            // Modal Notifikasi Pop-Up (Pengganti Browser Alert)
            window.openNoticeModal = function (title, message, isSuccess = true) {
                const modal = document.getElementById('modalNotice');
                const titleEl = document.getElementById('modalNoticeTitle');
                const msgEl = document.getElementById('modalNoticeMessage');
                const iconContainer = document.getElementById('modalNoticeIconContainer');

                if (titleEl) titleEl.textContent = title;
                if (msgEl) msgEl.textContent = message;

                if (iconContainer) {
                    if (isSuccess) {
                        iconContainer.className = 'w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 mx-auto';
                        iconContainer.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" /></svg>';
                    } else {
                        iconContainer.className = 'w-12 h-12 rounded-2xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 mx-auto';
                        iconContainer.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" /></svg>';
                    }
                }

                if (modal) modal.classList.remove('hidden');
            };

            window.closeNoticeModal = function () {
                const modal = document.getElementById('modalNotice');
                if (modal) modal.classList.add('hidden');
            };

            // Handle Tutup Panel Edit (Icon X)
            window.handleCloseEditPanel = function () {
                selectedDate = null;
                selectedHoliday = null;

                const editPanelDetail = document.getElementById('editPanelDetail');
                if (editPanelDetail) editPanelDetail.classList.add('hidden');
                editPanelForm.classList.add('hidden');
                editPanelEmpty.classList.remove('hidden');

                // Render ulang kalender untuk menghapus sorotan tanggal aktif
                renderCalendar(currYear, currMonth);
            };

            // Handle Pilih Tanggal Hari Ini
            window.handleSelectToday = function () {
                const today = new Date();
                const y = today.getFullYear();
                const m = today.getMonth();
                const d = today.getDate();
                currYear = y;
                currMonth = m;
                const mStr = String(m + 1).padStart(2, '0');
                const dStr = String(d).padStart(2, '0');
                const dateKey = `${y}-${mStr}-${dStr}`;
                const holiday = resolveHoliday(dateKey, y, mStr, dStr);
                selectDateOnCalendar(y, m, d, dateKey, holiday);
            };

            // Tutup panel edit dengan tombol Esc keyboard
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    const confirmModal = document.getElementById('modalConfirmDelete');
                    const noticeModal = document.getElementById('modalNotice');
                    if (confirmModal && !confirmModal.classList.contains('hidden')) {
                        closeConfirmDeleteModal();
                        return;
                    }
                    if (noticeModal && !noticeModal.classList.contains('hidden')) {
                        closeNoticeModal();
                        return;
                    }
                    if (!editPanelForm.classList.contains('hidden') || (document.getElementById('editPanelDetail') && !document.getElementById('editPanelDetail').classList.contains('hidden'))) {
                        handleCloseEditPanel();
                    }
                }
            });

            updateRadioStyles();
            renderCalendar(currYear, currMonth);
        });
    </script>

    <!-- Modal Pop-Up Konfirmasi Hapus Libur (In-App Modal Tanpa Alert Browser) -->
    <div id="modalConfirmDelete" class="fixed inset-0 z-50 bg-black/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-gray-100 transform transition-all space-y-4">
            <div class="w-12 h-12 rounded-2xl bg-red-50 border border-red-100 flex items-center justify-center text-[#C12132] mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
            </div>
            <div class="text-center">
                <h3 class="text-base font-bold text-[#2D2D2D]">Konfirmasi Hapus Libur</h3>
                <p id="deleteConfirmMessage" class="text-xs text-[#5D5D5D] mt-2 leading-relaxed">
                    Apakah Anda yakin ingin menghapus status libur ini dan menjadikannya Hari Kerja Normal?
                </p>
            </div>
            <div class="flex items-center gap-2 pt-2">
                <button onclick="closeConfirmDeleteModal()" type="button"
                    class="flex-1 py-2.5 px-4 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 text-xs font-semibold transition-all cursor-pointer">
                    Batal
                </button>
                <button id="btnConfirmDeleteExec" onclick="executeDeleteHoliday()" type="button"
                    class="flex-1 py-2.5 px-4 rounded-xl bg-[#C12132] hover:bg-[#9B0010] active:scale-[0.99] text-white text-xs font-semibold shadow-[0_2px_10px_rgba(193,33,50,0.25)] transition-all cursor-pointer">
                    Ya, Hapus
                </button>
            </div>
        </div>
    </div>

    <!-- Modal Pop-Up Notifikasi Sukses / Info (In-App Modal Tanpa Alert Browser) -->
    <div id="modalNotice" class="fixed inset-0 z-50 bg-black/40 backdrop-blur-xs flex items-center justify-center p-4 hidden">
        <div class="bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl border border-gray-100 transform transition-all space-y-4 text-center">
            <div id="modalNoticeIconContainer" class="w-12 h-12 rounded-2xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600 mx-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                </svg>
            </div>
            <div>
                <h3 id="modalNoticeTitle" class="text-base font-bold text-[#2D2D2D]">Berhasil!</h3>
                <p id="modalNoticeMessage" class="text-xs text-[#5D5D5D] mt-1.5 leading-relaxed">
                    Perubahan berhasil disimpan ke kalender.
                </p>
            </div>
            <div class="pt-2">
                <button onclick="closeNoticeModal()" type="button"
                    class="w-full py-2.5 px-4 rounded-xl bg-[#2D2D2D] hover:bg-black text-white text-xs font-semibold transition-all cursor-pointer">
                    OK, Mengerti
                </button>
            </div>
        </div>
    </div>

</body>

</html>