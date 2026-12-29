<?php

namespace App\Http\Controllers\Member1_Rifaat;

use App\Http\Controllers\Controller;
use App\Models\Member1_Rifaat\DonorProfile;
use App\Models\Member1_Rifaat\HospitalProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SearchController extends Controller
{
    /**
     * Native student-written spherical SQL Haversine proximity search (Feature R15).
     * Earth mean radius R = 6371 km. Uses LEAST/GREATEST clamp to guard ACOS domain [-1, 1].
     */
    public function nearby(Request $request): View
    {
        $user = $request->user();
        $bloodGroups = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

        $validated = $request->validate([
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'radius_km' => 'nullable|numeric|min:1|max:500',
            'target' => 'nullable|string|in:both,donors,hospitals',
            'blood_group' => 'nullable|string|in:all,A+,A-,B+,B-,AB+,AB-,O+,O-',
            'eligible_only' => 'nullable|boolean',
        ]);

        // Default center: authenticated user's saved coordinates or Dhaka Medical College area
        $defaultLat = $user->donorProfile?->latitude
            ?? $user->hospitalProfile?->latitude
            ?? 23.7258000;
        $defaultLng = $user->donorProfile?->longitude
            ?? $user->hospitalProfile?->longitude
            ?? 90.3976000;

        $hasSearch = $request->hasAny(['latitude', 'longitude', 'radius_km', 'target', 'blood_group']);
        $latitude = isset($validated['latitude']) ? (float) $validated['latitude'] : (float) $defaultLat;
        $longitude = isset($validated['longitude']) ? (float) $validated['longitude'] : (float) $defaultLng;
        $radiusKm = isset($validated['radius_km']) ? (float) $validated['radius_km'] : 15.0;
        $target = $validated['target'] ?? 'both';
        $bloodGroup = $validated['blood_group'] ?? 'all';
        $eligibleOnly = $request->boolean('eligible_only', false);

        $nearbyDonors = collect();
        $nearbyHospitals = collect();

        if (in_array($target, ['both', 'donors'], true)) {
            $donorHaversine = $this->buildHaversineSql('donor_profiles.latitude', 'donor_profiles.longitude');

            $donorQuery = DonorProfile::query()
                ->join('users', 'users.id', '=', 'donor_profiles.user_id')
                ->where('users.status', 'active')
                ->where('users.role', User::ROLE_DONOR)
                ->whereNotNull('donor_profiles.latitude')
                ->whereNotNull('donor_profiles.longitude')
                ->select([
                    'donor_profiles.id',
                    'donor_profiles.user_id',
                    'users.name as donor_name',
                    'users.phone as donor_phone',
                    'donor_profiles.blood_group',
                    'donor_profiles.city',
                    'donor_profiles.latitude',
                    'donor_profiles.longitude',
                    'donor_profiles.is_eligible',
                    'donor_profiles.eligibility_status',
                ])
                ->selectRaw("{$donorHaversine} AS distance_km", [$latitude, $longitude, $latitude])
                ->whereRaw("{$donorHaversine} <= (? + 0)", [$latitude, $longitude, $latitude, $radiusKm]);

            if ($bloodGroup !== 'all') {
                $donorQuery->where('donor_profiles.blood_group', $bloodGroup);
            }

            if ($eligibleOnly) {
                $donorQuery->where('donor_profiles.is_eligible', true);
            }

            $nearbyDonors = $donorQuery
                ->orderBy('distance_km', 'asc')
                ->limit(50)
                ->get();
        }

        if (in_array($target, ['both', 'hospitals'], true)) {
            $hospitalHaversine = $this->buildHaversineSql('hospital_profiles.latitude', 'hospital_profiles.longitude');

            $hospitalQuery = HospitalProfile::query()
                ->whereNotNull('hospital_profiles.latitude')
                ->whereNotNull('hospital_profiles.longitude')
                ->select([
                    'hospital_profiles.*',
                ])
                ->selectRaw("{$hospitalHaversine} AS distance_km", [$latitude, $longitude, $latitude])
                ->whereRaw("{$hospitalHaversine} <= (? + 0)", [$latitude, $longitude, $latitude, $radiusKm]);

            if ($bloodGroup !== 'all') {
                $hospitalQuery->whereJsonContains('hospital_profiles.available_blood_groups', $bloodGroup);
            }

            $nearbyHospitals = $hospitalQuery
                ->orderBy('distance_km', 'asc')
                ->limit(50)
                ->get();
        }

        $view = view()->exists('search.nearby')
            ? 'search.nearby'
            : 'member1_rifaat.search.nearby';

        return view($view, [
            'user' => $user,
            'bloodGroups' => $bloodGroups,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'radiusKm' => $radiusKm,
            'target' => $target,
            'bloodGroup' => $bloodGroup,
            'eligibleOnly' => $eligibleOnly,
            'hasSearch' => $hasSearch,
            'nearbyDonors' => $nearbyDonors,
            'nearbyHospitals' => $nearbyHospitals,
        ]);
    }

    /**
     * Save or update the authenticated user's geographic coordinates (donor or hospital).
     */
    public function updateMyLocation(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'city' => 'nullable|string|max:100',
            'hospital_name' => 'nullable|string|max:200',
        ]);

        $user = $request->user();

        if ($user->isHospital() && ! empty($validated['hospital_name'])) {
            HospitalProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'hospital_name' => $validated['hospital_name'],
                    'phone' => $user->phone,
                    'email' => $user->email,
                    'city' => $validated['city'] ?? $user->city,
                    'address' => $user->address,
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'available_blood_groups' => User::BLOOD_GROUPS,
                    'is_verified' => true,
                    'is_24_7' => true,
                ]
            );
        } else {
            DonorProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'blood_group' => $user->blood_group,
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'city' => $validated['city'] ?? $user->city,
                ]
            );
        }

        if (! empty($validated['city'])) {
            $user->update(['city' => $validated['city']]);
        }

        return redirect()->route('search.nearby', [
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
        ])->with('success', 'Your geographic coordinates have been updated for proximity matching.');
    }

    /**
     * Seed realistic sample donor & hospital coordinates across Dhaka for immediate demonstration.
     */
    public function seedLocations(): RedirectResponse
    {
        DB::transaction(function () {
            $sampleDonors = [
                [
                    'name' => 'Arif Rahman',
                    'email' => 'arif.proximity@lifepulse.test',
                    'blood_group' => 'O+',
                    'city' => 'Dhaka (Shahbagh)',
                    'lat' => 23.7389000,
                    'lng' => 90.3958000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Tasnim Akter',
                    'email' => 'tasnim.proximity@lifepulse.test',
                    'blood_group' => 'A+',
                    'city' => 'Dhaka (Dhanmondi)',
                    'lat' => 23.7461000,
                    'lng' => 90.3742000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Nafis Chowdhury',
                    'email' => 'nafis.proximity@lifepulse.test',
                    'blood_group' => 'O-',
                    'city' => 'Dhaka (Gulshan)',
                    'lat' => 23.7925000,
                    'lng' => 90.4078000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Farhan Islam',
                    'email' => 'farhan.proximity@lifepulse.test',
                    'blood_group' => 'B+',
                    'city' => 'Dhaka (Uttara)',
                    'lat' => 23.8759000,
                    'lng' => 90.3795000,
                    'eligible' => false,
                ],
                [
                    'name' => 'Sadia Afrin',
                    'email' => 'sadia.proximity@lifepulse.test',
                    'blood_group' => 'O+',
                    'city' => 'Dhaka (Mohammadpur)',
                    'lat' => 23.7654000,
                    'lng' => 90.3592000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Tanvir Ahmed',
                    'email' => 'tanvir.proximity@lifepulse.test',
                    'blood_group' => 'AB+',
                    'city' => 'Dhaka (Khilgaon)',
                    'lat' => 23.7510000,
                    'lng' => 90.4240000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Nusrat Jahan',
                    'email' => 'nusrat.proximity@lifepulse.test',
                    'blood_group' => 'A-',
                    'city' => 'Dhaka (Badda)',
                    'lat' => 23.7810000,
                    'lng' => 90.4255000,
                    'eligible' => true,
                ],
                [
                    'name' => 'Mehedi Hasan',
                    'email' => 'mehedi.proximity@lifepulse.test',
                    'blood_group' => 'B-',
                    'city' => 'Dhaka (Mirpur)',
                    'lat' => 23.8041000,
                    'lng' => 90.3680000,
                    'eligible' => true,
                ],
            ];

            foreach ($sampleDonors as $item) {
                $donorUser = User::firstOrCreate(
                    ['email' => $item['email']],
                    [
                        'name' => $item['name'],
                        'password' => 'password123',
                        'role' => User::ROLE_DONOR,
                        'phone' => '+8801700000000',
                        'blood_group' => $item['blood_group'],
                        'status' => 'active',
                        'city' => $item['city'],
                    ]
                );

                DonorProfile::updateOrCreate(
                    ['user_id' => $donorUser->id],
                    [
                        'blood_group' => $item['blood_group'],
                        'latitude' => $item['lat'],
                        'longitude' => $item['lng'],
                        'city' => $item['city'],
                        'is_eligible' => $item['eligible'],
                        'eligibility_status' => $item['eligible']
                            ? DonorProfile::STATUS_ELIGIBLE
                            : DonorProfile::STATUS_TEMPORARILY_DEFERRED,
                    ]
                );
            }

            $sampleHospitals = [
                [
                    'hospital_name' => 'Dhaka Medical College Blood Bank',
                    'license_number' => 'DGHS-BB-1001',
                    'phone' => '+880-2-55165088',
                    'email' => 'bloodbank@dmch.gov.bd',
                    'city' => 'Dhaka (Bakshibazar)',
                    'address' => 'Secretariat Rd, Dhaka 1000',
                    'latitude' => 23.7258000,
                    'longitude' => 90.3976000,
                    'available_blood_groups' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'Square Hospital Blood Transfusion Unit',
                    'license_number' => 'DGHS-BB-2045',
                    'phone' => '+880-2-8144400',
                    'email' => 'transfusion@squarehospital.com',
                    'city' => 'Dhaka (Panthapath)',
                    'address' => '18/F Bir Uttam Qazi Nuruzzaman Sarak, Dhaka 1205',
                    'latitude' => 23.7529000,
                    'longitude' => 90.3816000,
                    'available_blood_groups' => ['A+', 'B+', 'AB+', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'Evercare Hospital Blood Center',
                    'license_number' => 'DGHS-BB-3092',
                    'phone' => '+880-2-8431661',
                    'email' => 'bloodcenter@evercarebd.com',
                    'city' => 'Dhaka (Bashundhara)',
                    'address' => 'Plot 81, Block E, Bashundhara R/A, Dhaka 1229',
                    'latitude' => 23.8103000,
                    'longitude' => 90.4312000,
                    'available_blood_groups' => ['A+', 'A-', 'B+', 'AB+', 'AB-', 'O+'],
                ],
                [
                    'hospital_name' => 'Labaid Specialized Hospital Blood Bank',
                    'license_number' => 'DGHS-BB-4105',
                    'phone' => '+880-2-58610793',
                    'email' => 'bloodbank@labaidgroup.com',
                    'city' => 'Dhaka (Dhanmondi)',
                    'address' => 'House 06, Road 04, Dhanmondi, Dhaka 1205',
                    'latitude' => 23.7419000,
                    'longitude' => 90.3831000,
                    'available_blood_groups' => ['A+', 'B+', 'AB+', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'Ibn Sina Hospital Blood Bank',
                    'license_number' => 'DGHS-BB-4218',
                    'phone' => '+880-2-9126625',
                    'email' => 'bloodbank@ibnsinatrust.com',
                    'city' => 'Dhaka (Dhanmondi)',
                    'address' => 'House 48, Road 9/A, Dhanmondi, Dhaka 1209',
                    'latitude' => 23.7426000,
                    'longitude' => 90.3728000,
                    'available_blood_groups' => ['A+', 'A-', 'B+', 'B-', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'United Hospital Blood Bank',
                    'license_number' => 'DGHS-BB-5120',
                    'phone' => '+880-2-8836000',
                    'email' => 'bloodbank@uhlbd.com',
                    'city' => 'Dhaka (Gulshan)',
                    'address' => 'Plot 15, Road 71, Gulshan 2, Dhaka 1212',
                    'latitude' => 23.8047000,
                    'longitude' => 90.4158000,
                    'available_blood_groups' => ['A+', 'B+', 'AB+', 'AB-', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'BSMMU Blood Transfusion Department',
                    'license_number' => 'DGHS-BB-1002',
                    'phone' => '+880-2-55165760',
                    'email' => 'transfusion@bsmmu.edu.bd',
                    'city' => 'Dhaka (Shahbagh)',
                    'address' => 'Kazi Nazrul Islam Ave, Shahbagh, Dhaka 1000',
                    'latitude' => 23.7388000,
                    'longitude' => 90.3948000,
                    'available_blood_groups' => ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'Kurmitola General Hospital Blood Bank',
                    'license_number' => 'DGHS-BB-6034',
                    'phone' => '+880-2-55062388',
                    'email' => 'bloodbank@kgh.gov.bd',
                    'city' => 'Dhaka (Cantonment / Khilkhet)',
                    'address' => 'Tongi Diversion Rd, Dhaka Cantonment, Dhaka 1206',
                    'latitude' => 23.8205000,
                    'longitude' => 90.4126000,
                    'available_blood_groups' => ['A+', 'B+', 'O+', 'O-'],
                ],
                [
                    'hospital_name' => 'Mugda Medical College Blood Bank',
                    'license_number' => 'DGHS-BB-7081',
                    'phone' => '+880-2-7276032',
                    'email' => 'bloodbank@mumc.gov.bd',
                    'city' => 'Dhaka (Mugda / Khilgaon)',
                    'address' => 'Hazi Kadam Ali Rd, Mugda, Dhaka 1214',
                    'latitude' => 23.7327000,
                    'longitude' => 90.4310000,
                    'available_blood_groups' => ['A+', 'B+', 'AB+', 'O+'],
                ],
            ];

            foreach ($sampleHospitals as $hospital) {
                HospitalProfile::updateOrCreate(
                    ['hospital_name' => $hospital['hospital_name']],
                    $hospital
                );
            }
        });

        return redirect()->route('search.nearby')
            ->with('success', 'Sample regional donors and verified hospital blood banks loaded for proximity search.');
    }

    /**
     * Native student-written spherical SQL Haversine distance expression (in km).
     */
    private function buildHaversineSql(string $latColumn, string $lngColumn): string
    {
        $this->ensureSqliteMathFunctions();

        return "(6371 * ACOS(LEAST(1.0, GREATEST(-1.0, COS(RADIANS(?)) * COS(RADIANS({$latColumn})) * COS(RADIANS({$lngColumn}) - RADIANS(?)) + SIN(RADIANS(?)) * SIN(RADIANS({$latColumn}))))))";
    }

    /**
     * Register standard SQL math/clamp functions when running under SQLite (e.g. in-memory PHPUnit).
     */
    private function ensureSqliteMathFunctions(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            return;
        }

        $pdo = DB::connection()->getPdo();
        if (method_exists($pdo, 'sqliteCreateFunction')) {
            $pdo->sqliteCreateFunction('RADIANS', fn ($x) => deg2rad((float) $x), 1);
            $pdo->sqliteCreateFunction('COS', fn ($x) => cos((float) $x), 1);
            $pdo->sqliteCreateFunction('SIN', fn ($x) => sin((float) $x), 1);
            $pdo->sqliteCreateFunction('ACOS', fn ($x) => acos((float) $x), 1);
            $pdo->sqliteCreateFunction('LEAST', fn ($a, $b) => min((float) $a, (float) $b), 2);
            $pdo->sqliteCreateFunction('GREATEST', fn ($a, $b) => max((float) $a, (float) $b), 2);
        }
    }
}
