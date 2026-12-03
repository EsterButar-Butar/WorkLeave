<?php

namespace App\Http\Controllers;

use App\Http\Requests\Leave\StoreLeaveRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\DashboardCacheService;
use App\Services\HolidayService;
use App\Services\LeaveBalanceService;
use App\Services\LeaveRequestService;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class LeaveRequestController extends Controller
{
    // Dependency injection untuk service pengajuan cuti dan cache dashboard
    public function __construct(
        protected LeaveRequestService $leaveRequestService,
        protected DashboardCacheService $dashboardCacheService
    ) {
    }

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

            // Simpan lampiran dokumen pendukung dari mitra
            if ($request->hasFile('attachment')) {
                $file = $request->file('attachment');

                // Validasi ekstensi dari daftar putih yang aman
                $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png'];
                $clientExt = strtolower($file->getClientOriginalExtension());
                $guessedExt = strtolower($file->guessExtension() ?: '');
                $extension = in_array($clientExt, $allowedExtensions) ? $clientExt : (in_array($guessedExt, $allowedExtensions) ? $guessedExt : 'pdf');

                // Ambil judul / nama file asli yang diinputkan oleh mitra
                $originalName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $safeTitle = preg_replace('/[^\w\s.-]+/u', '', $originalName);
                $safeTitle = trim($safeTitle) ?: 'dokumen_pendukung';

                // Format penyimpanan dengan timestamp 10 digit agar judul asli mitra tetap utuh dan unik
                $fileName = $safeTitle . '_' . time() . '.' . $extension;

                $path = $file->storeAs(
                    'leave_attachments',
                    $fileName,
                    'public'
                );

                // Simpan juga salinan biner ke DB Cache Supabase agar lampiran tidak hilang di container Vercel
                try {
                    $fileBytes = file_get_contents($file->getRealPath());
                    if ($fileBytes !== false) {
                        Cache::store('database')->forever($this->attachmentBlobKey($path), [
                            'mime' => $file->getMimeType() ?: 'application/octet-stream',
                            'data' => base64_encode($fileBytes),
                        ]);
                    }
                } catch (\Throwable $e) {
                    // Fallback aman ke disk lokal jika DB cache tidak tersedia
                }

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

    // Unduh lampiran pengajuan cuti (mendukung penyimpanan disk lokal maupun fallback DB Supabase)
    public function downloadAttachment(
        Request $request,
        LeaveRequest $leaveRequest
    ): BinaryFileResponse|Response|JsonResponse {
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

        if (!$leaveRequest->attachment_path) {
            abort(404, 'File lampiran tidak ditemukan di penyimpanan server.');
        }

        $downloadName = basename($leaveRequest->attachment_path);

        // Hapus penanda timestamp 10 digit jika ada
        $cleanDownloadName = preg_replace(
            '/_\d{10}(?=\.[^.]+$)/',
            '',
            $downloadName
        );

        // Fallback jika nama file merupakan format sistem lama
        $nameOnly = pathinfo($cleanDownloadName, PATHINFO_FILENAME);
        $extension = pathinfo($cleanDownloadName, PATHINFO_EXTENSION);

        if (
            (strlen($nameOnly) >= 32 && !str_contains($nameOnly, ' '))
            || str_starts_with($nameOnly, 'leave_')
        ) {
            $nameOnly = 'dokumen_pendukung_' . $leaveRequest->id;
        }

        // Kembalikan nama file sama persis dengan nama file asli yang di-attach Mitra
        $finalDownloadName = $extension !== '' ? "{$nameOnly}.{$extension}" : $nameOnly;

        // 1. Jika file tersedia di disk publik lokal, unduh langsung
        if (Storage::disk('public')->exists($leaveRequest->attachment_path)) {
            $fullPath = Storage::disk('public')->path($leaveRequest->attachment_path);
            $mimeType = Storage::disk('public')->mimeType($leaveRequest->attachment_path)
                ?: 'application/octet-stream';

            return response()->download(
                $fullPath,
                $finalDownloadName,
                [
                    'Content-Type' => $mimeType,
                    'X-Content-Type-Options' => 'nosniff',
                ]
            );
        }

        // 2. Fallback: ambil salinan biner dari DB Cache Supabase (untuk container stateless Vercel)
        $blob = null;
        try {
            $blob = Cache::store('database')->get($this->attachmentBlobKey($leaveRequest->attachment_path));
        } catch (\Throwable $e) {
        }

        if (is_array($blob) && !empty($blob['data'])) {
            $binary = base64_decode($blob['data'], true);
            if ($binary !== false) {
                $mimeType = $blob['mime'] ?? 'application/octet-stream';
                $safeHeaderName = str_replace(['"', "\r", "\n"], '', $finalDownloadName);

                return response($binary, 200, [
                    'Content-Type' => $mimeType,
                    'Content-Disposition' => 'attachment; filename="' . $safeHeaderName . '"',
                    'Content-Length' => (string) strlen($binary),
                    'X-Content-Type-Options' => 'nosniff',
                ]);
            }
        }

        abort(404, 'File lampiran tidak ditemukan di penyimpanan server.');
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
        HolidayService $holidayService,
        LeaveBalanceService $balanceService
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
        $startCarbon = Carbon::parse($startDate);
        $requestMonth = (int) $startCarbon->format('m');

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
        $hasSickLeaveThisMonth = false;
        $hasActiveMaternity = false;
        $maternityResetDate = null;

        if ($user && $leaveType) {
            // Cek riwayat cuti sakit di bulan yang sama
            if ($typeUpper === 'SICK') {
                $hasSickLeaveThisMonth = LeaveRequest::where('user_id', $user->id)
                    ->where('leave_type_id', $leaveType->id)
                    ->whereYear('start_date', $year)
                    ->whereMonth('start_date', $requestMonth)
                    ->whereIn('status', [\App\Enums\LeaveStatus::PENDING, \App\Enums\LeaveStatus::APPROVED])
                    ->exists();
            }

            // Cek apakah tanggal pengajuan masih berada dalam masa 90 hari sejak cuti bersalin sebelumnya
            if ($typeUpper === 'MATERNITY') {
                $resetCarbon = $balanceService->getMaternityCooldownResetDate(
                    $user->id,
                    $startDate,
                    $endDate
                );
                $hasActiveMaternity = $resetCarbon !== null;
                $maternityResetDate = $resetCarbon
                    ? $resetCarbon->copy()->locale('id')->translatedFormat('d F Y')
                    : null;
            }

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

        // Hari yang akan dipotong
        $deductedDays = (int) ($result['deducted_days'] ?? 0);

        // Perhitungan sisa kuota sesuai jenis cuti
        if ($typeUpper === 'SICK') {
            $maxQuota = 7;
            $remainingQuota = $hasSickLeaveThisMonth ? 0 : 7;
            $remainingAfter = max(0, $remainingQuota - $deductedDays);
            $isExceeding = $deductedDays > 7 || $hasSickLeaveThisMonth;
        } elseif ($typeUpper === 'MATERNITY') {
            $maxQuota = 90;
            $remainingQuota = $hasActiveMaternity ? 0 : 90;
            $remainingAfter = 0; // Sisa tidak dicicil; kuota reset kembali 90 hari setelah tanggal mulai pengajuan
            $isExceeding = $deductedDays > 90 || $remainingQuota <= 0;
        } else {
            $remainingQuota = max(0, $maxQuota - $usedQuota);
            $remainingAfter = $remainingQuota - $deductedDays;
            $isExceeding = ($maxQuota > 0 && $deductedDays > $remainingQuota);
        }

        $result['max_quota'] = $maxQuota;
        $result['used_quota'] = $usedQuota;
        $result['pending_quota'] = $pendingQuota;
        $result['remaining_quota'] = $remainingQuota;
        $result['remaining_after'] = $remainingAfter;
        $result['is_exceeding_max_quota'] = $isExceeding;
        $result['quota_year'] = $year;
        $result['leave_type_name'] = $leaveType?->name ?? 'Cuti';
        $result['has_sick_leave_this_month'] = $hasSickLeaveThisMonth;
        $result['sick_leave_month_name'] = $startCarbon->translatedFormat('F Y');
        $result['has_active_maternity'] = $hasActiveMaternity;
        $result['has_maternity_this_year'] = $hasActiveMaternity;
        $result['maternity_reset_date'] = $maternityResetDate;
        $result['max_days_without_letter'] = 3;
        $result['max_days_with_letter'] = 7;

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * Ambil daftar hari libur nasional & cuti bersama pada tahun tertentu
     */
    public function holidays(int|string $year, HolidayService $holidayService): JsonResponse
    {
        return response()->json($holidayService->getYearHolidays((int) $year));
    }

    // Buat key penyimpanan unik untuk salinan biner lampiran di DB Cache
    private function attachmentBlobKey(string $attachmentPath): string
    {
        return 'leave_attachment_blob_' . sha1($attachmentPath);
    }
}

