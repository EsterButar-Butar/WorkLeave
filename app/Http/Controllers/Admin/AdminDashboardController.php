<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\HolidayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    // Tampilkan halaman utama dashboard admin
    public function index(): View
    {
        $todayDate = now()->toDateString();

        // Data dashboard Admin disimpan selama 2 menit.
        // Tanggal dimasukkan ke key karena data cuti aktif bergantung
        // pada tanggal hari ini.
        $cacheKey = "admin_blade_dashboard_{$todayDate}";

        $dashboardData = Cache::remember(
            $cacheKey,
            now()->addMinutes(2),
            function () use ($todayDate) {

                // 1. Data pegawai aktif
                $dbEmployees = User::where('role', 'mitra')
                    ->whereRaw('is_active IS TRUE')
                    ->orderBy('name', 'asc')
                    ->get();

                // 2. Data cuti yang disetujui
                $dbApproved = LeaveRequest::with(['user', 'leaveType'])
                    ->where('status', LeaveStatus::APPROVED)
                    ->latest()
                    ->get();

                // 3. Data pengajuan yang menunggu persetujuan
                $dbPending = LeaveRequest::with(['user', 'leaveType'])
                    ->where('status', LeaveStatus::PENDING)
                    ->latest()
                    ->get();

                // 4. Data pengajuan yang ditolak
                $dbRejected = LeaveRequest::with(['user', 'leaveType'])
                    ->where('status', LeaveStatus::REJECTED)
                    ->latest()
                    ->get();

                // 5. Data pegawai yang sedang cuti hari ini
                $dbTodayLeaves = LeaveRequest::with(['user', 'leaveType'])
                    ->where('status', LeaveStatus::APPROVED)
                    ->whereDate('start_date', '<=', $todayDate)
                    ->whereDate('end_date', '>=', $todayDate)
                    ->orderBy('start_date', 'asc')
                    ->get();

                return [
                    'dbEmployees' => $dbEmployees,
                    'dbApproved' => $dbApproved,
                    'dbPending' => $dbPending,
                    'dbRejected' => $dbRejected,
                    'dbTodayLeaves' => $dbTodayLeaves,
                ];
            }
        );

        return view('admin.dashboard.index', $dashboardData);
    }

    // Endpoint API polling untuk notifikasi pengajuan cuti baru
    public function pendingNotifications(): \Illuminate\Http\JsonResponse
    {
        $pending = Cache::remember(
            'admin_pending_notifications',
            now()->addSeconds(15),
            function () {
                return LeaveRequest::with(['user', 'leaveType'])
                    ->where('status', LeaveStatus::PENDING)
                    ->latest()
                    ->get();
            }
        );

        return response()->json([
            'status' => 'success',
            'count' => $pending->count(),
            'data' => $pending,
        ]);
    }

    // Tampilkan riwayat pengajuan cuti pegawai / mitra
    public function employeeHistory(?string $identifier = null): View
    {
        \Carbon\Carbon::setLocale('id');

        // Cari pegawai berdasarkan ID atau nama
        $employee = null;

        if ($identifier) {
            if (is_numeric($identifier)) {
                $employee = User::find($identifier);
            }

            if (!$employee) {
                $employee = User::whereRaw(
                    'LOWER(name) LIKE ?',
                    ['%' . strtolower(trim($identifier)) . '%']
                )
                    ->orWhereRaw(
                        'LOWER(email) LIKE ?',
                        ['%' . strtolower(trim($identifier)) . '%']
                    )
                    ->first();
            }
        }

        // Jika tidak ada identifier, ambil mitra pertama
        if (!$employee) {
            $employee = User::where('role', 'mitra')
                ->orderBy('name', 'asc')
                ->first();
        }

        $employeeName = $employee
            ? $employee->name
            : ($identifier ? ucfirst($identifier) : 'Pegawai');

        // Ambil riwayat cuti pegawai
        $records = [];

        if ($employee) {
            $dbReqs = LeaveRequest::with('leaveType')
                ->where('user_id', $employee->id)
                ->latest()
                ->get();

            foreach ($dbReqs as $r) {
                $startCarbon = \Carbon\Carbon::parse($r->start_date)->locale('id');
                $endCarbon = \Carbon\Carbon::parse($r->end_date)->locale('id');

                $appliedCarbon = ($r->created_at
                    ? \Carbon\Carbon::parse($r->created_at)
                    : $startCarbon)->locale('id');

                $startDayName = $startCarbon->translatedFormat('l');
                $endDayName = $endCarbon->translatedFormat('l');
                $appliedDay = $appliedCarbon->translatedFormat('l, d/m/Y');

                $daysLabel = ($r->start_date === $r->end_date)
                    ? $startDayName
                    : "{$startDayName} – {$endDayName}";

                $periodStr = ($r->start_date === $r->end_date)
                    ? $startCarbon->format('d/m/Y')
                    : $startCarbon->format('d/m/Y') . ' – '
                        . $endCarbon->format('d/m/Y');

                $statusVal = $r->status->value ?? $r->status;

                $statusBadge = match ($statusVal) {
                    'approved' => [
                        'label' => 'Disetujui',
                        'bg' => 'bg-[#E6F8F0]',
                        'text' => 'text-[#10B981]'
                    ],
                    'rejected' => [
                        'label' => 'Ditolak',
                        'bg' => 'bg-[#FDECEC]',
                        'text' => 'text-[#DC2626]'
                    ],
                    default => [
                        'label' => 'Menunggu',
                        'bg' => 'bg-[#FEF9E7]',
                        'text' => 'text-[#D97706]'
                    ],
                };

                $records[] = [
                    'id' => $r->id,
                    'type' => $r->leaveType->name ?? 'Cuti Tahunan',
                    'accent' => ($r->leaveType
                        && str_contains(strtolower($r->leaveType->name), 'sakit'))
                            ? 'bg-rose-500'
                            : 'bg-blue-500',
                    'start' => $startCarbon->format('d/m/Y'),
                    'end' => $endCarbon->format('d/m/Y'),
                    'days_name' => $daysLabel,
                    'period' => $periodStr,
                    'duration' => ($r->total_days ?? 1) . ' hari',
                    'applied' => $appliedDay,
                    'status' => $statusBadge['label'],
                    'status_bg' => $statusBadge['bg'],
                    'status_text' => $statusBadge['text'],
                    'note' => $r->reason ?? '-',
                    'file' => $r->attachment_path
                        ? preg_replace(
                            '/_\d{10}(?=\.[^.]+$)/',
                            '',
                            basename($r->attachment_path)
                        )
                        : null,
                    'file_url' => $r->attachment_path
                        ? route('leave.attachment', $r->id)
                        : null,
                    'is_real' => true,
                ];
            }
        }

        // Ringkasan kuota cuti pegawai
        $currentYear = (int) date('Y');

        $annualBalance = $employee
            ? \App\Models\LeaveBalance::where('user_id', $employee->id)
                ->where('year', $currentYear)
                ->whereHas('leaveType', fn ($q) => $q->where('code', 'ANNUAL'))
                ->first()
            : null;

        $hakCuti = $annualBalance->initial_quota ?? 12;

        $cutiTerpakai = $annualBalance->used_quota ?? (
            $employee
                ? LeaveRequest::where('user_id', $employee->id)
                    ->where('status', LeaveStatus::APPROVED)
                    ->whereYear('start_date', $currentYear)
                    ->whereHas('leaveType', fn ($q) => $q->where('code', 'ANNUAL'))
                    ->sum('total_days')
                : 0
        );

        $sisaCuti = $annualBalance->remaining_quota
            ?? max(0, $hakCuti - $cutiTerpakai);

        $cutiSakit = $employee
            ? LeaveRequest::where('user_id', $employee->id)
                ->where('status', LeaveStatus::APPROVED)
                ->whereYear('start_date', $currentYear)
                ->whereHas('leaveType', fn ($q) => $q->where('code', 'SICK'))
                ->sum('total_days')
            : 0;

        $hasMaternity = $employee
            ? LeaveRequest::where('user_id', $employee->id)
                ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
                ->exists()
            : false;

        $maternityBalance = $employee
            ? \App\Models\LeaveBalance::where('user_id', $employee->id)
                ->where('year', $currentYear)
                ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
                ->first()
            : null;

        $jatahBersalin = $hasMaternity
            ? ($maternityBalance->initial_quota ?? 90)
            : '-';

        return view('admin.employee.history', [
            'name' => $employeeName,
            'employee' => $employee,
            'records' => $records,
            'quota' => [
                'hak' => $hakCuti,
                'terpakai' => $cutiTerpakai,
                'sisa' => $sisaCuti,
                'sakit' => $cutiSakit,
                'bersalin' => $jatahBersalin,
            ],
        ]);
    }

    /**
     * Redirect shortcut menu approvals ke daftar pengajuan pending di dashboard admin
     */
    public function approvalsRedirect(): RedirectResponse
    {
        return redirect()->route('admin.dashboard', ['tab' => 'pending']);
    }

    /**
     * Tampilkan halaman utama kalender cuti admin
     */
    public function calendar(): View
    {
        return view('admin.kalender.index');
    }

    /**
     * Tampilkan halaman panduan update kalender cuti admin
     */
    public function calendarGuide(): View
    {
        return view('admin.kalender.panduan');
    }

    /**
     * Simpan penyesuaian hari libur atau cuti bersama oleh admin
     * Menghapus cache kalender nasional tahun terkait dan menyinkronkannya ke seluruh sistem
     */
    public function saveHoliday(Request $request, HolidayService $holidayService): JsonResponse
    {
        // Validasi payload data penyesuaian tanggal dari frontend
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'name' => 'required|string|max:150',
            'is_cuti' => 'required|boolean',
        ]);

        $date = $request->input('date');
        $name = $request->input('name');
        $isCuti = (bool) $request->input('is_cuti');

        // Simpan ke storage custom holidays dan hapus cache tahun terkait
        $success = $holidayService->saveCustomHoliday($date, $name, $isCuti);

        return response()->json([
            'success' => $success,
            'message' => 'Hari libur berhasil disimpan dan disinkronkan ke seluruh sistem.',
            'holiday' => [
                'date' => $date,
                'name' => $name,
                'is_cuti' => $isCuti,
            ]
        ]);
    }

    /**
     * Hapus penyesuaian hari libur oleh admin dan kembalikan statusnya ke hari kerja normal
     */
    public function deleteHoliday(Request $request, HolidayService $holidayService): JsonResponse
    {
        // Validasi tanggal yang akan dihapus
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);

        $date = $request->input('date');

        // Hapus dari custom holidays dan tandai sebagai hari kerja normal jika ada di API SKB bawaan
        $success = $holidayService->deleteCustomHoliday($date, true);

        return response()->json([
            'success' => $success,
            'message' => 'Hari libur berhasil dihapus dan dikembalikan menjadi hari kerja normal.',
            'date' => $date,
        ]);
    }

    /**
     * Ambil seluruh riwayat hari libur kustom yang telah diatur oleh admin
     */
    public function customHolidays(HolidayService $holidayService): JsonResponse
    {
        return response()->json($holidayService->getCustomHolidays());
    }
}
