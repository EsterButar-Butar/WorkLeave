<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveBalance;
use App\Services\DashboardCacheService;
use App\Services\LeaveBalanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveBalanceController extends Controller
{
    // Dependency injection untuk service saldo cuti dan cache dashboard
    public function __construct(
        protected LeaveBalanceService $balanceService,
        protected DashboardCacheService $dashboardCacheService
    ) {}

    // Ambil daftar kuota dan sisa saldo cuti seluruh mitra kerja
    public function index(Request $request): JsonResponse
    {
        $year = (int) ($request->input('year', date('Y')));
        $search = $request->input('search');

        // Query data kuota per tahun dengan relasi data mitra dan jenis cuti
        $query = LeaveBalance::with([
            'user:id,name,email,role',
            'leaveType:id,name,code',
        ])->where('year', $year);

        // Filter pencarian berdasarkan nama atau email (case-insensitive di PostgreSQL)
        if ($search) {
            $keyword = '%' . strtolower(trim($search)) . '%';
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->whereRaw('LOWER(name) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$keyword]);
            });
        }

        // Ambil data kuota dengan pagination 20 item per halaman
        $balances = $query->paginate($request->integer('per_page', 20));

        return response()->json([
            'status' => 'success',
            'year' => $year,
            'data' => $balances,
        ]);
    }

    // Perbarui kuota awal mitra dan hitung ulang sisa kuota aktifnya
    public function update(Request $request, LeaveBalance $leaveBalance): JsonResponse
    {
        // Validasi input angka kuota awal baru
        $validated = $request->validate([
            'initial_quota' => ['required', 'integer', 'min:0', 'max:100'],
        ]);

        // Hitung ulang sisa kuota (kuota awal baru dikurangi yang sudah terpakai)
        $initial = $validated['initial_quota'];
        $remaining = max(0, $initial - $leaveBalance->used_quota);

        // Simpan pembaruan kuota ke database
        $leaveBalance->update([
            'initial_quota' => $initial,
            'remaining_quota' => $remaining,
        ]);

        // Hapus cache dashboard mitra dan dashboard admin
        $this->dashboardCacheService->forgetMitraDashboard(
            (int) $leaveBalance->user_id,
            (int) $leaveBalance->year
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Kuota cuti mitra berhasil diperbarui.',
            'data' => $leaveBalance->fresh(['user', 'leaveType']),
        ]);
    }

    // Inisialisasi kuota tahunan baru secara serentak untuk semua mitra aktif
    public function generateYearly(Request $request): JsonResponse
    {
        $year = (int) ($request->input('year', date('Y')));

        // Panggil service untuk generate baris kuota baru
        $count = $this->balanceService->initializeYearlyBalancesForMitra($year);

        // Hapus cache seluruh dashboard mitra dan dashboard admin
        $this->dashboardCacheService->forgetAllMitraDashboards($year);

        return response()->json([
            'status' => 'success',
            'message' => "Berhasil menginisialisasi {$count} entri kuota cuti mitra untuk tahun {$year}.",
            'year' => $year,
            'created_entries' => $count,
        ]);
    }
}
