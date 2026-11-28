<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class DashboardCacheService
{
    /**
     * Hapus cache dashboard satu mitra
     * dan cache dashboard Admin yang berkaitan.
     */
    public function forgetMitraDashboard(int $userId, int $year): void
    {
        $currentYear = (int) now()->format('Y');

        // Hapus cache API dan Blade untuk tahun pengajuan
        $years = array_unique([
            $year,
            $currentYear,
        ]);

        foreach ($years as $dashboardYear) {
            Cache::forget(
                "mitra_dashboard_{$userId}_{$dashboardYear}"
            );

            Cache::forget(
                "user_dashboard_{$userId}_{$dashboardYear}"
            );
        }

        // Hapus cache dashboard Admin
        $this->forgetAdminDashboard($year);
    }

    /**
     * Hapus seluruh cache dashboard Admin.
     */
    public function forgetAdminDashboard(?int $year = null): void
    {
        $currentYear = (int) now()->format('Y');
        $currentMonth = now()->format('Ym');

        // Key baru dashboard API Admin
        Cache::forget("admin_dashboard_{$currentMonth}");

        // Bersihkan juga key format lama jika masih ada
        $years = array_unique([
            $currentYear,
            $year ?? $currentYear,
        ]);

        foreach ($years as $dashboardYear) {
            Cache::forget(
                "admin_dashboard_{$dashboardYear}_{$currentMonth}"
            );
        }

        // Dashboard Admin Blade
        Cache::forget(
            'admin_blade_dashboard_' . now()->toDateString()
        );

        // Notifikasi pengajuan pending Admin
        Cache::forget('admin_pending_notifications');
    }

    /**
     * Hapus cache dashboard seluruh mitra.
     * Digunakan ketika saldo tahunan dibuat secara massal.
     */
    public function forgetAllMitraDashboards(int $year): void
    {
        $currentYear = (int) now()->format('Y');

        $years = array_unique([
            $year,
            $currentYear,
        ]);

        $mitras = User::where('role', 'mitra')
            ->get(['id']);

        foreach ($mitras as $mitra) {
            foreach ($years as $dashboardYear) {
                Cache::forget(
                    "mitra_dashboard_{$mitra->id}_{$dashboardYear}"
                );

                Cache::forget(
                    "user_dashboard_{$mitra->id}_{$dashboardYear}"
                );
            }
        }

        // Hapus cache dashboard Admin
        $this->forgetAdminDashboard($year);
    }
}
