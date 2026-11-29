<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panduan Update - Kalender Cuti - WorkLeave</title>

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
                                class="pb-2 text-sm font-medium text-[#5D5D5D] hover:text-[#C12132] transition-all">
                                Edit Kalender Cuti
                            </a>
                            <a href="{{ url('/admin/kalender/panduan') }}"
                                class="pb-2 text-sm font-semibold text-[#C12132] border-b-2 border-[#C12132] transition-all">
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
                <div class="bg-[#FFF5F6]/60 rounded-3xl p-6 lg:p-8 border border-red-100/40 space-y-6">

                    <div>
                        <h2 class="text-xl font-bold text-[#2D2D2D]">Panduan Update Kalender Cuti</h2>
                        <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Ikuti langkah berikut untuk menambahkan
                            atau memperbarui tanggal khusus pada kalender.</p>
                    </div>

                    <!-- 4 Kartu Panduan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                        <!-- Card 1: Pilih Tanggal -->
                        <div
                            class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)] flex gap-4 items-start">
                            <div
                                class="w-12 h-12 rounded-xl bg-[#FFF5F6] border border-red-100 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[#C12132]" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#2D2D2D]">1. Pilih Tanggal</h4>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Klik tanggal pada kalender dan
                                    gunakan tombol panah untuk berpindah bulan.</p>
                            </div>
                        </div>

                        <!-- Card 2: Tentukan Jenis Hari -->
                        <div
                            class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)] flex gap-4 items-start">
                            <div
                                class="w-12 h-12 rounded-xl bg-[#FFF5F6] border border-red-100 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[#C12132]" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#2D2D2D]">2. Tentukan Jenis Hari</h4>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Pilih Libur Nasional atau Cuti
                                    Bersama sesuai ketentuan.</p>
                            </div>
                        </div>

                        <!-- Card 3: Tambahkan Keterangan -->
                        <div
                            class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)] flex gap-4 items-start">
                            <div
                                class="w-12 h-12 rounded-xl bg-[#FFF5F6] border border-red-100 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[#C12132]" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#2D2D2D]">3. Tambahkan Keterangan</h4>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Isi nama atau informasi hari
                                    khusus pada kolom keterangan.</p>
                            </div>
                        </div>

                        <!-- Card 4: Simpan Perubahan -->
                        <div
                            class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)] flex gap-4 items-start">
                            <div
                                class="w-12 h-12 rounded-xl bg-[#FFF5F6] border border-red-100 flex items-center justify-center shrink-0">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-[#C12132]" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 3.75H6.912a2.25 2.25 0 0 0-2.15 1.588L2.35 13.177a2.25 2.25 0 0 0-.1.661V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18v-4.162c0-.224-.034-.447-.1-.661L19.24 5.338a2.25 2.25 0 0 0-2.15-1.588H15M2.25 13.5h3.86a2.25 2.25 0 0 1 2.012 1.244l.256.512a2.25 2.25 0 0 0 2.013 1.244h3.218a2.25 2.25 0 0 0 2.013-1.244l.256-.512a2.25 2.25 0 0 1 2.013-1.244h3.859M12 3v8.25m0 0-3-3m3 3 3-3" />
                                </svg>
                            </div>
                            <div>
                                <h4 class="text-sm font-bold text-[#2D2D2D]">4. Simpan Perubahan</h4>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Klik Submit untuk menyimpan
                                    perubahan ke kalender.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Keterangan / Legend -->
                    <div class="space-y-3 pt-2">
                        <h3 class="text-base font-bold text-[#2D2D2D]">Keterangan</h3>
                        <div class="flex items-center gap-3">
                            <span class="w-6 h-4 rounded bg-[#C12132]"></span>
                            <span class="text-xs text-[#2D2D2D] font-medium">Tanggal yang ditandai</span>
                        </div>
                    </div>

                    <!-- Info Note -->
                    <div
                        class="flex items-center gap-3 bg-white rounded-2xl px-5 py-4 border border-gray-100 shadow-[0_2px_8px_rgba(0,0,0,0.03)]">
                        <div
                            class="w-8 h-8 rounded-full bg-[#FFF5F6] border border-red-100 flex items-center justify-center shrink-0">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#C12132]" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                            </svg>
                        </div>
                        <p class="text-xs text-[#5D5D5D] leading-relaxed">Tanggal khusus yang disimpan akan menjadi
                            acuan dalam perhitungan cuti tahunan.</p>
                    </div>

                </div>

            </div>
        </main>
    </div>

</body>

</html>