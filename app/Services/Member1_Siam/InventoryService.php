<?php

namespace App\Services\Member1_Siam;

use App\Models\Member1_Siam\BloodRequest;
use App\Models\Member1_Siam\BloodUnit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Member 1 (Siam) — Feature R7: Blood inventory management with FEFO
 * (first-expiry-first-out) issuing.
 *
 * The service is the single entry point for any state transition on a
 * BloodUnit that affects inventory availability:
 *
 *      available ──reserve──▶ reserved ──issue──▶ transfused
 *      available ───────────issueDirect──────────▶ transfused
 *      reserved  ──release──▶ available
 *      available|reserved ──flagExpired──▶ expired
 *
 * Writes run inside DB::transaction() with `->lockForUpdate()` on the
 * selected rows so concurrent requests cannot allocate the same unit.
 *
 * IMPORTANT — this version is adapted to the team's shared schema:
 *   - filters by `hospital_name` (string) instead of `center_id` (FK)
 *   - reads `component_type` column (not `component`)
 *   - sets status to `transfused` (team's enum value; Member 1's
 *     BloodUnit::STATUS_ISSUED constant is aliased to 'transfused')
 *   - reads `units_needed` from the request (not `units_required`)
 *   - component values use the team's enum ('whole_blood', 'red_cells',
 *     'plasma', 'platelets') — Member 1's BloodUnit::normalizeComponent()
 *     translates any short-form values.
 */
class InventoryService
{
    /**
     * Reserve the N oldest-expiring available units of matching group +
     * component at the request's hospital.
     *
     * @return array{reserved: Collection<int, BloodUnit>, short: int}
     */
    public function reserveUnits(BloodRequest $request, int $units): array
    {
        return DB::transaction(function () use ($request, $units) {
            $component = BloodUnit::normalizeComponent($request->component_type);

            $available = BloodUnit::query()
                ->where('hospital_name', $request->hospital_name)
                ->where('blood_group', $request->blood_group)
                ->where('component_type', $component)
                ->where('status', BloodUnit::STATUS_AVAILABLE)
                ->orderBy('expiry_date', 'asc')
                ->orderBy('id', 'asc')
                ->lockForUpdate()
                ->limit(max(0, $units))
                ->get();

            $short = max(0, $units - $available->count());

            $available->each(function (BloodUnit $unit) use ($request) {
                $unit->update([
                    'status'                  => BloodUnit::STATUS_RESERVED,
                    'reserved_for_request_id' => $request->id,
                ]);
            });

            return [
                'reserved' => $available,
                'short'    => $short,
            ];
        });
    }

    /**
     * Move every unit reserved for this request into the 'transfused' state.
     *
     * Updates the request's units_fulfilled counter and triggers
     * refreshStatus() so the request transitions open -> partial -> fulfilled.
     *
     * @return int Number of units issued.
     */
    public function issueReserved(BloodRequest $request): int
    {
        return DB::transaction(function () use ($request) {
            $reserved = BloodUnit::query()
                ->where('reserved_for_request_id', $request->id)
                ->where('status', BloodUnit::STATUS_RESERVED)
                ->lockForUpdate()
                ->get();

            if ($reserved->isEmpty()) {
                return 0;
            }

            $now = now();

            $reserved->each(function (BloodUnit $unit) use ($request, $now) {
                $unit->update([
                    'status'                  => BloodUnit::STATUS_ISSUED, // 'transfused'
                    'issued_at'               => $now,
                    'issued_to_request_id'    => $request->id,
                    'reserved_for_request_id' => null,
                ]);
            });

            $request->refresh();
            $request->units_fulfilled += $reserved->count();
            $request->save();

            $request->refreshStatus();

            return $reserved->count();
        });
    }

    /**
     * Convenience: reserve then immediately issue.
     *
     * @return int Number of units issued.
     */
    public function issueDirect(BloodRequest $request, int $units): int
    {
        $result = $this->reserveUnits($request, $units);

        if ($result['reserved']->isEmpty()) {
            return 0;
        }

        return $this->issueReserved($request);
    }

    /**
     * Release units previously reserved for a request back to available.
     *
     * @return int Number of units released.
     */
    public function releaseReservation(BloodRequest $request): int
    {
        return DB::transaction(function () use ($request) {
            $reserved = BloodUnit::query()
                ->where('reserved_for_request_id', $request->id)
                ->where('status', BloodUnit::STATUS_RESERVED)
                ->lockForUpdate()
                ->get();

            if ($reserved->isEmpty()) {
                return 0;
            }

            $reserved->each(function (BloodUnit $unit) {
                $unit->update([
                    'status'                  => BloodUnit::STATUS_AVAILABLE,
                    'reserved_for_request_id' => null,
                ]);
            });

            return $reserved->count();
        });
    }

    /**
     * Mark every available or reserved unit past its expiry_date as expired.
     *
     * The team's expiry_date is a DATETIME column - we compare against now()
     * rather than today() to catch units that expired earlier today too.
     *
     * @return int Number of units newly flagged as expired.
     */
    public function flagExpired(): int
    {
        return DB::transaction(function () {
            $units = BloodUnit::query()
                ->whereIn('status', [BloodUnit::STATUS_AVAILABLE, BloodUnit::STATUS_RESERVED])
                ->where('expiry_date', '<', now())
                ->lockForUpdate()
                ->get();

            if ($units->isEmpty()) {
                return 0;
            }

            $units->each(function (BloodUnit $unit) {
                $unit->update(['status' => BloodUnit::STATUS_EXPIRED]);
            });

            return $units->count();
        });
    }

    /**
     * Default low-stock thresholds per component, using team's enum values.
     *
     * @return array<string, int>
     */
    public function lowStockThresholds(): array
    {
        return [
            'whole_blood' => 10,
            'plasma'      => 5,
            'platelets'   => 3,
            'red_cells'   => 4,
        ];
    }

    /**
     * Build the list of (hospital, group, component) buckets whose available
     * unit count is below the configured threshold.
     *
     * @return array<int, array{hospital_name: string, blood_group: string, component_type: string, count: int, threshold: int}>
     */
    public function lowStockEntries(): array
    {
        $thresholds = $this->lowStockThresholds();

        $rows = BloodUnit::query()
            ->select('hospital_name', 'blood_group', 'component_type', DB::raw('COUNT(*) as count'))
            ->where('status', BloodUnit::STATUS_AVAILABLE)
            ->groupBy('hospital_name', 'blood_group', 'component_type')
            ->get();

        $entries = [];

        foreach ($rows as $row) {
            $threshold = $thresholds[$row->component_type] ?? 0;
            if ($row->count < $threshold) {
                $entries[] = [
                    'hospital_name'  => $row->hospital_name,
                    'blood_group'    => $row->blood_group,
                    'component_type' => $row->component_type,
                    'count'          => (int) $row->count,
                    'threshold'      => $threshold,
                ];
            }
        }

        return $entries;
    }
}
