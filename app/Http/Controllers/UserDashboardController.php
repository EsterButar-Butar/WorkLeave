<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\LeaveBalanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class UserDashboardController extends Controller
{
    // Tampilkan halaman utama dashboard pegawai / mitra
    public function index(Request $request, LeaveBalanceService $balanceService): View|\Illuminate\Http\RedirectResponse
    {
        $user = $request->user();

        // Admin diarahkan ke dashboard admin
        if ($user && $user->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $currentYear = (int) date('Y');

        /*
        |--------------------------------------------------------------------------
        | Inisialisasi saldo cuti
        |--------------------------------------------------------------------------
        */

        // Jangan masukkan firstOrCreate ke dalam cache.
        // Proses ini memastikan saldo setiap jenis cuti tersedia.
        $leaveTypes = LeaveType::all();

        foreach ($leaveTypes as $type) {
            LeaveBalance::firstOrCreate(
                [
                    'user_id' => $user->id,
                    'leave_type_id' => $type->id,
                    'year' => $currentYear,
                ],
                [
                    'initial_quota' => $type->default_quota,
                    'used_quota' => 0,
                    'remaining_quota' => $type->default_quota,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Cache Dashboard Mitra
        |--------------------------------------------------------------------------
        */

        // Cache dipisahkan berdasarkan ID mitra dan tahun.
        $cacheKey = "user_dashboard_{$user->id}_{$currentYear}";

        $dashboardData = Cache::remember(
            $cacheKey,
            now()->addMinutes(2),
            function () use ($user, $currentYear, $balanceService) {

                // Ambil saldo kuota per jenis cuti
                $balances = LeaveBalance::with('leaveType')
                    ->where('user_id', $user->id)
                    ->where('year', $currentYear)
                    ->get()
                    ->keyBy(fn ($balance) => $balance->leaveType->code
                        ?? $balance->leave_type_id);

                // Sinkronkan auto-reset cuti bersalin setelah 90 hari sejak tanggal mulai pengajuan
                if ($balances->has('MATERNITY')) {
                    $maternityBalance = $balances->get('MATERNITY');
                    $activeResetDate = $balanceService->getMaternityCooldownResetDate(
                        $user->id,
                        Carbon::today(),
                        null,
                        [LeaveStatus::APPROVED]
                    );
                    $expectedRemaining = $activeResetDate !== null ? 0 : (int) $maternityBalance->initial_quota;

                    if ((int) $maternityBalance->remaining_quota !== $expectedRemaining) {
                        $maternityBalance->remaining_quota = $expectedRemaining;
                        $maternityBalance->save();
                    }
                }

                // Ambil lima pengajuan cuti terbaru
                $recentRequests = LeaveRequest::with('leaveType')
                    ->where('user_id', $user->id)
                    ->latest()
                    ->take(5)
                    ->get();

                // Hitung jumlah pengajuan yang menunggu persetujuan
                $pendingCount = LeaveRequest::where('user_id', $user->id)
                    ->where('status', LeaveStatus::PENDING)
                    ->count();

                // Ambil lima notifikasi terbaru
                $userNotifications = LeaveRequest::with('leaveType')
                    ->where('user_id', $user->id)
                    ->latest('updated_at')
                    ->take(5)
                    ->get();

                return [
                    'balances' => $balances,
                    'recentRequests' => $recentRequests,
                    'pendingCount' => $pendingCount,
                    'userNotifications' => $userNotifications,
                ];
            }
        );

        return view('user.dashboard.index', [
            'balances' => $dashboardData['balances'],
            'recentRequests' => $dashboardData['recentRequests'],
            'pendingCount' => $dashboardData['pendingCount'],
            'user' => $user,
            'userNotifications' => $dashboardData['userNotifications'],
        ]);
    }
}