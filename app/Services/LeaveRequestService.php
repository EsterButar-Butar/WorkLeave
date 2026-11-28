<?php

namespace App\Services;

use App\Enums\LeaveStatus;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaveRequestService
{
    public function __construct(
        protected LeaveBalanceService $balanceService
    ) {}

    // Buat data permohonan cuti baru
    public function createRequest(User $user, array $data): LeaveRequest
    {
        $leaveType = LeaveType::findOrFail($data['leave_type_id']);
        $startDate = Carbon::parse($data['start_date']);
        $endDate = Carbon::parse($data['end_date']);

        // Validasi urutan tanggal
        if ($endDate->lt($startDate)) {
            throw new InvalidArgumentException('Tanggal selesai tidak boleh lebih awal dari tanggal mulai.');
        }

        // Hitung total hari yang memotong kuota
        $totalDays = $this->balanceService->calculateWorkingDays($startDate, $endDate, $leaveType->code);
        if ($totalDays <= 0) {
            throw new InvalidArgumentException('Pengajuan harus mencakup minimal 1 hari aktif.');
        }

        $requestYear = (int) $startDate->format('Y');
        $requestMonth = (int) $startDate->format('m');
        $hasAttachment = !empty($data['attachment_path']);

        // Aturan validasi cuti sakit
        if ($leaveType->code === 'SICK') {
            // Cek batas hari tanpa surat dokter
            if (!$hasAttachment && $totalDays > 3) {
                throw new InvalidArgumentException('Pengajuan cuti sakit tanpa surat dokter maksimal 3 hari. Silakan lampirkan surat dokter jika mengajukan hingga 7 hari.');
            }

            // Batas maksimal cuti sakit dengan surat
            if ($totalDays > 7) {
                throw new InvalidArgumentException('Batas maksimal pengajuan cuti sakit adalah 7 hari per bulan.');
            }

            // Cek apakah sudah pernah mengajukan di bulan yang sama
            $hasSickLeaveThisMonth = LeaveRequest::where('user_id', $user->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('start_date', $requestYear)
                ->whereMonth('start_date', $requestMonth)
                ->whereIn('status', [LeaveStatus::PENDING, LeaveStatus::APPROVED])
                ->exists();

            if ($hasSickLeaveThisMonth) {
                $monthName = $startDate->translatedFormat('F Y');
                throw new InvalidArgumentException("Anda sudah memiliki pengajuan cuti sakit pada bulan {$monthName}. Cuti sakit hanya dapat diajukan 1 kali per bulan.");
            }
        }

        // Aturan validasi cuti melahirkan
        if ($leaveType->code === 'MATERNITY') {
            if ($totalDays > 90) {
                throw new InvalidArgumentException('Batas maksimal cuti melahirkan adalah 90 hari kalender.');
            }

            $balance = $this->balanceService->getOrCreateBalance($user, $leaveType, $requestYear);

            // Cek apakah sudah pernah mengajukan cuti bersalin tahun ini
            $hasMaternityThisYear = LeaveRequest::where('user_id', $user->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('start_date', $requestYear)
                ->whereIn('status', [LeaveStatus::PENDING, LeaveStatus::APPROVED])
                ->exists();

            if ($hasMaternityThisYear || $balance->remaining_quota <= 0) {
                throw new InvalidArgumentException('Cuti melahirkan hanya dapat diambil 1 kali dalam setahun dan sisa kuota yang tidak diambil dinyatakan hangus.');
            }
        }

        // Aturan validasi kuota cuti tahunan
        if ($leaveType->code === 'ANNUAL') {
            $balance = $this->balanceService->getOrCreateBalance($user, $leaveType, $requestYear);
            if ($balance->remaining_quota < $totalDays) {
                throw new InvalidArgumentException("Sisa kuota {$leaveType->name} Anda tersisa {$balance->remaining_quota} hari (dari batas {$balance->initial_quota} hari/tahun), tidak mencukupi untuk pengajuan {$totalDays} hari ini.");
            }
        }

        // Simpan pengajuan cuti baru
        return LeaveRequest::create([
            'user_id' => $user->id,
            'leave_type_id' => $leaveType->id,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'total_days' => $totalDays,
            'reason' => $data['reason'],
            'attachment_path' => $data['attachment_path'] ?? null,
            'status' => LeaveStatus::PENDING,
        ]);
    }

    // Proses persetujuan (approve) cuti oleh admin dan potong saldo kuota mitra
    public function approveRequest(LeaveRequest $request, User $admin, ?string $note = null): LeaveRequest
    {
        // Pastikan hanya cuti yang berstatus pending yang dapat disetujui
        if ($request->status !== LeaveStatus::PENDING) {
            throw new InvalidArgumentException('Hanya pengajuan dengan status pending yang dapat disetujui.');
        }

        // Jalankan transaksi database agar pemotongan kuota dan update status berjalan aman
        return DB::transaction(function () use ($request, $admin, $note) {
            // Kunci baris data (pessimistic lock) untuk mencegah race condition / double approval
            $lockedRequest = LeaveRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== LeaveStatus::PENDING) {
                throw new InvalidArgumentException('Hanya pengajuan dengan status pending yang dapat disetujui.');
            }

            $year = (int) Carbon::parse($lockedRequest->start_date)->format('Y');

            // Kurangi saldo kuota cuti mitra sesuai jumlah hari cuti
            $this->balanceService->deductBalance(
                $lockedRequest->user,
                $lockedRequest->leaveType,
                $lockedRequest->total_days,
                $year
            );

            // Ubah status pengajuan menjadi approved dan catat admin yang menyetujui
            $lockedRequest->update([
                'status' => LeaveStatus::APPROVED,
                'approved_by' => $admin->id,
                'action_at' => now(),
            ]);

            // Buat catatan audit trail di tabel riwayat approval
            LeaveApproval::create([
                'leave_request_id' => $lockedRequest->id,
                'action_by' => $admin->id,
                'action' => 'approved',
                'notes' => $note,
            ]);

            return $lockedRequest->fresh(['leaveType', 'approver', 'approvals']);
        });
    }

    // Proses penolakan (reject) cuti oleh admin beserta pencatatan alasannya
    public function rejectRequest(LeaveRequest $request, User $admin, string $reason): LeaveRequest
    {
        // Pastikan hanya pengajuan pending yang bisa ditolak
        if ($request->status !== LeaveStatus::PENDING) {
            throw new InvalidArgumentException('Hanya pengajuan dengan status pending yang dapat ditolak.');
        }

        // Jalankan transaksi database untuk simpan status ditolak dan riwayat log
        return DB::transaction(function () use ($request, $admin, $reason) {
            // Kunci baris data (pessimistic lock) untuk mencegah race condition / double reject
            $lockedRequest = LeaveRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if ($lockedRequest->status !== LeaveStatus::PENDING) {
                throw new InvalidArgumentException('Hanya pengajuan dengan status pending yang dapat ditolak.');
            }

            // Ubah status menjadi rejected dan simpan alasan penolakan
            $lockedRequest->update([
                'status' => LeaveStatus::REJECTED,
                'approved_by' => $admin->id,
                'action_at' => now(),
                'rejection_reason' => $reason,
            ]);

            // Catat log aksi penolakan ke tabel riwayat persetujuan
            LeaveApproval::create([
                'leave_request_id' => $lockedRequest->id,
                'action_by' => $admin->id,
                'action' => 'rejected',
                'notes' => $reason,
            ]);

            return $lockedRequest->fresh(['leaveType', 'approver', 'approvals']);
        });
    }

    // Batalkan permohonan cuti oleh pemilik atau admin
    public function cancelRequest(LeaveRequest $request, User $user): LeaveRequest
    {
        // Pastikan yang membatalkan adalah pemilik pengajuan atau admin
        if ($request->user_id !== $user->id && !$user->isAdmin()) {
            throw new InvalidArgumentException('Anda tidak memiliki izin membatalkan pengajuan ini.');
        }

        if (in_array($request->status, [LeaveStatus::CANCELLED, LeaveStatus::REJECTED])) {
            throw new InvalidArgumentException('Pengajuan cuti ini sudah dibatalkan atau ditolak sebelumnya.');
        }

        return DB::transaction(function () use ($request) {
            // Kunci baris data untuk mencegah eksploitasi pembatalan ganda
            $lockedRequest = LeaveRequest::where('id', $request->id)->lockForUpdate()->firstOrFail();

            if (in_array($lockedRequest->status, [LeaveStatus::CANCELLED, LeaveStatus::REJECTED])) {
                throw new InvalidArgumentException('Pengajuan cuti ini sudah dibatalkan atau ditolak sebelumnya.');
            }

            // Jika cuti yang dibatalkan sebelumnya sudah approved, kembalikan kuota cutinya
            if ($lockedRequest->status === LeaveStatus::APPROVED) {
                $year = (int) Carbon::parse($lockedRequest->start_date)->format('Y');
                $this->balanceService->restoreBalance(
                    $lockedRequest->user,
                    $lockedRequest->leaveType,
                    $lockedRequest->total_days,
                    $year
                );
            }

            // Tandai status pengajuan menjadi cancelled
            $lockedRequest->update([
                'status' => LeaveStatus::CANCELLED,
            ]);

            return $lockedRequest->fresh();
        });
    }
}
