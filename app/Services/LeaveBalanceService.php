<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class LeaveBalanceService
{
    public const MATERNITY_RESET_DAYS = 90;

    public function __construct(
        protected ?HolidayService $holidayService = null
    ) {
        $this->holidayService = $holidayService ?? new HolidayService();
    }

    // Cek apakah mitra sedang dalam masa tunggu 90 hari cuti bersalin dan kembalikan tanggal resetnya
    public function getMaternityCooldownResetDate(
        int $userId,
        string|Carbon|null $targetStartDate = null,
        string|Carbon|null $targetEndDate = null,
        array $statuses = [LeaveStatus::PENDING, LeaveStatus::APPROVED]
    ): ?Carbon {
        $refStart = $targetStartDate
            ? Carbon::parse($targetStartDate)->startOfDay()
            : Carbon::today();
        $refEnd = $targetEndDate
            ? Carbon::parse($targetEndDate)->startOfDay()
            : $refStart->copy();

        $maternityRequests = LeaveRequest::where('user_id', $userId)
            ->whereHas('leaveType', fn ($q) => $q->where('code', 'MATERNITY'))
            ->whereIn('status', $statuses)
            ->orderByDesc('start_date')
            ->get(['id', 'start_date', 'end_date', 'status']);

        $blockingResetDate = null;

        foreach ($maternityRequests as $req) {
            $reqStart = Carbon::parse($req->start_date)->startOfDay();
            $resetDate = $reqStart->copy()->addDays(self::MATERNITY_RESET_DAYS);

            // Jika dicek untuk saldo saat ini (tanpa rentang target), blokir selama tanggal reset masih di masa depan
            if ($targetEndDate === null) {
                if ($resetDate->gt($refStart)) {
                    if ($blockingResetDate === null || $resetDate->gt($blockingResetDate)) {
                        $blockingResetDate = $resetDate;
                    }
                }
                continue;
            }

            // Jika dicek untuk pengajuan baru, blokir bila tanggal mulai berada dalam masa 90 hari atau rentang tumpang tindih
            $insideCooldown = $refStart->gte($reqStart) && $refStart->lt($resetDate);
            $overlapsExisting = $refStart->lt($reqStart) && (
                $refEnd->gte($reqStart) || $refStart->copy()->addDays(self::MATERNITY_RESET_DAYS)->gt($reqStart)
            );

            if ($insideCooldown || $overlapsExisting) {
                if ($blockingResetDate === null || $resetDate->gt($blockingResetDate)) {
                    $blockingResetDate = $resetDate;
                }
            }
        }

        return $blockingResetDate;
    }

    // Hitung total hari kerja (weekend dan libur nasional dilewati khusus cuti tahunan)
    public function calculateWorkingDays(string|Carbon $startDate, string|Carbon $endDate, string $leaveTypeCode = 'ANNUAL'): int
    {
        $result = $this->holidayService->calculateDays($startDate, $endDate, $leaveTypeCode);
        return $result['deducted_days'];
    }

    // Ambil rincian detail hari kalender, akhir pekan, dan tanggal merah
    public function getDetailedCalculation(string|Carbon $startDate, string|Carbon $endDate, string $leaveTypeCode = 'ANNUAL'): array
    {
        return $this->holidayService->calculateDays($startDate, $endDate, $leaveTypeCode);
    }

    // Ambil saldo kuota cuti mitra tahun ini atau buat data baru jika belum ada
    public function getOrCreateBalance(User $user, LeaveType $leaveType, ?int $year = null): LeaveBalance
    {
        // Tentukan tahun periode (default tahun berjalan)
        $year = $year ?? (int) date('Y');

        // Cari atau buat baris saldo kuota awal mitra
        $balance = LeaveBalance::firstOrCreate(
            [
                'user_id' => $user->id,
                'leave_type_id' => $leaveType->id,
                'year' => $year,
            ],
            [
                'initial_quota' => $leaveType->default_quota,
                'used_quota' => 0,
                'remaining_quota' => $leaveType->default_quota,
            ]
        );

        // Batasi batas kuota cuti sakit maksimal 7 hari kerja per tahun
        if ($leaveType->code === 'SICK' && $balance->initial_quota > 7 && $balance->used_quota === 0) {
            $balance->initial_quota = 7;
            $balance->remaining_quota = 7;
            $balance->save();
        }

        // Sinkronkan used_quota dengan total cuti yang disetujui (APPROVED) jika ada
        $approvedDays = (int) LeaveRequest::where('user_id', $user->id)
            ->where('leave_type_id', $leaveType->id)
            ->whereYear('start_date', $year)
            ->where('status', LeaveStatus::APPROVED)
            ->sum('total_days');

        if ($leaveType->code === 'MATERNITY') {
            $activeResetDate = $this->getMaternityCooldownResetDate(
                $user->id,
                Carbon::today(),
                null,
                [LeaveStatus::APPROVED]
            );
            $expectedRemaining = $activeResetDate !== null ? 0 : (int) $balance->initial_quota;
            $needsSave = false;

            if ($approvedDays > $balance->used_quota) {
                $balance->used_quota = $approvedDays;
                $needsSave = true;
            }

            if ((int) $balance->remaining_quota !== $expectedRemaining) {
                $balance->remaining_quota = $expectedRemaining;
                $needsSave = true;
            }

            if ($needsSave) {
                $balance->save();
            }
        } elseif ($approvedDays > $balance->used_quota) {
            $balance->used_quota = $approvedDays;
            $balance->remaining_quota = max(0, $balance->initial_quota - $balance->used_quota);
            $balance->save();
        }

        return $balance;
    }

    // Periksa apakah sisa kuota cuti masih cukup untuk durasi hari yang diminta
    public function hasEnoughBalance(User $user, LeaveType $leaveType, int $days, ?int $year = null): bool
    {
        // Jika cuti sakit, batas 7 hari per pengajuan
        if ($leaveType->code === 'SICK') {
            return $days <= 7;
        }

        // Ambil data saldo cuti aktif pemohon
        $balance = $this->getOrCreateBalance($user, $leaveType, $year);

        // Jika cuti bersalin, sisa tersedia bila tidak sedang dalam masa tunggu 90 hari dan durasi maks 90 hari
        if ($leaveType->code === 'MATERNITY') {
            $activeResetDate = $this->getMaternityCooldownResetDate($user->id, Carbon::today());
            return $days <= self::MATERNITY_RESET_DAYS && $activeResetDate === null;
        }

        // Jika jenis cuti tanpa batas kuota bawaan, anggap kuota selalu cukup
        if ($leaveType->default_quota <= 0) {
            return true;
        }

        // Validasi sisa kuota harus lebih besar atau sama dengan hari yang diminta
        return $balance->remaining_quota >= $days;
    }

    // Kurangi sisa kuota cuti mitra saat pengajuan disetujui admin
    public function deductBalance(User $user, LeaveType $leaveType, int $days, ?int $year = null): bool
    {
        if ($leaveType->default_quota <= 0) {
            return true;
        }

        $balance = $this->getOrCreateBalance($user, $leaveType, $year);

        // Tambah kuota terpakai
        $balance->used_quota += $days;

        // Sisa cuti bersalin hangus
        if ($leaveType->code === 'MATERNITY') {
            $balance->remaining_quota = 0;
        } else {
            $balance->remaining_quota = max(0, $balance->initial_quota - $balance->used_quota);
        }

        return $balance->save();
    }

    // Kembalikan saldo kuota cuti saat permohonan dibatalkan
    public function restoreBalance(User $user, LeaveType $leaveType, int $days, ?int $year = null): bool
    {
        if ($leaveType->default_quota <= 0) {
            return true;
        }

        $balance = $this->getOrCreateBalance($user, $leaveType, $year);

        // Kurangi jumlah terpakai dan kembalikan sisa saldo
        $balance->used_quota = max(0, $balance->used_quota - $days);

        // Pulihkan kuota bersalin jika pengajuan yang disetujui dibatalkan
        if ($leaveType->code === 'MATERNITY') {
            $balance->remaining_quota = $balance->initial_quota;
        } else {
            $balance->remaining_quota = min($balance->initial_quota, $balance->initial_quota - $balance->used_quota);
        }

        return $balance->save();
    }

    // Buat saldo kuota cuti tahunan baru secara serentak untuk semua mitra aktif
    public function initializeYearlyBalancesForMitra(int $year): int
    {
        // Ambil semua akun mitra yang sedang berstatus aktif
        $mitras = User::where('role', 'mitra')->whereRaw('is_active IS TRUE')->get();
        $leaveTypes = LeaveType::all();
        $count = 0;

        // Loop setiap mitra dan pasang kuota default per jenis cuti
        foreach ($mitras as $mitra) {
            foreach ($leaveTypes as $type) {
                LeaveBalance::firstOrCreate(
                    [
                        'user_id' => $mitra->id,
                        'leave_type_id' => $type->id,
                        'year' => $year,
                    ],
                    [
                        'initial_quota' => $type->default_quota,
                        'used_quota' => 0,
                        'remaining_quota' => $type->default_quota,
                    ]
                );
                $count++;
            }
        }

        return $count;
    }
}
