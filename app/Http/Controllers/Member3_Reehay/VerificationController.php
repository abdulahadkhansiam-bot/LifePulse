<?php

namespace App\Http\Controllers\Member3_Reehay;

use App\Http\Controllers\Controller;
use App\Http\Requests\Member3_Reehay\ReviewVerificationRequest;
use App\Http\Requests\Member3_Reehay\SubmitVerificationRequest;
use App\Models\Member3_Reehay\HospitalVerification;
use App\Models\User;
use App\Services\Member3_Reehay\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Feature R19: Institutional Verification (Hospital / Blood Bank KYC)
 * Member 3 — Reehay Sabah Samama (23201674)
 */
class VerificationController extends Controller
{
    public function __construct(protected VerificationService $verificationService)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === User::ROLE_ADMIN;
        $statusFilter = $request->query('status');

        if ($statusFilter && ! array_key_exists($statusFilter, HospitalVerification::STATUS_LABELS)) {
            $statusFilter = null;
        }

        $query = HospitalVerification::with(['applicant:id,name,email', 'reviewer:id,name'])
            ->orderByDesc('submitted_at')
            ->orderByDesc('id');

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $verifications = $query->get();

        $countsBase = $isAdmin
            ? HospitalVerification::query()
            : HospitalVerification::where('user_id', $user->id);

        $stats = [
            'total' => (clone $countsBase)->count(),
            'pending' => (clone $countsBase)->where('status', HospitalVerification::STATUS_PENDING)->count(),
            'under_review' => (clone $countsBase)->where('status', HospitalVerification::STATUS_UNDER_REVIEW)->count(),
            'approved' => (clone $countsBase)->where('status', HospitalVerification::STATUS_APPROVED)->count(),
            'rejected' => (clone $countsBase)->where('status', HospitalVerification::STATUS_REJECTED)->count(),
        ];

        return view('member3_reehay.verification.index', [
            'verifications' => $verifications,
            'isAdmin' => $isAdmin,
            'stats' => $stats,
            'statusLabels' => HospitalVerification::STATUS_LABELS,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(): View
    {
        return view('member3_reehay.verification.create', [
            'types' => HospitalVerification::TYPES,
        ]);
    }

    public function store(SubmitVerificationRequest $request): RedirectResponse
    {
        $verification = $this->verificationService->submitApplication(
            $request->user(),
            $request->validated(),
            $request->file('document')
        );

        return redirect()
            ->route('verification.show', $verification->id)
            ->with('success', 'Institutional verification application submitted successfully.');
    }

    public function show(Request $request, int $id): View
    {
        $verification = HospitalVerification::with(['applicant:id,name,email', 'reviewer:id,name', 'logs.actor:id,name'])
            ->findOrFail($id);

        $user = $request->user();
        $isAdmin = $user->role === User::ROLE_ADMIN;

        if ($verification->user_id !== $user->id && ! $isAdmin) {
            abort(403, 'You are not authorized to view this verification application.');
        }

        $allowedTransitions = HospitalVerification::ALLOWED_TRANSITIONS[$verification->status] ?? [];

        return view('member3_reehay.verification.show', [
            'verification' => $verification,
            'isAdmin' => $isAdmin,
            'allowedTransitions' => $allowedTransitions,
            'statusLabels' => HospitalVerification::STATUS_LABELS,
        ]);
    }

    public function downloadDocument(Request $request, int $id): StreamedResponse
    {
        $verification = HospitalVerification::findOrFail($id);
        $user = $request->user();

        if ($verification->user_id !== $user->id && $user->role !== User::ROLE_ADMIN) {
            abort(403, 'You are not authorized to download this document.');
        }

        if (! $verification->document_path || ! Storage::disk('local')->exists($verification->document_path)) {
            abort(404, 'Verification document not found.');
        }

        $downloadName = $verification->document_original_name ?: basename($verification->document_path);

        return Storage::disk('local')->download($verification->document_path, $downloadName);
    }

    public function review(ReviewVerificationRequest $request, int $id): RedirectResponse
    {
        $verification = HospitalVerification::findOrFail($id);
        $data = $request->validated();

        try {
            $updated = $this->verificationService->transitionStatus(
                $verification,
                $request->user(),
                $data['status'],
                $data['review_notes'] ?? null,
                $data['rejection_reason'] ?? null
            );
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('verification.show', $verification->id)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('verification.show', $updated->id)
            ->with('success', "Verification status updated to: {$updated->statusLabel()}.");
    }

    public function directory(): View
    {
        $institutions = HospitalVerification::approved()
            ->orderBy('institution_name')
            ->get([
                'id',
                'institution_name',
                'institution_type',
                'registration_authority',
                'city',
                'address',
                'contact_phone',
                'verified_badge_code',
                'reviewed_at',
            ]);

        return view('member3_reehay.verification.directory', [
            'institutions' => $institutions,
            'types' => HospitalVerification::TYPES,
        ]);
    }
}
