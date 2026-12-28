# Member 3: Reehay Sabah Samama (23201674) - Controllers

**Domain:** Emergency Escalation, Verification & Donor Recognition

## Implemented Controllers (This Package)
1. **Feature R2 — Milestone & Card Generation (`MilestoneController.php`):**
   - Verified donation logging, automated tier evaluation, digital donor card generation, SVG download, and public card authenticity verification.
2. **Feature R13 — Donor Reliability Score (`ReliabilityController.php`):**
   - Weighted event ledger, score snapshots clamped to `0–100`, live history recalculation across appointments/outreach/donations, and donor reliability rankings.
3. **Feature R19 — Institutional Verification (`VerificationController.php`):**
   - Hospital/blood bank KYC application submission with private document upload, admin state-machine review workflow, audit timeline, badge issuance, and public verified directory.

See `INTEGRATION_GUIDE_REEHAY.md` at the repository root for exact drop-in wiring snippets.
