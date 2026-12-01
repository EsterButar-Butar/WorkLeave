@php
    $pendingCount = $dbPending ? $dbPending->count() : 0;
    $latestPending = $dbPending ? $dbPending->first() : null;

    if ($latestPending) {
        $userBalance = $latestPendingBalance ?? null;

        $usedQuota = $userBalance->used_quota ?? 0;
        $maxQuota = $userBalance->initial_quota ?? ($latestPending->leaveType->default_quota ?? 12);
        
        $applicantName = $latestPending->user->name ?? 'Pegawai';
        $startCarbon = \Carbon\Carbon::parse($latestPending->start_date)->locale('id');
        $endCarbon = \Carbon\Carbon::parse($latestPending->end_date)->locale('id');
        $startDateFmt = $startCarbon->translatedFormat('d M Y');
        $endDateFmt = $endCarbon->translatedFormat('d M Y');
        $periodFmt = $startCarbon->isSameDay($endCarbon)
            ? $startDateFmt
            : ($startDateFmt . ' – ' . $endDateFmt);
        
        $startShort = $startCarbon->format('d/m/Y');
        $endShort = $endCarbon->format('d/m/Y');
        $periodShort = ($startShort === $endShort) ? $startShort : ($startShort . ' – ' . $endShort);
        
        $submittedDateTime = $latestPending->created_at
            ? \Carbon\Carbon::parse($latestPending->created_at)->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') . ' WIB'
            : '-';
        // Nama lampiran dokumen dari mitra (menampilkan judul file asli yang diinputkan mitra)
        $rawAtt = $latestPending->attachment_path ? basename($latestPending->attachment_path) : null;
        $attachmentName = $rawAtt ? (str_starts_with($rawAtt, 'leave_') ? ('Dokumen Pendukung.' . pathinfo($rawAtt, PATHINFO_EXTENSION)) : preg_replace('/_\d{10}(?=\.[^.]+$)/', '', $rawAtt)) : null;
    }
@endphp

