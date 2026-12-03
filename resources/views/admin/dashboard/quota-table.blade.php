<!-- TABEL SISA KUOTA CUTI PEGAWAI SESUAI DATABASE -->
<div class="bg-white rounded-2xl p-6 border border-gray-100 shadow-[0_2px_12px_rgba(0,0,0,0.02)]">
    <!-- Header Tabel & Tombol Download Rekap Tahunan -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 mb-2 border-b border-gray-100">
        <div>
            <h2 class="text-sm font-bold text-[#2D2D2D]">Daftar Mitra &amp; Sisa Kuota Cuti</h2>
            <p class="text-[11px] text-[#8C8C8C] mt-0.5">Rekap riwayat cuti tahun {{ date('Y') }} (otomatis reset setiap ganti tahun)</p>
        </div>
        <a href="{{ route('admin.employees.export', [], false) }}"
           download
           class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 rounded-xl bg-[#FFF5F6] hover:bg-[#C12132] text-[#C12132] hover:text-white border border-red-100 text-xs font-semibold transition-colors shrink-0 shadow-2xs">
            <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
            </svg>
            <span>Download Rekap {{ date('Y') }}</span>
        </a>
    </div>

    <!-- Banner Status Aksi Kelola Mitra -->
    <div id="mitraActionAlert" class="hidden mb-4 px-4 py-3 rounded-xl text-xs font-medium border flex items-center justify-between gap-2"></div>

    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="border-b border-gray-100 text-xs font-semibold text-[#2D2D2D]">
                    <th class="pb-4 px-3 text-center w-12">No</th>
                    <th class="pb-4 px-4">Nama Pegawai</th>
                    <th class="pb-4 px-4 text-center">Sisa Cuti Tahunan</th>
                    <th class="pb-4 px-4 text-center">Sisa Cuti Sakit</th>
                    <th class="pb-4 px-4 text-center">Sisa Cuti Bersalin</th>
                    <th class="pb-4 px-4 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-50 text-xs text-[#2D2D2D]">
                @php
                    $counter = 1;
                @endphp

                @forelse($employeeQuotas ?? [] as $row)
                    @php
                        $employee = $row['employee'];
                        $annualRemaining = (int) ($row['annual_remaining'] ?? 12);
                        $annualInitial = (int) ($row['annual_initial'] ?? 12);
                        $sickRemaining = (int) ($row['sick_remaining'] ?? 7);
                        $sickInitial = (int) ($row['sick_initial'] ?? 7);
                        $maternityRemaining = (int) ($row['maternity_remaining'] ?? 90);
                        $maternityInitial = (int) ($row['maternity_initial'] ?? 90);
                        $maternityUsed = (int) ($row['maternity_used'] ?? 0);
                        $hasMaternity = (bool) ($row['has_maternity'] ?? false);
                        $maternityResetDate = $row['maternity_reset_date'] ?? null;
                    @endphp
                    <tr class="hover:bg-[#FFF5F6]/40 transition-colors">
                        <td class="py-4 px-3 text-center text-[#5D5D5D]">{{ $counter++ }}</td>
                        <td class="py-4 px-4 whitespace-nowrap">
                            <span class="font-semibold text-[#2D2D2D] block">{{ $employee->name }}</span>
                            <span class="text-[11px] text-[#8C8C8C] block">{{ $employee->email }}</span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-semibold {{ $annualRemaining === 0 ? 'bg-red-50 text-[#DC2626]' : 'bg-blue-50/70 text-[#2563EB]' }}">
                                {{ $annualRemaining }} / {{ $annualInitial }} hari
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-semibold {{ $sickRemaining === 0 ? 'bg-red-50 text-[#DC2626]' : 'bg-emerald-50/70 text-[#059669]' }}">
                                {{ $sickRemaining }} / {{ $sickInitial }} hari
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            @if(!$hasMaternity)
                                <span class="text-gray-400 font-normal">-</span>
                            @elseif($maternityRemaining === 0)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-semibold bg-red-50 text-[#DC2626]"
                                      title="{{ $maternityResetDate ? 'Reset otomatis menjadi 90 hari pada ' . $maternityResetDate : 'Dalam masa tunggu 90 hari cuti bersalin' }}">
                                    0 / {{ $maternityInitial }} hari
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg font-semibold bg-amber-50/80 text-[#B45309]"
                                      title="Kuota cuti bersalin tersedia (reset otomatis 90 hari setelah tanggal mulai pengajuan)">
                                    {{ $maternityRemaining }} / {{ $maternityInitial }} hari
                                </span>
                            @endif
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <a href="{{ url('/admin/employee/' . $employee->id) }}" data-riwayat-modal
                                    class="inline-block px-3.5 py-1.5 rounded-lg border border-[#48BB88] text-[#48BB88] hover:bg-[#48BB88] hover:text-white font-medium text-xs transition-all shadow-2xs cursor-pointer">
                                    Detail
                                </a>
                                <button type="button"
                                    onclick="openEditMitraModal({{ $employee->id }}, {{ \Illuminate\Support\Js::from($employee->name) }}, {{ \Illuminate\Support\Js::from($employee->email) }})"
                                    title="Edit Mitra"
                                    class="inline-flex items-center justify-center p-1.5 rounded-lg border border-blue-200 text-[#2563EB] hover:bg-[#2563EB] hover:text-white transition-all shadow-2xs cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125" />
                                    </svg>
                                </button>
                                <button type="button"
                                    onclick="openDeleteMitraModal({{ $employee->id }}, {{ \Illuminate\Support\Js::from($employee->name) }})"
                                    title="Hapus Mitra"
                                    class="inline-flex items-center justify-center p-1.5 rounded-lg border border-red-200 text-[#DC2626] hover:bg-[#DC2626] hover:text-white transition-all shadow-2xs cursor-pointer">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-12 text-center text-gray-400">
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <svg class="w-8 h-8 text-gray-300" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                        d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                </svg>
                                <span class="text-xs">Belum ada pegawai/mitra yang terdaftar.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL EDIT DATA MITRA -->
<div id="editMitraModal" class="hidden fixed inset-0 z-[9998] items-center justify-center bg-black/50 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="editMitraTitle">
    <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
            <h3 id="editMitraTitle" class="text-base font-bold text-[#2D2D2D]">Edit Data Mitra</h3>
            <button type="button" onclick="closeEditMitraModal()" class="text-gray-400 hover:text-gray-600 p-1 cursor-pointer">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <form id="editMitraForm" onsubmit="submitEditMitra(event)" class="p-6 space-y-4">
            <input type="hidden" id="editMitraId">
            <div id="editMitraError" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs"></div>

            <div>
                <label for="editMitraName" class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">Nama Lengkap</label>
                <input type="text" id="editMitraName" required maxlength="255"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-[#2D2D2D] focus:outline-none focus:border-[#C12132] focus:ring-2 focus:ring-[#C12132]/15">
            </div>

            <div>
                <label for="editMitraEmail" class="block text-xs font-semibold text-[#2D2D2D] mb-1.5">Alamat Email</label>
                <input type="email" id="editMitraEmail" required maxlength="255"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-gray-200 text-xs text-[#2D2D2D] focus:outline-none focus:border-[#C12132] focus:ring-2 focus:ring-[#C12132]/15">
            </div>

            <div class="flex items-center justify-end gap-2.5 pt-2">
                <button type="button" onclick="closeEditMitraModal()"
                    class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-[#5D5D5D] transition-colors cursor-pointer">
                    Batal
                </button>
                <button type="submit" id="editMitraSubmitBtn"
                    class="px-5 py-2 rounded-xl bg-[#C12132] hover:bg-[#9B0010] text-white text-xs font-semibold transition-colors cursor-pointer">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KONFIRMASI HAPUS MITRA -->
<div id="deleteMitraModal" class="hidden fixed inset-0 z-[9998] items-center justify-center bg-black/50 backdrop-blur-sm p-4" role="dialog" aria-modal="true" aria-labelledby="deleteMitraTitle">
    <div class="bg-white rounded-2xl w-full max-w-md shadow-2xl border border-gray-100 overflow-hidden p-6 space-y-4">
        <div class="flex items-start gap-3.5">
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-[#DC2626] flex items-center justify-center shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </div>
            <div>
                <h3 id="deleteMitraTitle" class="text-base font-bold text-[#2D2D2D]">Hapus Akun Mitra?</h3>
                <p class="text-xs text-[#5D5D5D] mt-1 leading-relaxed">
                    Anda yakin ingin menghapus akun <strong id="deleteMitraNameLabel" class="text-[#2D2D2D]"></strong>? Seluruh data kuota dan riwayat cuti mitra ini juga akan dihapus permanen.
                </p>
            </div>
        </div>
        <div id="deleteMitraError" class="hidden p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs"></div>
        <input type="hidden" id="deleteMitraId">
        <div class="flex items-center justify-end gap-2.5 pt-1">
            <button type="button" onclick="closeDeleteMitraModal()"
                class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-[#5D5D5D] transition-colors cursor-pointer">
                Batal
            </button>
            <button type="button" id="deleteMitraConfirmBtn" onclick="confirmDeleteMitra()"
                class="px-5 py-2 rounded-xl bg-[#DC2626] hover:bg-red-700 text-white text-xs font-semibold transition-colors cursor-pointer">
                Ya, Hapus Mitra
            </button>
        </div>
    </div>
</div>

<script>
    // Buka modal edit data mitra dengan nilai awal nama dan email
    function openEditMitraModal(id, name, email) {
        document.getElementById('editMitraId').value = id;
        document.getElementById('editMitraName').value = name || '';
        document.getElementById('editMitraEmail').value = email || '';
        const errBox = document.getElementById('editMitraError');
        errBox.classList.add('hidden');
        errBox.textContent = '';

        const modal = document.getElementById('editMitraModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    // Tutup modal edit data mitra
    function closeEditMitraModal() {
        const modal = document.getElementById('editMitraModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Kirim perubahan data mitra ke server dan muat ulang tabel
    async function submitEditMitra(event) {
        event.preventDefault();
        const id = document.getElementById('editMitraId').value;
        const name = document.getElementById('editMitraName').value.trim();
        const email = document.getElementById('editMitraEmail').value.trim();
        const submitBtn = document.getElementById('editMitraSubmitBtn');
        const errBox = document.getElementById('editMitraError');

        errBox.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Menyimpan...';

        try {
            const response = await fetch(`/admin/employees/${encodeURIComponent(id)}`, {
                method: 'PUT',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ name, email })
            });

            const result = await response.json();
            if (response.ok && result.status === 'success') {
                sessionStorage.setItem('workleave_mitra_alert', JSON.stringify({
                    type: 'success',
                    message: result.message || 'Data mitra berhasil diperbarui.'
                }));
                window.location.reload();
                return;
            }

            const errorMsg = result.errors
                ? Object.values(result.errors).flat().join(' ')
                : (result.message || 'Gagal memperbarui data mitra.');
            errBox.textContent = errorMsg;
            errBox.classList.remove('hidden');
        } catch (err) {
            errBox.textContent = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
            errBox.classList.remove('hidden');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Simpan Perubahan';
        }
    }

    // Buka modal konfirmasi hapus akun mitra
    function openDeleteMitraModal(id, name) {
        document.getElementById('deleteMitraId').value = id;
        document.getElementById('deleteMitraNameLabel').textContent = name || 'mitra ini';
        const errBox = document.getElementById('deleteMitraError');
        errBox.classList.add('hidden');
        errBox.textContent = '';

        const modal = document.getElementById('deleteMitraModal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    // Tutup modal konfirmasi hapus akun mitra
    function closeDeleteMitraModal() {
        const modal = document.getElementById('deleteMitraModal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    // Eksekusi penghapusan akun mitra melalui endpoint admin
    async function confirmDeleteMitra() {
        const id = document.getElementById('deleteMitraId').value;
        const confirmBtn = document.getElementById('deleteMitraConfirmBtn');
        const errBox = document.getElementById('deleteMitraError');

        errBox.classList.add('hidden');
        confirmBtn.disabled = true;
        confirmBtn.textContent = 'Menghapus...';

        try {
            const response = await fetch(`/admin/employees/${encodeURIComponent(id)}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });

            const result = await response.json();
            if (response.ok && result.status === 'success') {
                sessionStorage.setItem('workleave_mitra_alert', JSON.stringify({
                    type: 'success',
                    message: result.message || 'Akun mitra berhasil dihapus.'
                }));
                window.location.reload();
                return;
            }

            errBox.textContent = result.message || 'Gagal menghapus akun mitra.';
            errBox.classList.remove('hidden');
        } catch (err) {
            errBox.textContent = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
            errBox.classList.remove('hidden');
        } finally {
            confirmBtn.disabled = false;
            confirmBtn.textContent = 'Ya, Hapus Mitra';
        }
    }

    // Tampilkan notifikasi hasil edit/hapus mitra setelah reload halaman
    document.addEventListener('DOMContentLoaded', function () {
        const saved = sessionStorage.getItem('workleave_mitra_alert');
        if (!saved) return;
        sessionStorage.removeItem('workleave_mitra_alert');

        try {
            const payload = JSON.parse(saved);
            const alertBox = document.getElementById('mitraActionAlert');
            if (!alertBox || !payload?.message) return;

            alertBox.className = 'mb-4 px-4 py-3 rounded-xl text-xs font-medium border bg-[#E6F8F0] border-emerald-200 text-emerald-800 flex items-center justify-between gap-2';
            alertBox.innerHTML = '';

            const textSpan = document.createElement('span');
            textSpan.textContent = payload.message;
            const closeBtn = document.createElement('button');
            closeBtn.type = 'button';
            closeBtn.className = 'text-emerald-600 hover:text-emerald-900 font-bold px-1 cursor-pointer';
            closeBtn.textContent = '✕';
            closeBtn.onclick = () => alertBox.classList.add('hidden');

            alertBox.appendChild(textSpan);
            alertBox.appendChild(closeBtn);
        } catch (e) {
            // Abaikan error parse sessionStorage
        }
    });
</script>
