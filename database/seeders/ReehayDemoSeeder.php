<?php

namespace Database\Seeders;

use App\Models\Member3_Reehay\DonorDonation;
use App\Models\Member3_Reehay\DonorReliabilityEvent;
use App\Models\Member3_Reehay\HospitalVerification;
use App\Models\Member4_Mashud\BloodRequest;
use App\Models\User;
use App\Services\Member3_Reehay\MilestoneService;
use App\Services\Member3_Reehay\ReliabilityScoreService;
use App\Services\Member3_Reehay\VerificationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Idempotent demo seeder for Member 3 (Reehay Sabah Samama — 23201674).
 * Populates realistic accounts and records across all 5 features:
 *   - R2:  Milestone & Card Generation
 *   - R3:  Blood Request Tracking
 *   - R6:  Emergency Escalation (SOS)
 *   - R13: Donor Reliability Score
 *   - R19: Institutional KYC Verification
 */
class ReehayDemoSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('Password123!');

        $admin = User::updateOrCreate(
            ['email' => 'mashud@lifepulse.org'],
            [
                'name' => 'Mashud Hasan',
                'password' => $password,
                'role' => User::ROLE_ADMIN,
                'blood_group' => 'AB+',
                'phone' => '01711000004',
                'city' => 'Dhaka',
                'address' => 'Gulshan, Dhaka',
                'status' => 'active',
            ]
        );

        // ─── Dummy Accounts ─────────────────────────────────────────
        $ayesha = User::updateOrCreate(
            ['email' => 'ayesha.donor@lifepulse.org'],
            [
                'name' => 'Ayesha Rahman',
                'password' => $password,
                'role' => User::ROLE_DONOR,
                'blood_group' => 'O-',
                'phone' => '01722000101',
                'city' => 'Dhaka',
                'address' => 'Banani, Dhaka',
                'status' => 'active',
            ]
        );

        $tanvir = User::updateOrCreate(
            ['email' => 'tanvir.donor@lifepulse.org'],
            [
                'name' => 'Tanvir Ahmed',
                'password' => $password,
                'role' => User::ROLE_DONOR,
                'blood_group' => 'A+',
                'phone' => '01722000102',
                'city' => 'Dhaka',
                'address' => 'Uttara Sector 7, Dhaka',
                'status' => 'active',
            ]
        );

        $nadia = User::updateOrCreate(
            ['email' => 'nadia.donor@lifepulse.org'],
            [
                'name' => 'Nadia Islam',
                'password' => $password,
                'role' => User::ROLE_DONOR,
                'blood_group' => 'AB-',
                'phone' => '01722000103',
                'city' => 'Chattogram',
                'address' => 'Nasirabad, Chattogram',
                'status' => 'active',
            ]
        );

        $dmchBank = User::updateOrCreate(
            ['email' => 'dmch.bank@lifepulse.org'],
            [
                'name' => 'DMCH Blood Bank',
                'password' => $password,
                'role' => User::ROLE_HOSPITAL,
                'blood_group' => 'O+',
                'phone' => '01722000201',
                'city' => 'Dhaka',
                'address' => 'Secretariat Road, Dhaka 1000',
                'status' => 'active',
            ]
        );

        $squareHospital = User::updateOrCreate(
            ['email' => 'square.hospital@lifepulse.org'],
            [
                'name' => 'Square Hospital Blood Center',
                'password' => $password,
                'role' => User::ROLE_HOSPITAL,
                'blood_group' => 'B+',
                'phone' => '01722000202',
                'city' => 'Dhaka',
                'address' => '18/F Bir Uttam Qazi Nuruzzaman Sarak, Dhaka',
                'status' => 'active',
            ]
        );

        $redCrescent = User::updateOrCreate(
            ['email' => 'redcrescent.ngo@lifepulse.org'],
            [
                'name' => 'Metro Voluntary Blood NGO',
                'password' => $password,
                'role' => User::ROLE_HOSPITAL,
                'blood_group' => 'A-',
                'phone' => '01722000203',
                'city' => 'Sylhet',
                'address' => 'Zindabazar, Sylhet',
                'status' => 'active',
            ]
        );

        $karim = User::updateOrCreate(
            ['email' => 'karim.requester@lifepulse.org'],
            [
                'name' => 'Karim Hossain',
                'password' => $password,
                'role' => User::ROLE_REQUESTER,
                'blood_group' => 'O-',
                'phone' => '01722000301',
                'city' => 'Dhaka',
                'address' => 'Mohakhali, Dhaka',
                'status' => 'active',
            ]
        );

        $milestoneService = app(MilestoneService::class);
        $reliabilityService = app(ReliabilityScoreService::class);
        $verificationService = app(VerificationService::class);

        // ─── R2: Milestones, Verified Donations & Digital Cards ─────
        if (DonorDonation::where('user_id', $ayesha->id)->count() === 0) {
            foreach ([16, 12, 9, 6, 2] as $i => $monthsAgo) {
                $milestoneService->recordDonation($ayesha, [
                    'donation_date' => Carbon::now()->subMonths($monthsAgo)->toDateString(),
                    'blood_group' => 'O-',
                    'component_type' => $i % 2 === 0 ? 'whole_blood' : 'platelets',
                    'volume_ml' => 450,
                    'center_name' => $i % 2 === 0 ? 'DMCH Blood Bank' : 'Quantum Blood Lab',
                    'notes' => 'Routine verified donation (demo data).',
                ], $admin);
            }
        }
        if (\App\Models\Member3_Reehay\DonorCard::where('user_id', $ayesha->id)->count() === 0) {
            $milestoneService->generateCard($ayesha);
        }

        if (DonorDonation::where('user_id', $tanvir->id)->count() === 0) {
            foreach ([10, 6, 1] as $monthsAgo) {
                $milestoneService->recordDonation($tanvir, [
                    'donation_date' => Carbon::now()->subMonths($monthsAgo)->toDateString(),
                    'blood_group' => 'A+',
                    'component_type' => 'whole_blood',
                    'volume_ml' => 450,
                    'center_name' => 'Square Hospital Blood Center',
                    'notes' => 'Scheduled voluntary donation (demo data).',
                ], $admin);
            }
        }
        if (\App\Models\Member3_Reehay\DonorCard::where('user_id', $tanvir->id)->count() === 0) {
            $milestoneService->generateCard($tanvir);
        }

        if (DonorDonation::where('user_id', $nadia->id)->count() === 0) {
            // 1 verified donation (unlocks First Drop)
            $milestoneService->recordDonation($nadia, [
                'donation_date' => Carbon::now()->subMonths(5)->toDateString(),
                'blood_group' => 'AB-',
                'component_type' => 'whole_blood',
                'volume_ml' => 450,
                'center_name' => 'Chattogram Medical Center',
                'notes' => 'Initial verified donation (demo data).',
            ], $admin);

            // 1 pending self-logged donation (for Hospital/Admin to verify)
            $milestoneService->recordDonation($nadia, [
                'donation_date' => Carbon::now()->subDays(3)->toDateString(),
                'blood_group' => 'AB-',
                'component_type' => 'whole_blood',
                'volume_ml' => 450,
                'center_name' => 'Sandhani Voluntary Center',
                'notes' => 'Awaiting hospital confirmation (demo data).',
            ], $nadia);
        }

        // ─── R13: Reliability Score Events & Varied Tiers ───────────
        if (DonorReliabilityEvent::where('user_id', $ayesha->id)->count() === 0) {
            // Exemplary tier (target ~93)
            $reliabilityService->recalculateFromHistory($ayesha); // 50 + 5*10 = 100
            $reliabilityService->recordEvent($ayesha, DonorReliabilityEvent::EVENT_OUTREACH_ACCEPTED, 'Accepted SOS O- alert promptly', null, 'demo', null, $admin->id);
            $reliabilityService->recordEvent($ayesha, DonorReliabilityEvent::EVENT_FAST_RESPONSE, 'Responded within 6 minutes', null, 'demo', null, $admin->id);
            $reliabilityService->recordEvent($ayesha, DonorReliabilityEvent::EVENT_MANUAL_ADJUSTMENT, 'Calibrated exemplary baseline (demo)', -10, 'demo', null, $admin->id);
        }

        if (DonorReliabilityEvent::where('user_id', $tanvir->id)->count() === 0) {
            // Reliable tier (target ~81)
            $reliabilityService->recalculateFromHistory($tanvir); // 50 + 3*10 = 80
            $reliabilityService->recordEvent($tanvir, DonorReliabilityEvent::EVENT_OUTREACH_ACCEPTED, 'Confirmed weekend donation drive', null, 'demo', null, $admin->id);
            $reliabilityService->recordEvent($tanvir, DonorReliabilityEvent::EVENT_OUTREACH_IGNORED, 'Missed one late-night SMS alert', null, 'demo', null, $admin->id);
        }

        if (DonorReliabilityEvent::where('user_id', $nadia->id)->count() === 0) {
            // Watchlist tier (target ~39)
            $reliabilityService->recalculateFromHistory($nadia); // 50 + 1*10 = 60
            $reliabilityService->recordEvent($nadia, DonorReliabilityEvent::EVENT_APPOINTMENT_NO_SHOW, 'Missed confirmed appointment without notice', null, 'demo', null, $admin->id);
            $reliabilityService->recordEvent($nadia, DonorReliabilityEvent::EVENT_APPOINTMENT_CANCELLED_LATE, 'Cancelled 3 hours before slot', null, 'demo', null, $admin->id);
            $reliabilityService->recordEvent($nadia, DonorReliabilityEvent::EVENT_OUTREACH_IGNORED, 'SOS alert timed out', null, 'demo', null, $admin->id);
        }

        // ─── R19: Institutional KYC Verifications ───────────────────
        if (! HospitalVerification::where('license_number', 'DGHS-BB-2026-001')->exists()) {
            $v1 = $verificationService->submitApplication($dmchBank, [
                'institution_name' => 'DMCH Blood Bank',
                'institution_type' => 'blood_bank',
                'license_number' => 'DGHS-BB-2026-001',
                'registration_authority' => 'DGHS Bangladesh',
                'license_expires_at' => Carbon::now()->addYears(2)->toDateString(),
                'contact_person' => 'Dr. Farhana Kabir',
                'contact_phone' => '01722000201',
                'official_email' => 'dmch.bank@lifepulse.org',
                'city' => 'Dhaka',
                'address' => 'Secretariat Road, Dhaka 1000',
            ]);
            $verificationService->transitionStatus($v1, $admin, HospitalVerification::STATUS_UNDER_REVIEW, 'Checking DGHS registry records.');
            $verificationService->transitionStatus($v1, $admin, HospitalVerification::STATUS_APPROVED, 'Valid blood bank license confirmed.');
        }

        if (! HospitalVerification::where('license_number', 'DGHS-HP-2026-002')->exists()) {
            $v2 = $verificationService->submitApplication($squareHospital, [
                'institution_name' => 'Square Hospital Blood Center',
                'institution_type' => 'hospital',
                'license_number' => 'DGHS-HP-2026-002',
                'registration_authority' => 'DGHS Bangladesh',
                'license_expires_at' => Carbon::now()->addYear()->toDateString(),
                'contact_person' => 'Dr. Mahbub Alam',
                'contact_phone' => '01722000202',
                'official_email' => 'square.hospital@lifepulse.org',
                'city' => 'Dhaka',
                'address' => '18/F Bir Uttam Qazi Nuruzzaman Sarak, Dhaka',
            ]);
            $verificationService->transitionStatus($v2, $admin, HospitalVerification::STATUS_UNDER_REVIEW, 'Awaiting final document signature check.');
        }

        if (! HospitalVerification::where('license_number', 'NGO-BD-2026-003')->exists()) {
            $v3 = $verificationService->submitApplication($redCrescent, [
                'institution_name' => 'Metro Voluntary Blood NGO',
                'institution_type' => 'ngo',
                'license_number' => 'NGO-BD-2026-003',
                'registration_authority' => 'NGO Affairs Bureau',
                'license_expires_at' => Carbon::now()->subMonth()->toDateString(),
                'contact_person' => 'Samiul Haque',
                'contact_phone' => '01722000203',
                'official_email' => 'redcrescent.ngo@lifepulse.org',
                'city' => 'Sylhet',
                'address' => 'Zindabazar, Sylhet',
            ]);
            $verificationService->transitionStatus(
                $v3,
                $admin,
                HospitalVerification::STATUS_REJECTED,
                'License appears expired; please upload renewed certificate.',
                'Submitted registration license expired last month.'
            );
        }

        // ─── R3 & R6: Blood Requests & Emergency SOS Escalations ────
        if (BloodRequest::where('patient_name', 'Rafiqul Islam')->count() === 0) {
            BloodRequest::create([
                'user_id' => $karim->id,
                'patient_name' => 'Rafiqul Islam',
                'blood_group' => 'O-',
                'component_type' => 'red_cells',
                'units_needed' => 3,
                'units_fulfilled' => 1,
                'hospital_name' => 'DMCH Blood Bank',
                'city' => 'Dhaka',
                'latitude' => 23.7261,
                'longitude' => 90.3976,
                'status' => BloodRequest::STATUS_PARTIAL,
                'urgency' => BloodRequest::URGENCY_CRITICAL,
                'deadline_at' => Carbon::now()->addHours(4),
                'notes' => 'Emergency trauma surgery in ICU-2. SOS broadcast active.',
                'is_emergency' => true,
                'emergency_level' => BloodRequest::EMERGENCY_SOS_CRITICAL,
                'current_radius_km' => BloodRequest::RADIUS_TIER_2,
                'escalation_count' => 1,
                'last_escalated_at' => Carbon::now()->subMinutes(12),
                'is_broadcast_pinned' => true,
                'contact_phone' => '01722000301',
            ]);
        }

        if (BloodRequest::where('patient_name', 'Sumaiya Akter')->count() === 0) {
            BloodRequest::create([
                'user_id' => $karim->id,
                'patient_name' => 'Sumaiya Akter',
                'blood_group' => 'A+',
                'component_type' => 'platelets',
                'units_needed' => 2,
                'units_fulfilled' => 0,
                'hospital_name' => 'Square Hospital Blood Center',
                'city' => 'Dhaka',
                'latitude' => 23.7528,
                'longitude' => 90.3816,
                'status' => BloodRequest::STATUS_OPEN,
                'urgency' => BloodRequest::URGENCY_URGENT,
                'deadline_at' => Carbon::now()->addHours(10),
                'notes' => 'Dengue patient requiring single-donor platelets.',
                'is_emergency' => true,
                'emergency_level' => BloodRequest::EMERGENCY_URGENT_ESCALATED,
                'current_radius_km' => BloodRequest::RADIUS_TIER_1,
                'escalation_count' => 0,
                'is_broadcast_pinned' => false,
                'contact_phone' => '01722000301',
            ]);
        }

        if (BloodRequest::where('patient_name', 'Kamrul Hasan')->count() === 0) {
            BloodRequest::create([
                'user_id' => $karim->id,
                'patient_name' => 'Kamrul Hasan',
                'blood_group' => 'B+',
                'component_type' => 'whole_blood',
                'units_needed' => 2,
                'units_fulfilled' => 0,
                'hospital_name' => 'Bangabandhu Sheikh Mujib Medical University',
                'city' => 'Dhaka',
                'status' => BloodRequest::STATUS_OPEN,
                'urgency' => BloodRequest::URGENCY_NORMAL,
                'deadline_at' => Carbon::now()->addDays(2),
                'notes' => 'Scheduled orthopedic procedure.',
                'is_emergency' => false,
                'contact_phone' => '01722000301',
            ]);
        }

        if (BloodRequest::where('patient_name', 'Farzana Yasmin')->count() === 0) {
            BloodRequest::create([
                'user_id' => $karim->id,
                'patient_name' => 'Farzana Yasmin',
                'blood_group' => 'AB-',
                'component_type' => 'plasma',
                'units_needed' => 2,
                'units_fulfilled' => 2,
                'hospital_name' => 'Evercare Hospital Dhaka',
                'city' => 'Dhaka',
                'status' => BloodRequest::STATUS_FULFILLED,
                'urgency' => BloodRequest::URGENCY_URGENT,
                'deadline_at' => Carbon::now()->subHours(6),
                'notes' => 'All required units collected and verified.',
                'is_emergency' => false,
                'contact_phone' => '01722000301',
            ]);
        }
    }
}