@if ($latestPending)
    <!-- TOMBOL BUKA KEMBALI NOTIFIKASI (Hanya jika ada permohonan pending dan sempat ditutup manual) -->
    <button type="button" id="reopenNotificationBtn" onclick="openLeaveNotification()"
            class="hidden items-center gap-2.5 px-4 py-2.5 rounded-2xl bg-white border border-gray-100 shadow-[0_4px_20px_rgba(0,0,0,0.05)] hover:shadow-md hover:border-red-100 transition-all text-xs font-semibold text-[#2D2D2D] cursor-pointer group">
        <div class="w-7 h-7 rounded-lg bg-[#FFF9EB] text-[#D97706] flex items-center justify-center group-hover:scale-110 transition-transform">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4 text-[#EAB308]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
            </svg>
        </div>
        <span class="font-bold text-[#C12132]">
            Pengajuan Cuti ({{ $pendingCount }})
        </span>
        <span class="w-2 h-2 rounded-full bg-[#EAB308] animate-pulse"></span>
    </button>

    <!-- CARD NOTIFIKASI PENGAJUAN CUTI REAL DARI MITRA -->
    <div id="leaveRequestPopup" 
         class="w-full sm:w-[470px] bg-white rounded-3xl p-5 sm:p-6 shadow-[0_12px_40px_rgba(0,0,0,0.08)] border border-gray-100 transition-all duration-300 relative text-[#2D2D2D]">
        
        <!-- 1. Header Notifikasi -->
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-2xl bg-[#FFF9EB] flex items-center justify-center text-[#D97706] shrink-0">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-[#EAB308]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-bold text-[#2D2D2D] leading-tight">Pengajuan cuti masuk</h3>
                    <p class="text-[11px] text-[#8C8C8C] mt-0.5">Menunggu keputusan admin</p>
                </div>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span id="popupStatusBadge" class="px-3.5 py-1 rounded-full bg-[#FEF9E7] text-[#D97706] text-xs font-semibold whitespace-nowrap">
                    Menunggu ({{ $pendingCount }})
                </span>
                <button type="button" onclick="closeLeaveNotification()" class="p-1 text-gray-300 hover:text-gray-500 rounded-lg transition-colors cursor-pointer" title="Tutup Notifikasi">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- 2. Deskripsi Permohonan -->
        <div class="text-xs text-[#4A4A4A] leading-relaxed mt-3.5 space-y-0.5">
            <p>
                <strong class="text-[#2D2D2D]">{{ $latestPending->user->name }}</strong> mengajukan {{ strtolower($latestPending->leaveType->name ?? 'cuti') }} untuk tanggal {{ $periodFmt }}.
            </p>
            <p class="text-[#6D6D6D]">
                Total cuti terpakai: <span class="font-semibold text-[#2D2D2D]">{{ $usedQuota }} hari</span> dari {{ $maxQuota }} hari.
            </p>
        </div>

        <!-- 3. Timestamp & Link Toggle Detail -->
        <div class="text-xs text-[#8C8C8C] flex items-center justify-between mt-2.5">
            <div class="flex items-center gap-1.5">
                <span>{{ $submittedDateTime }}</span>
                <span>•</span>
                <button type="button" onclick="togglePopupDetails()" id="btnDetailToggle" class="text-[#C12132] font-semibold underline underline-offset-2 hover:text-[#9B0010] cursor-pointer transition-colors">
                    Lihat detail pengajuan
                </button>
            </div>

            @if ($pendingCount > 1)
                <button type="button" onclick="openCardModal('pending')" class="text-[11px] font-semibold text-[#C12132] hover:underline cursor-pointer">
                    +{{ $pendingCount - 1 }} lainnya &rarr;
                </button>
            @endif
        </div>

        <!-- 4. Bagian Rincian Tambahan (Muncul saat tombol 'Lihat detail pengajuan' diklik) -->
        <div id="popupDetailsExpanded" class="hidden mt-4 pt-4 border-t border-gray-100 space-y-3 text-xs">
            
            <!-- Pemohon -->
            <div class="grid grid-cols-[130px_1fr] items-center gap-2">
                <span class="text-[#5D5D5D]">Nama Pemohon</span>
                <span class="font-bold text-[#2D2D2D]">{{ $latestPending->user->name }}</span>
            </div>

            <!-- Jenis Cuti -->
            <div class="grid grid-cols-[130px_1fr] items-center gap-2">
                <span class="text-[#5D5D5D]">Jenis Cuti</span>
                <div>
                    <span class="inline-block px-3 py-0.5 rounded-lg border border-[#34D399] bg-[#ECFDF5]/50 text-[#10B981] font-semibold text-xs whitespace-nowrap">
                        {{ $latestPending->leaveType->name ?? 'Cuti Tahunan' }}
                    </span>
                </div>
            </div>

            <!-- Periode Cuti -->
            <div class="grid grid-cols-[130px_1fr] items-center gap-2">
                <span class="text-[#5D5D5D]">Periode Cuti</span>
                <span class="font-bold text-[#2D2D2D] whitespace-nowrap">{{ $periodFmt }}</span>
            </div>

            <!-- Durasi Cuti -->
            <div class="grid grid-cols-[130px_1fr] items-center gap-2">
                <span class="text-[#5D5D5D]">Durasi Cuti</span>
                <span class="font-bold text-[#2D2D2D]">{{ $latestPending->total_days }} Hari Kerja</span>
            </div>

            <!-- Keterangan -->
            <div class="grid grid-cols-[130px_1fr] items-center gap-2">
                <span class="text-[#5D5D5D]">Keterangan</span>
                <span class="font-semibold text-[#2D2D2D]">{{ $latestPending->reason ?? '-' }}</span>
            </div>

            <!-- Dokumen Pendukung -->
            @if ($attachmentName)
                <div class="grid grid-cols-[130px_1fr] items-center gap-2 pt-0.5">
                    <span class="text-[#5D5D5D]">Dokumen Pendukung</span>
                    <div class="p-2.5 rounded-xl border border-gray-200 bg-white flex items-center justify-between gap-3 hover:border-red-200 transition-colors shadow-xs">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-8 h-8 rounded-lg bg-red-50 flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5 text-[#C12132]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                </svg>
                            </div>
                            <div class="min-w-0">
                                <span class="font-semibold text-[#2D2D2D] block truncate text-xs">{{ $attachmentName }}</span>
                            </div>
                        </div>
                        <a href="{{ route('leave.attachment', $latestPending->id, false) }}" download="{{ $attachmentName }}" class="p-1 text-gray-400 hover:text-[#C12132] transition-colors shrink-0 cursor-pointer" title="Unduh {{ $attachmentName }}">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                        </a>
                    </div>
                </div>
            @endif

        </div>

        <!-- 5. Tiga Tombol Aksi: Setujui, Tunda, Tolak -->
        <div class="grid grid-cols-3 gap-3 pt-4 mt-1">
            <!-- Setujui (Hijau) -->
            <button type="button" onclick="submitLeaveApproval('{{ $latestPending->id }}', 'approve')"
                    id="btnApprovePopup"
                    class="w-full py-2.5 rounded-xl bg-[#E6F8F0] hover:bg-[#d1f2e4] text-[#10B981] font-bold text-xs transition-colors shadow-xs text-center cursor-pointer">
                Setujui
            </button>

            <!-- Tunda (Kuning) -->
            <button type="button" onclick="handleTundaAction()"
                    class="w-full py-2.5 rounded-xl bg-[#FEF9E7] hover:bg-[#fdf0cc] text-[#D97706] font-bold text-xs transition-colors shadow-xs text-center cursor-pointer">
                Tunda
            </button>

            <!-- Tolak (Merah) -->
            <button type="button" onclick="promptRejectLeave('{{ $latestPending->id }}')"
                    id="btnRejectPopup"
                    class="w-full py-2.5 rounded-xl bg-[#FDECEC] hover:bg-[#fcd7d7] text-[#DC2626] font-bold text-xs transition-colors shadow-xs text-center cursor-pointer">
                Tolak
            </button>
        </div>

    </div>
@else
    <!-- ICON NOTIFIKASI ADMIN (TETAP TAMPIL SAAT TIDAK ADA PENGAJUAN CUTI PENDING) -->
    <div class="relative shrink-0" x-data="{ openEmptyNotif: false }">
        <button @click="openEmptyNotif = !openEmptyNotif" type="button"
                class="relative w-11 h-11 bg-white border border-gray-100 shadow-sm text-gray-500 hover:bg-gray-50 rounded-2xl transition-colors cursor-pointer focus:outline-none flex items-center justify-center"
                title="Notifikasi Pengajuan Cuti">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-gray-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
            </svg>
        </button>

        <!-- Dropdown Keterangan Kosong -->
        <div x-show="openEmptyNotif"
             @click.away="openEmptyNotif = false"
             x-transition:enter="transition ease-out duration-100"
             x-transition:enter-start="transform opacity-0 scale-95"
             x-transition:enter-end="transform opacity-100 scale-100"
             x-transition:leave="transition ease-in duration-75"
             x-transition:leave-start="transform opacity-100 scale-100"
             x-transition:leave-end="transform opacity-0 scale-95"
             style="display: none;"
             class="absolute right-0 mt-2 w-80 bg-white rounded-2xl shadow-[0_10px_30px_rgba(0,0,0,0.1)] border border-gray-100 p-4 z-50 space-y-3">
            
            <div class="flex items-center justify-between pb-2 border-b border-gray-100">
                <h4 class="text-xs font-bold text-[#2D2D2D]">Notifikasi</h4>
                <span class="text-[10px] text-[#5D5D5D] bg-gray-100 px-2 py-0.5 rounded-full font-medium">Kosong</span>
            </div>

            <div class="py-5 px-3 text-center">
                <div class="w-10 h-10 rounded-full bg-gray-50 border border-gray-100 text-gray-400 flex items-center justify-center mx-auto mb-2.5">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                    </svg>
                </div>
                <p class="text-xs font-semibold text-[#2D2D2D]">Tidak Ada Pengajuan Cuti</p>
                <p class="text-[11px] text-[#5D5D5D] mt-1 leading-relaxed">
                    Saat ini belum ada pengajuan cuti yang menunggu keputusan admin.
                </p>
            </div>
        </div>
    </div>
@endif

<!-- MODAL ALASAN PENOLAKAN CUTI -->
<div id="rejectReasonModal" class="fixed inset-0 z-[100000] flex items-center justify-center bg-black/40 backdrop-blur-xs hidden transition-all">
    <div class="bg-white rounded-3xl p-6 w-full max-w-md shadow-2xl space-y-4">
        <div class="flex items-center justify-between">
            <h3 class="text-base font-bold text-[#2D2D2D]">Alasan Penolakan Cuti</h3>
            <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>
        <div>
            <textarea id="rejectionReasonInput" rows="3" placeholder="Masukkan alasan penolakan..." class="w-full bg-[#FFF5F6] text-[#2D2D2D] p-3 rounded-xl border border-red-100 text-xs focus:outline-none focus:ring-1 focus:ring-[#C12132]"></textarea>
            <p id="rejectErrorMsg" class="hidden text-xs text-red-500 mt-1">Alasan penolakan wajib diisi.</p>
        </div>
        <div class="flex justify-end gap-2 pt-2">
            <button type="button" onclick="closeRejectModal()" class="px-4 py-2 rounded-xl text-xs font-semibold text-gray-500 hover:bg-gray-100">Batal</button>
            <button type="button" onclick="confirmRejectLeave()" id="btnConfirmReject" class="px-5 py-2 rounded-xl text-xs font-bold bg-[#DC2626] text-white hover:bg-red-700 shadow-xs">Tolak Cuti</button>
        </div>
    </div>
</div>

<!-- SCRIPT INTERAKSI NOTIFIKASI -->
<script>
    let currentPendingRequestId = "{{ $latestPending->id ?? '' }}";
    const adminNotifStorageKey = 'wl_admin_notif_dismissed_id';
    let activeRejectId = null;
    const currentApplicantName = @json($latestPending->user->name ?? '');
    const currentApplicantPeriod = @json($periodShort ?? '');

    // Pertahankan status popup yang sudah ditutup/ditunda sampai ada pengajuan pending baru
    (function restoreAdminNotifState() {
        if (!currentPendingRequestId) return;
        const dismissedId = localStorage.getItem(adminNotifStorageKey);
        if (dismissedId === String(currentPendingRequestId)) {
            const card = document.getElementById('leaveRequestPopup');
            const reopenBtn = document.getElementById('reopenNotificationBtn');
            if (card) card.classList.add('hidden');
            if (reopenBtn) {
                reopenBtn.classList.remove('hidden');
                reopenBtn.classList.add('flex');
            }
        }
    })();

    // Tunda keputusan pengajuan cuti dan tutup sementara popup
    function handleTundaAction() {
        closeLeaveNotification();
        if (typeof showToastNotification === 'function') {
            showToastNotification('tunda', currentApplicantName, currentApplicantPeriod);
        }
    }

    // Tampilkan atau sembunyikan detail lengkap pengajuan di dalam popup
    function togglePopupDetails() {
        const details = document.getElementById('popupDetailsExpanded');
        const btn = document.getElementById('btnDetailToggle');
        
        if (!details) return;
        if (details.classList.contains('hidden')) {
            details.classList.remove('hidden');
            btn.innerText = 'Sembunyikan detail';
        } else {
            details.classList.add('hidden');
            btn.innerText = 'Lihat detail pengajuan';
        }
    }

    // Tutup popup notifikasi dan simpan statusnya agar tidak muncul ulang saat refresh
    function closeLeaveNotification() {
        const card = document.getElementById('leaveRequestPopup');
        const reopenBtn = document.getElementById('reopenNotificationBtn');
        if (card) { card.classList.add('hidden'); }
        if (reopenBtn) {
            reopenBtn.classList.remove('hidden');
            reopenBtn.classList.add('flex');
        }
        if (currentPendingRequestId) {
            localStorage.setItem(adminNotifStorageKey, String(currentPendingRequestId));
        }
    }

    // Buka kembali popup notifikasi pengajuan cuti yang sebelumnya ditutup
    function openLeaveNotification() {
        const card = document.getElementById('leaveRequestPopup');
        const reopenBtn = document.getElementById('reopenNotificationBtn');
        if (card) {
            card.classList.remove('hidden');
            if (reopenBtn) {
                reopenBtn.classList.add('hidden');
                reopenBtn.classList.remove('flex');
            }
        }
        localStorage.removeItem(adminNotifStorageKey);
    }

    // Setujui Cuti Mitra
    async function submitLeaveApproval(requestId, action) {
        const btn = document.getElementById('btnApprovePopup');
        if (btn) {
            btn.disabled = true;
            btn.innerText = 'Memproses...';
        }

        try {
            const response = await fetch(`/admin/approvals/${requestId}/approve`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ note: 'Disetujui via notifikasi admin.' })
            });

            if (response.status === 419) {
                alert('Sesi Anda telah kedaluwarsa demi keamanan. Halaman akan dimuat ulang...');
                window.location.reload();
                return;
            }

            const result = await response.json();
            if (response.ok && result.status === 'success') {
                sessionStorage.setItem('workleave_toast', JSON.stringify({
                    action: 'setujui',
                    name: currentApplicantName,
                    period: currentApplicantPeriod
                }));
                if (typeof showToastNotification === 'function') {
                    showToastNotification('setujui', currentApplicantName, currentApplicantPeriod);
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                alert(result.message || 'Gagal menyetujui cuti.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'Setujui';
                }
                // Muat ulang jika data sudah berubah status
                if (result.message && result.message.includes('pending')) {
                    setTimeout(() => window.location.reload(), 800);
                }
            }
        } catch (e) {
            console.error(e);
            alert('Terjadi kesalahan jaringan.');
            if (btn) {
                btn.disabled = false;
                btn.innerText = 'Setujui';
            }
        }
    }

    // Tolak Cuti Mitra
    function promptRejectLeave(requestId) {
        activeRejectId = requestId;
        const modal = document.getElementById('rejectReasonModal');
        const input = document.getElementById('rejectionReasonInput');
        const errMsg = document.getElementById('rejectErrorMsg');
        if (errMsg) errMsg.classList.add('hidden');
        if (input) input.value = '';
        if (modal) modal.classList.remove('hidden');
    }

    // Tutup modal input alasan penolakan cuti
    function closeRejectModal() {
        const modal = document.getElementById('rejectReasonModal');
        if (modal) modal.classList.add('hidden');
        activeRejectId = null;
    }

    // Kirim keputusan penolakan beserta alasannya ke server
    async function confirmRejectLeave() {
        const input = document.getElementById('rejectionReasonInput');
        const reason = input ? input.value.trim() : '';
        const errMsg = document.getElementById('rejectErrorMsg');
        const btn = document.getElementById('btnConfirmReject');

        if (!reason) {
            if (errMsg) errMsg.classList.remove('hidden');
            return;
        }

        if (btn) {
            btn.disabled = true;
            btn.innerText = 'Menolak...';
        }

        try {
            const response = await fetch(`/admin/approvals/${activeRejectId}/reject`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ rejection_reason: reason })
            });

            if (response.status === 419) {
                alert('Sesi Anda telah kedaluwarsa demi keamanan. Halaman akan dimuat ulang...');
                window.location.reload();
                return;
            }

            const result = await response.json();
            if (response.ok && result.status === 'success') {
                closeRejectModal();
                sessionStorage.setItem('workleave_toast', JSON.stringify({
                    action: 'tolak',
                    name: currentApplicantName,
                    period: currentApplicantPeriod
                }));
                if (typeof showToastNotification === 'function') {
                    showToastNotification('tolak', currentApplicantName, currentApplicantPeriod);
                }
                setTimeout(() => window.location.reload(), 600);
            } else {
                alert(result.message || 'Gagal menolak cuti.');
                if (btn) {
                    btn.disabled = false;
                    btn.innerText = 'Tolak Cuti';
                }
                // Muat ulang jika status pengajuan sudah berubah
                if (result.message && result.message.includes('pending')) {
                    setTimeout(() => window.location.reload(), 800);
                }
            }
        } catch (e) {
            console.error(e);
            alert('Terjadi kesalahan jaringan.');
            if (btn) {
                btn.disabled = false;
                btn.innerText = 'Tolak Cuti';
            }
        }
    }

    // Polling berkala (setiap 8 detik) untuk memeriksa apakah ada permohonan cuti baru masuk dari mitra
    setInterval(async () => {
        try {
            const res = await fetch("{{ route('admin.pending.notifications') }}", {
                headers: { 'Accept': 'application/json' }
            });
            if (res.ok) {
                const json = await res.json();
                const latestId = json.data && json.data.length > 0 ? String(json.data[0].id) : '';
                const newCount = json.count ?? 0;
                // Jika ID pengajuan cuti pending atau jumlah pending berubah, refresh dashboard otomatis
                if (latestId !== String(currentPendingRequestId) || (currentPendingRequestId === '' && newCount > 0)) {
                    window.location.reload();
                }
            }
        } catch (err) {
            // silent fail on network hiccups
        }
    }, 8000);
</script>
