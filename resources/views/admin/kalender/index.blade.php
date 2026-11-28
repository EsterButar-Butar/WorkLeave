<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengajuan Cuti - Kalender - WorkLeave</title>
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Montserrat+Alternates:wght@600;700&display=swap" rel="stylesheet">
    <style> 
        body { font-family: 'Poppins', sans-serif; background-color: #FFFFFF !important; } 
        .brand-font { font-family: 'Montserrat Alternates', sans-serif; }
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
</head>
<body class="bg-[#FFFFFF] text-[#2D2D2D] min-h-screen flex antialiased">

    <!-- Sidebar Admin Kalender -->
    @include('admin.sidebar-kalender')

    <!-- Main Content Wrapper -->
    <div id="mainContentWrapper" class="flex-1 flex flex-col pl-44 bg-[#FFFFFF] min-h-screen min-w-0 transition-all duration-300">
        <main class="p-8 lg:p-10 bg-[#FFFFFF] flex-1">
            <div class="space-y-5 max-w-6xl mx-auto bg-[#FFFFFF]">
                
                <!-- Header Title -->
                <div>
                    <h1 class="text-2xl font-extrabold text-[#2D2D2D] tracking-tight brand-font italic">Pengajuan Cuti</h1>
                    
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

                <!-- Container Utama -->
                <div class="bg-[#FFF5F6]/60 rounded-3xl p-6 lg:p-8 border border-red-100/40 space-y-5">
                    
                    <div>
                        <h2 class="text-xl font-bold text-[#2D2D2D]">Update Kalender Cuti</h2>
                        <p class="text-xs text-[#5D5D5D] mt-1">Pilih tanggal dan tambahkan keterangan hari khusus.</p>
                    </div>

                    <!-- Grid: Kalender + Edit Panel -->
                    <div class="flex gap-6 items-start">
                        
                        <!-- Kalender -->
                        <div class="flex-1 bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)]">
                            
                            <!-- Header Bulan -->
                            <div class="flex items-center justify-between mb-4">
                                <h3 id="calMonthTitle" class="text-base font-bold text-[#2D2D2D]">Maret 2026</h3>
                                <div class="flex items-center gap-1">
                                    <button id="calPrev" type="button" class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-500 hover:text-[#C12132] hover:border-[#C12132] transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" /></svg>
                                    </button>
                                    <button id="calNext" type="button" class="w-8 h-8 flex items-center justify-center border border-gray-200 rounded-lg text-gray-500 hover:text-[#C12132] hover:border-[#C12132] transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" /></svg>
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

                            <!-- Legend -->
                            <div class="flex items-center gap-6 mt-4 pt-3 border-t border-gray-100">
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-full bg-[#C12132]"></span>
                                    <span class="text-[10px] text-[#5D5D5D]">Dipilih</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm border border-[#C12132] bg-white"></span>
                                    <span class="text-[10px] text-[#5D5D5D]">Libur Nasional</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="w-2.5 h-2.5 rounded-sm bg-[#FCD3D4]"></span>
                                    <span class="text-[10px] text-[#5D5D5D]">Cuti bersama</span>
                                </div>
                            </div>
                        </div>

                        <!-- Panel Edit Tanggal (Kanan) -->
                        <div class="w-72 shrink-0">
                            
                            <!-- State: Belum ada tanggal dipilih -->
                            <div id="editPanelEmpty" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)]">
                                <h3 class="text-base font-bold text-[#2D2D2D]">Edit kalender cuti</h3>
                                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">Tambahkan tanggal cuti dan libur bersama ke kalender.</p>
                                <button onclick="document.getElementById('editPanelEmpty').classList.add('hidden'); document.getElementById('editPanelForm').classList.remove('hidden');" 
                                        class="w-full mt-4 flex items-center justify-center gap-2 px-4 py-3 bg-[#C12132] hover:bg-[#9B0010] text-white font-medium rounded-xl shadow-[0_4px_15px_rgba(193,33,50,0.25)] transition-all text-sm cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>Tambahkan tanggal</span>
                                </button>
                            </div>

                            <!-- State: Tanggal terpilih (Edit Form) -->
                            <div id="editPanelForm" class="bg-white rounded-2xl p-5 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.04)] hidden">
                                <h3 class="text-base font-bold text-[#2D2D2D] mb-4">Edit tanggal</h3>
                                
                                <!-- Tanggal Terpilih -->
                                <div class="mb-4">
                                    <label class="block text-xs font-medium text-[#5D5D5D] mb-1.5">Tanggal terpilih</label>
                                    <div id="selectedDateDisplay" class="px-4 py-2.5 bg-[#FFF5F6] border border-red-100 rounded-xl text-sm font-medium text-[#C12132]">
                                        Sabtu, 1 Maret 2025
                                    </div>
                                </div>

                                <!-- Jenis Libur -->
                                <div class="mb-4">
                                    <label class="block text-xs font-medium text-[#5D5D5D] mb-2">Jenis libur</label>
                                    <div class="flex gap-2">
                                        <label class="flex items-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer transition-all text-xs font-medium libur-option" data-value="nasional">
                                            <input type="radio" name="jenis_libur" value="nasional" class="hidden" checked>
                                            <span class="w-3.5 h-3.5 rounded-full border-2 border-[#C12132] flex items-center justify-center shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-[#C12132] radio-dot"></span>
                                            </span>
                                            <span>Libur Nasional</span>
                                        </label>
                                        <label class="flex items-center gap-1.5 px-3 py-2 rounded-xl border cursor-pointer transition-all text-xs font-medium libur-option" data-value="bersama">
                                            <input type="radio" name="jenis_libur" value="bersama" class="hidden">
                                            <span class="w-3.5 h-3.5 rounded-full border-2 border-gray-300 flex items-center justify-center shrink-0">
                                                <span class="w-1.5 h-1.5 rounded-full bg-transparent radio-dot"></span>
                                            </span>
                                            <span>Cuti bersama</span>
                                        </label>
                                    </div>
                                </div>

                                <!-- Keterangan -->
                                <div class="mb-4">
                                    <label class="block text-xs font-medium text-[#5D5D5D] mb-1.5">Keterangan</label>
                                    <textarea id="keteranganInput" rows="2" placeholder="Masukkan keterangan..." class="w-full px-4 py-2.5 bg-white border border-gray-200 rounded-xl text-sm text-[#2D2D2D] placeholder:text-gray-400 focus:outline-none focus:ring-1 focus:ring-[#C12132] focus:border-[#C12132] resize-none"></textarea>
                                    <p class="text-[10px] text-[#B2B3B8] mt-1">Keterangan akan ditampilkan pada tanggal ini.</p>
                                </div>

                                <!-- Button Submit -->
                                <button onclick="handleSubmitDate()" class="w-full py-3 bg-[#C12132] hover:bg-[#9B0010] text-white font-medium rounded-xl shadow-[0_4px_15px_rgba(193,33,50,0.25)] transition-all text-sm cursor-pointer">
                                    Submit
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Tanggal Khusus Bulan Ini -->
                    <div class="flex items-center gap-4 pt-2">
                        <span class="text-xs font-semibold text-[#2D2D2D]">Tanggal khusus bulan ini</span>
                        <div id="specialDatesContainer" class="flex items-center gap-2">
                            <!-- Render via JS -->
                        </div>
                        <span class="text-[10px] text-[#B2B3B8]">Pilih tanggal pada kalender untuk menambah atau mengubah keterangan.</span>
                    </div>

                </div>

            </div>
        </main>
    </div>

    <!-- Script Kalender -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            let currYear = 2026;
            let currMonth = 2; // Maret (0-indexed)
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

            // Sample special dates data (prototype)
            const specialDates = {
                '2026-3-28': { type: 'bersama', label: '28 Mar · Cuti bersama' },
                '2026-3-31': { type: 'nasional', label: '31 Mar · Libur Nasional' },
            };

            function renderCalendar(y, m) {
                titleEl.textContent = `${monthNames[m]} ${y}`;
                gridEl.innerHTML = '';

                const firstDayIndex = new Date(y, m, 1).getDay();
                let startDay = firstDayIndex - 1;
                if (startDay < 0) startDay = 6;

                const totalDays = new Date(y, m + 1, 0).getDate();
                const prevTotalDays = new Date(y, m, 0).getDate();

                const today = new Date();
                const isTodayThisMonth = (today.getFullYear() === y && today.getMonth() === m);

                // Previous month days
                for (let i = startDay - 1; i >= 0; i--) {
                    const dayNum = prevTotalDays - i;
                    const cell = document.createElement('div');
                    cell.className = 'py-2.5 text-gray-300 text-sm';
                    cell.textContent = dayNum;
                    gridEl.appendChild(cell);
                }

                // Current month days
                for (let d = 1; d <= totalDays; d++) {
                    const cell = document.createElement('div');
                    const dateKey = `${y}-${m + 1}-${d}`;
                    const special = specialDates[dateKey];
                    const dow = new Date(y, m, d).getDay();
                    const isSunday = dow === 0;
                    const isToday = isTodayThisMonth && d === today.getDate();
                    const isSelected = selectedDate && selectedDate.year === y && selectedDate.month === m && selectedDate.day === d;

                    let cellClasses = 'py-2.5 text-sm cursor-pointer rounded-full mx-auto w-9 h-9 flex items-center justify-center transition-all ';

                    if (isSelected) {
                        cellClasses += 'bg-[#C12132] text-white font-bold ';
                    } else if (special && special.type === 'nasional') {
                        cellClasses += 'border-2 border-[#C12132] text-[#C12132] font-semibold ';
                    } else if (special && special.type === 'bersama') {
                        cellClasses += 'bg-[#FCD3D4] text-[#9B0010] font-semibold ';
                    } else if (isToday) {
                        cellClasses += 'bg-[#C12132] text-white font-bold ';
                    } else if (isSunday) {
                        cellClasses += 'text-[#C12132] font-medium hover:bg-red-50 ';
                    } else {
                        cellClasses += 'text-[#2D2D2D] hover:bg-gray-100 ';
                    }

                    cell.className = cellClasses;
                    cell.textContent = d;
                    cell.setAttribute('data-day', d);

                    cell.addEventListener('click', function () {
                        selectedDate = { year: y, month: m, day: d };
                        const dateObj = new Date(y, m, d);
                        const dayName = dayNames[dateObj.getDay()];
                        selectedDateDisplay.textContent = `${dayName}, ${d} ${monthNames[m]} ${y}`;
                        
                        editPanelEmpty.classList.add('hidden');
                        editPanelForm.classList.remove('hidden');

                        // Pre-fill if special date exists
                        const key = `${y}-${m + 1}-${d}`;
                        if (specialDates[key]) {
                            const keteranganInput = document.getElementById('keteranganInput');
                            if (specialDates[key].type === 'nasional') {
                                document.querySelector('input[name="jenis_libur"][value="nasional"]').checked = true;
                            } else {
                                document.querySelector('input[name="jenis_libur"][value="bersama"]').checked = true;
                            }
                            updateRadioStyles();
                        }

                        renderCalendar(y, m);
                    });

                    const wrapper = document.createElement('div');
                    wrapper.className = 'flex items-center justify-center';
                    wrapper.appendChild(cell);
                    gridEl.appendChild(wrapper);
                }

                // Next month days
                const totalCells = startDay + totalDays;
                const remainingCells = (totalCells % 7 === 0) ? 0 : (7 - (totalCells % 7));
                for (let n = 1; n <= remainingCells; n++) {
                    const cell = document.createElement('div');
                    cell.className = 'py-2.5 text-gray-300 text-sm';
                    cell.textContent = n;
                    gridEl.appendChild(cell);
                }

                // Render special dates badges
                renderSpecialDates(y, m);
            }

            function renderSpecialDates(y, m) {
                specialDatesContainer.innerHTML = '';
                Object.keys(specialDates).forEach(key => {
                    const parts = key.split('-');
                    const sYear = parseInt(parts[0]);
                    const sMonth = parseInt(parts[1]) - 1;
                    if (sYear === y && sMonth === m) {
                        const info = specialDates[key];
                        const badge = document.createElement('span');
                        const bgColor = info.type === 'bersama' ? 'bg-[#C12132]' : 'bg-[#FCD3D4] text-[#9B0010]';
                        const textColor = info.type === 'bersama' ? 'text-white' : 'text-[#9B0010]';
                        badge.className = `px-3 py-1 rounded-full text-[10px] font-semibold ${bgColor} ${textColor}`;
                        badge.textContent = info.label;
                        specialDatesContainer.appendChild(badge);
                    }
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

            updateRadioStyles();
            renderCalendar(currYear, currMonth);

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

            // Handle submit
            window.handleSubmitDate = function () {
                if (!selectedDate) return;
                const jenisLibur = document.querySelector('input[name="jenis_libur"]:checked').value;
                const keterangan = document.getElementById('keteranganInput').value;
                const key = `${selectedDate.year}-${selectedDate.month + 1}-${selectedDate.day}`;
                const dayNum = selectedDate.day;
                const monthShort = monthNames[selectedDate.month].substring(0, 3);
                const label = jenisLibur === 'nasional' 
                    ? `${dayNum} ${monthShort} · Libur Nasional` 
                    : `${dayNum} ${monthShort} · Cuti bersama`;

                specialDates[key] = { type: jenisLibur, label: label };
                
                renderCalendar(selectedDate.year, selectedDate.month);

                // Show success feedback
                alert('Tanggal berhasil disimpan! (Prototype)');
            };
        });
    </script>

</body>
</html>
