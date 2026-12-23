<?php

namespace App\Services\Member1_Siam;

/**
 * Pure ABO / Rh(D) red-cell compatibility matrix (Feature 4).
 *
 * Implements the standard red-cell compatibility rules used in
 * non-emergency transfusion:
 *   - O- is the universal donor (compatible with every recipient).
 *   - AB+ is the universal recipient (can receive from everyone).
 *   - Otherwise the recipient's plasma must not contain anti-A,
 *     anti-B or anti-Rh(D) antibodies that agglutinate the donor's
 *     red cells. In practice this means a recipient can receive
 *     red cells from a donor only if every antigen present on the
 *     donor's red cells is also present on the recipient's red cells.
 *
 * The class is stateless and resolvable from the container.
 */
class BloodCompatibilityService
{
    /** Canonical list of the 8 ABO/Rh blood groups. */
    public const ALL_GROUPS = [
        'O-', 'O+', 'A-', 'A+', 'B-', 'B+', 'AB-', 'AB+',
    ];

    /**
     * Split a blood group code into its antigen map.
     *
     * @return array{A: bool, B: bool, D: bool}
     */
    protected function antigens(string $group): array
    {
        $group = strtoupper(trim($group));

        return [
            'A' => str_starts_with($group, 'A') || str_contains($group, 'AB'),
            'B' => str_starts_with($group, 'B') || str_contains($group, 'AB'),
            'D' => str_ends_with($group, '+'),
        ];
    }

    /**
     * Can a donor with blood group $donorGroup give red cells to a
     * recipient with blood group $recipientGroup?
     *
     * Rule: every antigen on the donor's cells must also be present
     * on the recipient's cells (otherwise the recipient has the
     * corresponding antibody in plasma and the cells agglutinate).
     */
    public function isCompatible(string $recipientGroup, string $donorGroup): bool
    {
        $r = $this->antigens($recipientGroup);
        $d = $this->antigens($donorGroup);

        if ($d['A'] && ! $r['A']) {
            return false;
        }
        if ($d['B'] && ! $r['B']) {
            return false;
        }
        if ($d['D'] && ! $r['D']) {
            return false;
        }

        return true;
    }

    /**
     * Return the list of blood groups whose red cells are compatible
     * with a recipient of $recipientGroup.
     *
     * @return string[]
     */
    public function compatibleDonorGroups(string $recipientGroup): array
    {
        $recipientGroup = strtoupper(trim($recipientGroup));

        $compatible = [];
        foreach (self::ALL_GROUPS as $donor) {
            if ($this->isCompatible($recipientGroup, $donor)) {
                $compatible[] = $donor;
            }
        }

        return $compatible;
    }

    /**
     * A coarse "compatibility tier" score 0..100 used by the matching
     * engine to favour exact-group donors over O- (universal) donors,
     * which in turn are favoured over other compatible groups.
     *
     *  - exact group match -> 100
     *  - donor is O-       -> 90  (universal donor, low antibody risk)
     *  - any other compat.  -> 70
     */
    public function compatibilityTierScore(string $recipientGroup, string $donorGroup): int
    {
        $recipientGroup = strtoupper(trim($recipientGroup));
        $donorGroup     = strtoupper(trim($donorGroup));

        if (! $this->isCompatible($recipientGroup, $donorGroup)) {
            return 0;
        }
        if ($donorGroup === $recipientGroup) {
            return 100;
        }
        if ($donorGroup === 'O-') {
            return 90;
        }

        return 70;
    }
}
