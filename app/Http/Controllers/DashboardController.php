<?php

namespace App\Http\Controllers;

use App\Enums\LeaveStatus;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    // Tampilkan data statistik dashboard untuk admin atau mitra
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $currentYear = (int) $request->input('year', date('Y'));

        /*
        |--------------------------------------------------------------------------
        | Dashboard Admin
        |--------------------------------------------------------------------------
        */

        if ($user->isAdmin()) {

            // Cache dashboard admin selama 2 menit.
            // Key menggunakan tahun dan bulan agar cache statistik bulanan
            // tidak digunakan kembali pada bulan berikutnya.
            $cacheKey = 'admin_dashboard_' . now()->format('Ym');

            $dashboardData = Cache::remember(
                $cacheKey,
                now()->addMinutes(2),
                function () {

                    // Statistik utama dashboard admin
                    $stats = [
                        'total_mitra' => User::where('role', 'mitra')
                            ->whereRaw('is_active IS TRUE')
                            ->count(),

                        'pending_requests' => LeaveRequest::where(
                            'status',
                            LeaveStatus::PENDING
                        )->count(),

                        'approved_this_month' => LeaveRequest::where(
                            'status',
                            LeaveStatus::APPROVED
                        )
                            ->whereMonth('start_date', now()->month)
                            ->whereYear('start_date', now()->year)
                            ->count(),

                        'total_days_taken_this_month' => (int) LeaveRequest::where(
                            'status',
                            LeaveStatus::APPROVED
                        )
                            ->whereMonth('start_date', now()->month)
                            ->whereYear('start_date', now()->year)
                            ->sum('total_days'),
                    ];

                    // Lima pengajuan cuti terbaru
                    $recentRequests = LeaveRequest::with([
                        'user:id,name,email,role',
                        'leaveType:id,name,code'
                    ])
                        ->latest()
                        ->take(5)
                        ->get();

                    // Lima pengajuan yang menunggu persetujuan
                    $pendingList = LeaveRequest::with([
                        'user:id,name,email,role',
                        'leaveType:id,name,code'
                    ])
                        ->where('status', LeaveStatus::PENDING)
                        ->latest()
                        ->take(5)
                        ->get();

                    return [
                        'statistics' => $stats,
                        'pending_approvals' => $pendingList,
                        'recent_requests' => $recentRequests,
                    ];
                }
            );

            return response()->json([
                'status' => 'success',
                'role' => 'admin',
                'year' => $currentYear,
                'data' => $dashboardData,
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard Mitra
        |--------------------------------------------------------------------------
        */

        // Setiap mitra memiliki cache sendiri berdasarkan ID pengguna dan tahun.
        $cacheKey = "mitra_dashboard_{$user->id}_{$currentYear}";

        $dashboardData = Cache::remember(
            $cacheKey,
            now()->addMinutes(2),
            function () use ($user, $currentYear) {

                // Ambil saldo cuti milik mitra berdasarkan tahun
                $balances = LeaveBalance::with(
                    'leaveType:id,name,code,default_quota'
                )
                    ->where('user_id', $user->id)
                    ->where('year', $currentYear)
                    ->get();

                // Hitung ringkasan kuota cuti dan pengajuan
                $stats = [
                    'initial_quota' => (int) $balances->sum('initial_quota'),

                    'used_quota' => (int) $balances->sum('used_quota'),

                    'remaining_quota' => (int) $balances->sum('remaining_quota'),

                    'pending_count' => LeaveRequest::where(
                        'user_id',
                        $user->id
                    )
                        ->where('status', LeaveStatus::PENDING)
                        ->count(),

                    'approved_count' => LeaveRequest::where(
                        'user_id',
                        $user->id
                    )
                        ->where('status', LeaveStatus::APPROVED)
                        ->count(),
                ];

                // Lima riwayat pengajuan cuti terbaru milik mitra
                $myRecentRequests = LeaveRequest::with(
                    'leaveType:id,name,code'
                )
                    ->where('user_id', $user->id)
                    ->latest()
                    ->take(5)
                    ->get();

                return [
                    'statistics' => $stats,
                    'balances' => $balances,
                    'recent_requests' => $myRecentRequests,
                ];
            }
        );

        return response()->json([
            'status' => 'success',
            'role' => 'mitra',
            'year' => $currentYear,
            'data' => $dashboardData,
        ]);
    }
}
