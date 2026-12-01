<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\ApprovalActionRequest;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use App\Services\DashboardCacheService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveApprovalController extends Controller
{
    // Dependency injection untuk service pengajuan dan cache
    public function __construct(
        protected LeaveRequestService $leaveRequestService,
        protected DashboardCacheService $dashboardCacheService
    ) {}

    // Ambil daftar permohonan cuti mitra yang masih menunggu persetujuan
    public function index(Request $request): JsonResponse
    {
        $query = LeaveRequest::with([
            'user:id,name,email,role',
            'leaveType:id,name,code,default_quota',
        ])->where('status', LeaveStatus::PENDING);

        // Filter berdasarkan nama atau email pemohon (case-insensitive di PostgreSQL)
        if ($search = $request->input('search')) {
            $keyword = '%' . strtolower(trim($search)) . '%';
            $query->whereHas('user', function ($q) use ($keyword) {
                $q->whereRaw('LOWER(name) LIKE ?', [$keyword])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$keyword]);
            });
        }

        // Pagination 15 data per halaman
        $pendingRequests = $query
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'status' => 'success',
            'data' => $pendingRequests,
        ]);
    }

    // Setujui permohonan cuti mitra oleh admin
    public function approve(
        Request $request,
        LeaveRequest $leaveRequest
    ): JsonResponse|\Illuminate\Http\RedirectResponse {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Akses ditolak: Hanya administrator yang memiliki izin memproses pengajuan cuti.');
        }

        try {
            // Ambil catatan persetujuan
            $note = $request->input('note')
                ?? $request->input('notes');

            // Jalankan proses persetujuan dan pemotongan saldo
            $updated = $this->leaveRequestService->approveRequest(
                $leaveRequest,
                $request->user(),
                $note
            );

            // Ambil tahun berdasarkan tanggal mulai cuti
            $year = (int) Carbon::parse($updated->start_date)->format('Y');

            // Hapus cache dashboard Mitra dan Admin
            // setelah persetujuan berhasil
            $this->dashboardCacheService->forgetMitraDashboard(
                $updated->user_id,
                $year
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pengajuan cuti mitra kerja berhasil disetujui.',
                    'data' => $updated,
                ]);
            }

            return back()->with(
                'success',
                'Pengajuan cuti mitra kerja berhasil disetujui.'
            );

        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors([
                'approval_error' => $e->getMessage()
            ]);
        }
    }

    // Tolak permohonan cuti mitra oleh admin
    public function reject(
        Request $request,
        LeaveRequest $leaveRequest
    ): JsonResponse|\Illuminate\Http\RedirectResponse {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Akses ditolak: Hanya administrator yang memiliki izin memproses pengajuan cuti.');
        }

        // Ambil alasan penolakan dari beberapa kemungkinan nama parameter
        $rawReason = $request->input('rejection_reason')
            ?? $request->input('reason')
            ?? $request->input('notes');

        if ($rawReason !== null) {
            $request->merge([
                'rejection_reason' => trim($rawReason)
            ]);
        }

        // Validasi alasan penolakan
        $request->validate([
            'rejection_reason' => 'required|string|max:500',
        ], [
            'rejection_reason.required' =>
                'Wajib menyertakan alasan penolakan cuti.',
        ]);

        try {
            $reason = $request->input('rejection_reason');

            // Jalankan proses penolakan dan pencatatan riwayat
            $updated = $this->leaveRequestService->rejectRequest(
                $leaveRequest,
                $request->user(),
                $reason
            );

            // Ambil tahun berdasarkan tanggal mulai cuti
            $year = (int) Carbon::parse($updated->start_date)->format('Y');

            // Hapus cache dashboard Mitra dan Admin
            // setelah penolakan berhasil
            $this->dashboardCacheService->forgetMitraDashboard(
                $updated->user_id,
                $year
            );

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pengajuan cuti telah ditolak.',
                    'data' => $updated,
                ]);
            }

            return back()->with(
                'success',
                'Pengajuan cuti telah ditolak.'
            );

        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors([
                'approval_error' => $e->getMessage()
            ]);
        }
    }
}
