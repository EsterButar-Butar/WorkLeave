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

        $firstQuotaRow = isset($dashboardData['employeeQuotas'])
            ? $dashboardData['employeeQuotas']->first()
            : null;

        if (
            !isset($dashboardData['employeeQuotas'])
            || ($firstQuotaRow !== null && (!isset($firstQuotaRow['annual_remaining']) || !array_key_exists('has_maternity', $firstQuotaRow)))
        ) {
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

    // Susun ringkasan sisa & terpakai kuota seluruh pegawai tanpa N+1 query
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
            $userApproved = $approvedThisYear->where('user_id', $employee->id);
            $summary = $this->computeUserQuotaBreakdown(
                $userBalances,
                $userApproved,
                $maternityUserIds->has($employee->id)
            );

            return array_merge(['employee' => $employee], $summary);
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

    // Hitung rincian kuota tahunan, sakit, dan bersalin pegawai secara konsisten
    private function buildEmployeeQuotaSummary(?User $employee, int $currentYear): array
    {
        if (!$employee) {
            return $this->computeUserQuotaBreakdown(collect(), collect(), false);
        }

        $balances = LeaveBalance::with('leaveType')
            ->where('user_id', $employee->id)
            ->where('year', $currentYear)
            ->get()
            ->keyBy(fn ($b) => $b->leaveType->code ?? $b->leave_type_id);

        $approvedRequests = LeaveRequest::with('leaveType')
            ->where('user_id', $employee->id)
            ->where('status', LeaveStatus::APPROVED)
            ->whereYear('start_date', $currentYear)
            ->get();

        $hasMaternity = LeaveRequest::where('user_id', $employee->id)
            ->whereYear('start_date', $currentYear)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
            ->exists();

        return $this->computeUserQuotaBreakdown($balances, $approvedRequests, $hasMaternity);
    }

    // Kalkulasi terpusat jatah awal, terpakai, dan sisa kuota untuk tiap jenis cuti
    private function computeUserQuotaBreakdown(
        Collection $userBalances,
        Collection $userApproved,
        bool $hasMaternityRequest = false
    ): array {
        $annualBalance = $userBalances->get('ANNUAL');
        $sickBalance = $userBalances->get('SICK');
        $maternityBalance = $userBalances->get('MATERNITY');

        $approvedAnnual = (int) $userApproved
            ->filter(fn ($r) => ($r->leaveType->code ?? null) === 'ANNUAL')
            ->sum('total_days');
        $approvedSick = (int) $userApproved
            ->filter(fn ($r) => ($r->leaveType->code ?? null) === 'SICK')
            ->sum('total_days');
        $approvedMaternity = (int) $userApproved
            ->filter(fn ($r) => ($r->leaveType->code ?? null) === 'MATERNITY')
            ->sum('total_days');

        $annualInitial = (int) ($annualBalance->initial_quota ?? 12);
        $annualUsed = max((int) ($annualBalance->used_quota ?? 0), $approvedAnnual);
        $annualRemaining = max(0, $annualInitial - $annualUsed);

        $sickInitial = (int) (($sickBalance && $sickBalance->initial_quota > 0) ? $sickBalance->initial_quota : 7);
        $sickUsed = max((int) ($sickBalance->used_quota ?? 0), $approvedSick);
        $sickRemaining = max(0, $sickInitial - $sickUsed);

        $maternityInitial = (int) (($maternityBalance && $maternityBalance->initial_quota > 0) ? $maternityBalance->initial_quota : 90);
        $maternityUsed = max((int) ($maternityBalance->used_quota ?? 0), $approvedMaternity);
        $maternityRemaining = $maternityUsed > 0 ? 0 : $maternityInitial;
        $hasMaternity = $hasMaternityRequest || $maternityUsed > 0;

        return [
            'annual_initial' => $annualInitial,
            'annual_used' => $annualUsed,
            'annual_remaining' => $annualRemaining,
            'sick_initial' => $sickInitial,
            'sick_used' => $sickUsed,
            'sick_remaining' => $sickRemaining,
            'has_maternity' => $hasMaternity,
            'maternity_initial' => $maternityInitial,
            'maternity_used' => $maternityUsed,
            'maternity_remaining' => $maternityRemaining,
        ];
    }
}
