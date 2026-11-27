<?php

namespace App\Http\Controllers;

use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\DashboardCacheService;
use App\Services\LeaveRequestService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeaveRequestController extends Controller
{
    public function __construct(
        protected LeaveRequestService $leaveRequestService,
        protected DashboardCacheService $dashboardCacheService
    ) {}

    // Ambil daftar riwayat pengajuan cuti
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = LeaveRequest::with([
            'leaveType',
            'approver:id,name,email',
        ]);

        if (!$user->isAdmin()) {
            $query->where('user_id', $user->id);
        } else {
            $query->with('user:id,name,email,role');
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($year = $request->input('year')) {
            $query->whereYear('start_date', $year);
        }

        $requests = $query
            ->latest()
            ->paginate($request->integer('per_page', 15));

        return response()->json([
            'status' => 'success',
            'data' => $requests,
        ]);
    }

    // Ambil jenis cuti dan saldo kuota aktif
    public function formInfo(Request $request): JsonResponse
    {
        $user = $request->user();
        $currentYear = (int) date('Y');

        $leaveTypes = LeaveType::all();

        $balances = LeaveBalance::with('leaveType')
            ->where('user_id', $user->id)
            ->where('year', $currentYear)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'leave_types' => $leaveTypes,
                'user_balances' => $balances,
                'year' => $currentYear,
            ],
        ]);
    }

    // Tampilkan formulir pengajuan cuti
    public function create(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        if (LeaveType::count() === 0) {
            (new \Database\Seeders\LeaveTypeSeeder())->run();
        }

        $leaveTypes = LeaveType::all();

        return view('user.leave.create', compact('leaveTypes'));
    }

    // Tampilkan riwayat pengajuan cuti mitra
    public function history(Request $request): View|RedirectResponse
    {
        if ($request->user() && $request->user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        $user = $request->user();

        $leaveRequests = LeaveRequest::with([
            'leaveType',
            'approver',
        ])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('user.leave.history', compact('leaveRequests'));
    }

    // Simpan pengajuan cuti baru
    public function store(StoreLeaveRequest $request): JsonResponse|RedirectResponse
    {
        if ($request->user() && $request->user()->isAdmin()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Administrator tidak dapat mengajukan cuti.',
            ], 403);
        }

        try {
            $data = $request->validated();

            // Simpan lampiran jika tersedia
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                $originalName = pathinfo(
                    $file->getClientOriginalName(),
                    PATHINFO_FILENAME
                );

                $extension = $file->getClientOriginalExtension()
                    ?: $file->guessExtension()
                    ?: 'pdf';

                $safeName = preg_replace(
                    '/[^\w\s.-]+/u',
                    '',
                    $originalName
                );

                $safeName = trim($safeName) ?: 'dokumen_pendukung';

                $fileName = $safeName . '.' . $extension;

                // Cegah nama file duplikat
                if (Storage::disk('public')->exists('leave_attachments/' . $fileName)) {
                    $fileName = $safeName . '_' . time() . '.' . $extension;
                }

                $path = $file->storeAs(
                    'leave_attachments',
                    $fileName,
                    'public'
                );

                $data['attachment_path'] = $path;
            }

            // Buat pengajuan cuti melalui service
            $leaveRequest = $this->leaveRequestService->createRequest(
                $request->user(),
                $data
            );

            // Invalidasi cache setelah pengajuan berhasil dibuat
            $year = (int) Carbon::parse(
                $leaveRequest->start_date
            )->format('Y');

            $this->dashboardCacheService->forgetMitraDashboard(
                (int) $leaveRequest->user_id,
                $year
            );

            $leaveRequest->load('leaveType');

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Pengajuan cuti berhasil diajukan dan sedang menunggu persetujuan.',
                    'data' => $leaveRequest,
                ], 201);
            }

            return redirect()
                ->route('leave.history')
                ->with(
                    'success',
                    'Pengajuan cuti berhasil diajukan dan sedang menunggu persetujuan.'
                );

        } catch (Exception $e) {
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()
                ->withErrors(['leave_error' => $e->getMessage()])
                ->withInput();
        }
    }

    // Unduh lampiran pengajuan cuti
    public function downloadAttachment(
        Request $request,
        LeaveRequest $leaveRequest
    ): BinaryFileResponse|JsonResponse {
        $user = $request->user();

        // Hanya pemilik atau admin yang boleh mengunduh
        if (
            !$user->isAdmin()
            && (int) $leaveRequest->user_id !== (int) $user->id
        ) {
            abort(
                403,
                'Akses ditolak: Anda tidak memiliki izin untuk mengunduh dokumen ini.'
            );
        }

        if (
            !$leaveRequest->attachment_path
            || !Storage::disk('public')->exists($leaveRequest->attachment_path)
        ) {
            abort(404, 'File lampiran tidak ditemukan di penyimpanan server.');
        }

        $downloadName = basename($leaveRequest->attachment_path);

        // Hapus penanda timestamp 10 digit jika ada
        $cleanDownloadName = preg_replace(
            '/_\d{10}(?=\.[^.]+$)/',
            '',
            $downloadName
        );

        // Fallback jika nama file masih berupa nama acak
        $nameOnly = pathinfo($cleanDownloadName, PATHINFO_FILENAME);
        $extension = pathinfo($cleanDownloadName, PATHINFO_EXTENSION);

        if (
            strlen($nameOnly) >= 32
            && !str_contains($nameOnly, ' ')
            && !str_contains($nameOnly, '_')
            && !str_contains($nameOnly, '-')
        ) {
            $cleanDownloadName = 'dokumen_pendukung_'
                . $leaveRequest->id
                . '.'
                . $extension;
        }

        return response()->download(
            Storage::disk('public')->path($leaveRequest->attachment_path),
            $cleanDownloadName
        );
    }

    // Tampilkan detail pengajuan cuti
    public function show(
        Request $request,
        LeaveRequest $leaveRequest
    ): JsonResponse {
        $user = $request->user();

        if (
            !$user->isAdmin()
            && (int) $leaveRequest->user_id !== (int) $user->id
        ) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akses ditolak: Anda tidak memiliki izin melihat data ini.',
            ], 403);
        }

        $leaveRequest->load([
            'user:id,name,email,role',
            'leaveType',
            'approver:id,name',
            'approvals.admin:id,name',
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $leaveRequest,
        ]);
    }

    // Batalkan pengajuan cuti
    public function cancel(
        Request $request,
        LeaveRequest $leaveRequest
    ): JsonResponse {
        try {
            // Proses pembatalan melalui service
            $updated = $this->leaveRequestService->cancelRequest(
                $leaveRequest,
                $request->user()
            );

            // Invalidasi cache setelah pembatalan berhasil
            $year = (int) Carbon::parse(
                $updated->start_date
            )->format('Y');

            $this->dashboardCacheService->forgetMitraDashboard(
                (int) $updated->user_id,
                $year
            );

            return response()->json([
                'status' => 'success',
                'message' => 'Pengajuan cuti berhasil dibatalkan.',
                'data' => $updated,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => $e->getMessage(),
            ], 400);
        }
    }

    // Hitung durasi cuti dan sisa kuota pengguna
    public function calculateDays(
        Request $request,
        \App\Services\HolidayService $holidayService
    ): JsonResponse {
        // Sesuaikan nama parameter dari frontend
        if (!$request->has('start_date') && $request->has('tanggal_mulai')) {
            $request->merge([
                'start_date' => $request->input('tanggal_mulai'),
            ]);
        }

        if (!$request->has('end_date') && $request->has('tanggal_selesai')) {
            $request->merge([
                'end_date' => $request->input('tanggal_selesai'),
            ]);
        }

        if (!$request->has('leave_type_code') && $request->has('leave_type')) {
            $request->merge([
                'leave_type_code' => $request->input('leave_type'),
            ]);
        }

        // Validasi tanggal
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'leave_type_code' => 'nullable|string',
            'leave_type_id' => 'nullable',
        ]);

        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        $year = (int) Carbon::parse($startDate)->format('Y');

        // Tentukan jenis cuti
        $leaveTypeCode = $request->input('leave_type_code', 'ANNUAL');
        $leaveType = null;

        if ($leaveTypeId = $request->input('leave_type_id')) {
            $leaveType = LeaveType::find($leaveTypeId);

            if ($leaveType) {
                $leaveTypeCode = $leaveType->code;
            }
        }

        if (!$leaveType && $leaveTypeCode) {
            $leaveType = LeaveType::where(
                'code',
                strtoupper($leaveTypeCode)
            )->first();
        }

        // Hitung hari cuti
        $result = $holidayService->calculateDays(
            $startDate,
            $endDate,
            $leaveTypeCode
        );

        $user = $request->user();
        $typeUpper = strtoupper($leaveTypeCode);

        // Tentukan kuota maksimal
        $maxQuota = $leaveType
            ? (int) $leaveType->default_quota
            : match ($typeUpper) {
                'ANNUAL' => 12,
                'SICK' => 7,
                'MATERNITY' => 90,
                default => 12,
            };

        $usedQuota = 0;
        $pendingQuota = 0;

        if ($user && $leaveType) {
            // Ambil saldo cuti
            $balance = LeaveBalance::where('user_id', $user->id)
                ->where('leave_type_id', $leaveType->id)
                ->where('year', $year)
                ->first();

            if ($balance && $balance->initial_quota > 0) {
                $maxQuota = (int) $balance->initial_quota;
            }

            // Hitung cuti yang sudah disetujui
            $approvedDays = (int) LeaveRequest::where('user_id', $user->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('start_date', $year)
                ->where(
                    'status',
                    \App\Enums\LeaveStatus::APPROVED
                )
                ->sum('total_days');

            $usedQuota = $balance
                ? max((int) $balance->used_quota, $approvedDays)
                : $approvedDays;

            // Hitung cuti yang masih menunggu persetujuan
            $pendingQuota = (int) LeaveRequest::where('user_id', $user->id)
                ->where('leave_type_id', $leaveType->id)
                ->whereYear('start_date', $year)
                ->where(
                    'status',
                    \App\Enums\LeaveStatus::PENDING
                )
                ->sum('total_days');
        }

        // Sisa kuota sebelum pengajuan baru
        $remainingQuota = max(0, $maxQuota - $usedQuota);

        // Hari yang akan dipotong
        $deductedDays = (int) ($result['deducted_days'] ?? 0);

        // Sisa kuota setelah pengajuan
        $remainingAfter = $remainingQuota - $deductedDays;

        // Periksa apakah pengajuan melebihi kuota
        $isExceeding = (
            $maxQuota > 0
            && $deductedDays > $remainingQuota
        );

        $result['max_quota'] = $maxQuota;
        $result['used_quota'] = $usedQuota;
        $result['pending_quota'] = $pendingQuota;
        $result['remaining_quota'] = $remainingQuota;
        $result['remaining_after'] = $remainingAfter;
        $result['is_exceeding_max_quota'] = $isExceeding;
        $result['quota_year'] = $year;
        $result['leave_type_name'] = $leaveType?->name ?? 'Cuti';

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }
}
