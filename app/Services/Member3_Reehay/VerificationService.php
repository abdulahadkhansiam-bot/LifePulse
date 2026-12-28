<?php

namespace App\Services\Member3_Reehay;

use App\Models\Member1_Rifaat\HospitalProfile;
use App\Models\Member1_Rifaat\UserNotification;
use App\Models\Member3_Reehay\HospitalVerification;
use App\Models\Member3_Reehay\VerificationLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;

class VerificationService
{
    /**
     * Submit a new institutional KYC verification application.
     * Uploaded license documents are stored privately on the `local` disk.
     */
    public function submitApplication(User $applicant, array $data, ?UploadedFile $document = null): HospitalVerification
    {
        return DB::transaction(function () use ($applicant, $data, $document) {
            $docMeta = [
                'document_path' => null,
                'document_original_name' => null,
                'document_mime' => null,
                'document_size_kb' => null,
            ];

            if ($document) {
                $safeName = Str::uuid() . '.' . strtolower($document->getClientOriginalExtension() ?: 'bin');
                $path = $document->storeAs('institutional-verifications', $safeName, 'local');

                $docMeta = [
                    'document_path' => $path,
                    'document_original_name' => $document->getClientOriginalName(),
                    'document_mime' => $document->getMimeType(),
                    'document_size_kb' => (int) max(1, ceil($document->getSize() / 1024)),
                ];
            }

            $hospitalProfile = null;
            if (Schema::hasTable('hospital_profiles')) {
                $hospitalProfile = HospitalProfile::where('user_id', $applicant->id)->first();
            }

            $verification = HospitalVerification::create(array_merge([
                'user_id' => $applicant->id,
                'hospital_profile_id' => $hospitalProfile?->id,
                'institution_name' => $data['institution_name'],
                'institution_type' => $data['institution_type'],
                'license_number' => strtoupper(trim($data['license_number'])),
                'registration_authority' => $data['registration_authority'] ?? null,
                'license_expires_at' => $data['license_expires_at'] ?? null,
                'contact_person' => $data['contact_person'],
                'contact_phone' => $data['contact_phone'],
                'official_email' => strtolower(trim($data['official_email'])),
                'city' => $data['city'],
                'address' => $data['address'],
                'status' => HospitalVerification::STATUS_PENDING,
                'submitted_at' => Carbon::now(),
            ], $docMeta));

            VerificationLog::create([
                'hospital_verification_id' => $verification->id,
                'actor_id' => $applicant->id,
                'from_status' => null,
                'to_status' => HospitalVerification::STATUS_PENDING,
                'notes' => 'Application submitted for institutional KYC verification.',
            ]);

            if ($hospitalProfile && $hospitalProfile->is_verified) {
                // Keep existing profile status unless admin suspends/rejects.
            }

            return $verification;
        });
    }

    /**
     * Transition a verification application to a new valid status.
     */
    public function transitionStatus(
        HospitalVerification $verification,
        User $admin,
        string $targetStatus,
        ?string $notes = null,
        ?string $rejectionReason = null
    ): HospitalVerification {
        if (! $verification->canTransitionTo($targetStatus)) {
            throw new InvalidArgumentException(
                "Invalid status transition from '{$verification->status}' to '{$targetStatus}'."
            );
        }

        if (in_array($targetStatus, [HospitalVerification::STATUS_REJECTED, HospitalVerification::STATUS_SUSPENDED], true)
            && empty(trim((string) $rejectionReason)) && empty(trim((string) $notes))) {
            throw new InvalidArgumentException(
                'A reason or review note is required when rejecting or suspending an institution.'
            );
        }

        return DB::transaction(function () use ($verification, $admin, $targetStatus, $notes, $rejectionReason) {
            $fromStatus = $verification->status;

            $updates = [
                'status' => $targetStatus,
                'reviewed_by' => $admin->id,
                'reviewed_at' => Carbon::now(),
                'review_notes' => $notes ?? $verification->review_notes,
            ];

            if ($targetStatus === HospitalVerification::STATUS_APPROVED) {
                $updates['verified_badge_code'] = $verification->verified_badge_code ?: $this->generateBadgeCode();
                $updates['rejection_reason'] = null;
            } elseif (in_array($targetStatus, [HospitalVerification::STATUS_REJECTED, HospitalVerification::STATUS_SUSPENDED], true)) {
                $updates['rejection_reason'] = $rejectionReason ?: $notes;
            } elseif ($targetStatus === HospitalVerification::STATUS_PENDING) {
                $updates['rejection_reason'] = null;
            }

            $verification->update($updates);

            // Sync with shared hospital_profiles table if linked
            if ($verification->hospital_profile_id && Schema::hasTable('hospital_profiles')) {
                $isVerified = $targetStatus === HospitalVerification::STATUS_APPROVED;
                if (in_array($targetStatus, [
                    HospitalVerification::STATUS_APPROVED,
                    HospitalVerification::STATUS_REJECTED,
                    HospitalVerification::STATUS_SUSPENDED,
                ], true)) {
                    HospitalProfile::where('id', $verification->hospital_profile_id)->update([
                        'is_verified' => $isVerified,
                        'license_number' => $verification->license_number,
                    ]);
                }
            }

            VerificationLog::create([
                'hospital_verification_id' => $verification->id,
                'actor_id' => $admin->id,
                'from_status' => $fromStatus,
                'to_status' => $targetStatus,
                'notes' => $rejectionReason ?: ($notes ?: "Status changed to {$targetStatus}."),
            ]);

            $this->notifyApplicant($verification, $targetStatus);

            return $verification->fresh(['logs.actor', 'applicant', 'reviewer']);
        });
    }

    /**
     * Generate a unique institutional verified badge code (e.g. LP-VER-2026-AB12CD).
     */
    protected function generateBadgeCode(): string
    {
        $year = Carbon::now()->format('Y');

        do {
            $code = 'LP-VER-' . $year . '-' . strtoupper(Str::random(6));
        } while (HospitalVerification::where('verified_badge_code', $code)->exists());

        return $code;
    }

    /**
     * Send an in-app notification to the applicant on status updates (if R17 table exists).
     */
    protected function notifyApplicant(HospitalVerification $verification, string $status): void
    {
        if (! Schema::hasTable('user_notifications')) {
            return;
        }

        $severity = match ($status) {
            HospitalVerification::STATUS_APPROVED => UserNotification::SEVERITY_INFO,
            HospitalVerification::STATUS_REJECTED, HospitalVerification::STATUS_SUSPENDED => UserNotification::SEVERITY_CRITICAL,
            default => UserNotification::SEVERITY_WARNING,
        };

        $label = HospitalVerification::STATUS_LABELS[$status] ?? ucfirst($status);

        try {
            UserNotification::create([
                'user_id' => $verification->user_id,
                'category' => UserNotification::CATEGORY_SYSTEM,
                'severity' => $severity,
                'title' => "Verification Update: {$verification->institution_name}",
                'message' => "Your institutional KYC application is now marked as: {$label}.",
                'action_label' => 'View Application',
                'metadata' => [
                    'verification_id' => $verification->id,
                    'status' => $status,
                    'badge_code' => $verification->verified_badge_code,
                ],
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-fatal: do not interrupt review transition.
        }
    }
}
