<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\HolidayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    // Tampilkan halaman utama dashboard admin dengan caching
    public function index(): View
    {
        $todayDate = now()->toDateString();
        $currentYear = (int) now()->format('Y');
        $cacheKey = "admin_blade_dashboard_{$todayDate}";

        $dashboardData = Cache::remember(
            $cacheKey,
            now()->addMinutes(2),
            fn () => $this->buildDashboardData($todayDate, $currentYear)
        );

        if (!isset($dashboardData['employeeQuotas'])) {
            Cache::forget($cacheKey);
            $dashboardData = Cache::remember(
                $cacheKey,
                now()->addMinutes(2),
                fn () => $this->buildDashboardData($todayDate, $currentYear)
            );
        }

        return view('admin.dashboard.index', $dashboardData);
    }

    // Endpoint API polling untuk notifikasi pengajuan cuti baru
    public function pendingNotifications(): JsonResponse
    {
        $pending = Cache::remember(
            'admin_pending_notifications',
            now()->addSeconds(15),
            fn () => LeaveRequest::with(['user', 'leaveType'])
                ->where('status', LeaveStatus::PENDING)
                ->latest()
                ->get()
        );

        return response()->json([
            'status' => 'success',
            'count' => $pending->count(),
            'data' => $pending,
        ]);
    }

    // Tampilkan riwayat pengajuan cuti dan ringkasan kuota pegawai
    public function employeeHistory(?string $identifier = null): View
    {
        Carbon::setLocale('id');

        $employee = $this->findEmployee($identifier);
        $employeeName = $employee
            ? $employee->name
            : ($identifier ? ucfirst($identifier) : 'Pegawai');
        $currentYear = (int) date('Y');

        return view('admin.employee.history', [
            'name' => $employeeName,
            'employee' => $employee,
            'records' => $employee ? $this->formatEmployeeLeaveRecords($employee) : [],
            'quota' => $this->buildEmployeeQuotaSummary($employee, $currentYear),
        ]);
    }

    // Redirect shortcut menu approvals ke modal pending di dashboard admin
    public function approvalsRedirect(): RedirectResponse
    {
        return redirect()->route('admin.dashboard', ['tab' => 'pending']);
    }

    // Tampilkan halaman utama kalender cuti admin
    public function calendar(): View
    {
        return view('admin.kalender.index');
    }

    // Tampilkan halaman panduan update kalender cuti admin
    public function calendarGuide(): View
    {
        return view('admin.kalender.panduan');
    }

    // Simpan penyesuaian hari libur atau cuti bersama oleh admin
    public function saveHoliday(Request $request, HolidayService $holidayService): JsonResponse
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
            'name' => 'required|string|max:150',
            'is_cuti' => 'required|boolean',
        ]);

        $date = $request->input('date');
        $name = $request->input('name');
        $isCuti = (bool) $request->input('is_cuti');

        $success = $holidayService->saveCustomHoliday($date, $name, $isCuti);

        return response()->json([
            'success' => $success,
            'message' => 'Hari libur berhasil disimpan dan disinkronkan ke seluruh sistem.',
            'holiday' => [
                'date' => $date,
                'name' => $name,
                'is_cuti' => $isCuti,
            ],
        ]);
    }

    // Hapus penyesuaian hari libur dan kembalikan ke hari kerja normal
    public function deleteHoliday(Request $request, HolidayService $holidayService): JsonResponse
    {
        $request->validate([
            'date' => 'required|date_format:Y-m-d',
        ]);

        $date = $request->input('date');
        $success = $holidayService->deleteCustomHoliday($date, true);

        return response()->json([
            'success' => $success,
            'message' => 'Hari libur berhasil dihapus dan dikembalikan menjadi hari kerja normal.',
            'date' => $date,
        ]);
    }

    // Ambil seluruh daftar hari libur kustom yang diatur admin
    public function customHolidays(HolidayService $holidayService): JsonResponse
    {
        return response()->json($holidayService->getCustomHolidays());
    }

    // Kumpulkan seluruh data agregasi untuk halaman dashboard admin
    private function buildDashboardData(string $todayDate, int $currentYear): array
    {
        $dbEmployees = User::where('role', 'mitra')
            ->whereRaw('is_active IS TRUE')
            ->orderBy('name', 'asc')
            ->get();

        $dbApproved = LeaveRequest::with(['user', 'leaveType'])
            ->where('status', LeaveStatus::APPROVED)
            ->latest()
            ->get();

        $dbPending = LeaveRequest::with(['user', 'leaveType'])
            ->where('status', LeaveStatus::PENDING)
            ->latest()
            ->get();

        $dbRejected = LeaveRequest::with(['user', 'leaveType'])
            ->where('status', LeaveStatus::REJECTED)
            ->latest()
            ->get();

        $dbTodayLeaves = LeaveRequest::with(['user', 'leaveType'])
            ->where('status', LeaveStatus::APPROVED)
            ->whereDate('start_date', '<=', $todayDate)
            ->whereDate('end_date', '>=', $todayDate)
            ->orderBy('start_date', 'asc')
            ->get();

        $allBalancesThisYear = LeaveBalance::with('leaveType')
            ->where('year', $currentYear)
            ->get();

        $employeeQuotas = $this->buildEmployeeQuotas(
            $dbEmployees,
            $allBalancesThisYear,
            $dbApproved,
            $currentYear
        );

        $latestPendingBalance = $this->resolveLatestPendingBalance(
            $dbPending->first(),
            $allBalancesThisYear,
            $currentYear
        );

        return [
            'dbEmployees' => $dbEmployees,
            'dbApproved' => $dbApproved,
            'dbPending' => $dbPending,
            'dbRejected' => $dbRejected,
            'dbTodayLeaves' => $dbTodayLeaves,
            'employeeQuotas' => $employeeQuotas,
            'latestPendingBalance' => $latestPendingBalance,
        ];
    }

    // Susun ringkasan kuota cuti seluruh pegawai tanpa N+1 query
    private function buildEmployeeQuotas(
        Collection $dbEmployees,
        Collection $allBalancesThisYear,
        Collection $dbApproved,
        int $currentYear
    ): Collection {
        $balancesByUser = $allBalancesThisYear
            ->groupBy('user_id')
            ->map(fn ($items) => $items->keyBy(fn ($b) => $b->leaveType->code ?? $b->leave_type_id));

        $approvedThisYear = $dbApproved->filter(
            fn ($req) => (int) Carbon::parse($req->start_date)->format('Y') === $currentYear
        );

        $maternityUserIds = LeaveRequest::whereYear('start_date', $currentYear)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
            ->distinct()
            ->pluck('user_id')
            ->flip();

        return $dbEmployees->map(function ($employee) use ($balancesByUser, $approvedThisYear, $maternityUserIds) {
            $userBalances = $balancesByUser->get($employee->id, collect());
            $annualBalance = $userBalances->get('ANNUAL');
            $maternityBalance = $userBalances->get('MATERNITY');
            $userApproved = $approvedThisYear->where('user_id', $employee->id);

            $hak = (int) ($annualBalance->initial_quota ?? 12);
            $terpakai = $annualBalance
                ? (int) $annualBalance->used_quota
                : (int) $userApproved
                    ->filter(fn ($r) => ($r->leaveType->code ?? null) === 'ANNUAL')
                    ->sum('total_days');
            $sisa = $annualBalance
                ? (int) $annualBalance->remaining_quota
                : max(0, $hak - $terpakai);
            $sakit = (int) $userApproved
                ->filter(fn ($r) => ($r->leaveType->code ?? null) === 'SICK')
                ->sum('total_days');

            return [
                'employee' => $employee,
                'hak' => $hak,
                'terpakai' => $terpakai,
                'sisa' => $sisa,
                'sakit' => $sakit,
                'has_maternity' => $maternityUserIds->has($employee->id),
                'jatah_bersalin' => (int) ($maternityBalance->initial_quota ?? 90),
            ];
        });
    }

    // Ambil saldo kuota terkait pengajuan pending terbaru untuk popup notifikasi
    private function resolveLatestPendingBalance(
        ?LeaveRequest $latestPending,
        Collection $allBalancesThisYear,
        int $currentYear
    ): ?LeaveBalance {
        if (!$latestPending) {
            return null;
        }

        $pendingYear = (int) Carbon::parse($latestPending->start_date)->format('Y');

        if ($pendingYear === $currentYear) {
            return $allBalancesThisYear->first(
                fn ($b) => (int) $b->user_id === (int) $latestPending->user_id
                    && (int) $b->leave_type_id === (int) $latestPending->leave_type_id
            );
        }

        return LeaveBalance::where('user_id', $latestPending->user_id)
            ->where('leave_type_id', $latestPending->leave_type_id)
            ->where('year', $pendingYear)
            ->first();
    }

    // Cari data pegawai berdasarkan ID, nama, atau email
    private function findEmployee(?string $identifier): ?User
    {
        $employee = null;

        if ($identifier) {
            if (is_numeric($identifier)) {
                $employee = User::find($identifier);
            }

            if (!$employee) {
                $keyword = '%' . strtolower(trim($identifier)) . '%';
                $employee = User::whereRaw('LOWER(name) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$keyword])
                    ->first();
            }
        }

        return $employee ?? User::where('role', 'mitra')->orderBy('name', 'asc')->first();
    }

    // Format daftar riwayat pengajuan cuti pegawai untuk tampilan tabel
    private function formatEmployeeLeaveRecords(User $employee): array
    {
        $dbReqs = LeaveRequest::with('leaveType')
            ->where('user_id', $employee->id)
            ->latest()
            ->get();

        $records = [];

        foreach ($dbReqs as $r) {
            $startCarbon = Carbon::parse($r->start_date)->locale('id');
            $endCarbon = Carbon::parse($r->end_date)->locale('id');
            $appliedCarbon = ($r->created_at ? Carbon::parse($r->created_at) : $startCarbon)->locale('id');

            $startDayName = $startCarbon->translatedFormat('l');
            $endDayName = $endCarbon->translatedFormat('l');
            $statusVal = $r->status->value ?? $r->status;

            $statusBadge = match ($statusVal) {
                'approved' => ['label' => 'Disetujui', 'bg' => 'bg-[#E6F8F0]', 'text' => 'text-[#10B981]'],
                'rejected' => ['label' => 'Ditolak', 'bg' => 'bg-[#FDECEC]', 'text' => 'text-[#DC2626]'],
                default => ['label' => 'Menunggu', 'bg' => 'bg-[#FEF9E7]', 'text' => 'text-[#D97706]'],
            };

            $records[] = [
                'id' => $r->id,
                'type' => $r->leaveType->name ?? 'Cuti Tahunan',
                'accent' => ($r->leaveType && str_contains(strtolower($r->leaveType->name), 'sakit'))
                    ? 'bg-rose-500'
                    : 'bg-blue-500',
                'start' => $startCarbon->format('d/m/Y'),
                'end' => $endCarbon->format('d/m/Y'),
                'days_name' => $startCarbon->isSameDay($endCarbon) ? $startDayName : "{$startDayName} – {$endDayName}",
                'period' => $startCarbon->isSameDay($endCarbon)
                    ? $startCarbon->format('d/m/Y')
                    : $startCarbon->format('d/m/Y') . ' – ' . $endCarbon->format('d/m/Y'),
                'duration' => ($r->total_days ?? 1) . ' hari',
                'applied' => $appliedCarbon->translatedFormat('l, d/m/Y'),
                'status' => $statusBadge['label'],
                'status_bg' => $statusBadge['bg'],
                'status_text' => $statusBadge['text'],
                'note' => $r->reason ?? '-',
                'file' => $r->attachment_path
                    ? preg_replace('/_\d{10}(?=\.[^.]+$)/', '', basename($r->attachment_path))
                    : null,
                'file_url' => $r->attachment_path
                    ? route('leave.attachment', $r->id, false)
                    : null,
                'is_real' => true,
            ];
        }

        return $records;
    }

    // Hitung ringkasan kuota cuti tahunan, sakit, dan bersalin pegawai
    private function buildEmployeeQuotaSummary(?User $employee, int $currentYear): array
    {
        if (!$employee) {
            return [
                'hak' => 12,
                'terpakai' => 0,
                'sisa' => 12,
                'sakit' => 0,
                'bersalin' => '-',
            ];
        }

        $balances = LeaveBalance::with('leaveType')
            ->where('user_id', $employee->id)
            ->where('year', $currentYear)
            ->get()
            ->keyBy(fn ($b) => $b->leaveType->code ?? $b->leave_type_id);

        $annualBalance = $balances->get('ANNUAL');
        $maternityBalance = $balances->get('MATERNITY');

        $hakCuti = $annualBalance->initial_quota ?? 12;
        $cutiTerpakai = $annualBalance->used_quota ?? LeaveRequest::where('user_id', $employee->id)
            ->where('status', LeaveStatus::APPROVED)
            ->whereYear('start_date', $currentYear)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'ANNUAL'))
            ->sum('total_days');
        $sisaCuti = $annualBalance->remaining_quota ?? max(0, $hakCuti - $cutiTerpakai);

        $cutiSakit = LeaveRequest::where('user_id', $employee->id)
            ->where('status', LeaveStatus::APPROVED)
            ->whereYear('start_date', $currentYear)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'SICK'))
            ->sum('total_days');

        $hasMaternity = LeaveRequest::where('user_id', $employee->id)
            ->whereYear('start_date', $currentYear)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
            ->exists();

        return [
            'hak' => $hakCuti,
            'terpakai' => $cutiTerpakai,
            'sisa' => $sisaCuti,
            'sakit' => $cutiSakit,
            'bersalin' => $hasMaternity ? ($maternityBalance->initial_quota ?? 90) : '-',
        ];
    }
}
