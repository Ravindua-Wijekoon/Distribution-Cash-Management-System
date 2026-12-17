<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Canonicalises noisy outlet names so the same real-world shop, spelled many
 * different ways across Excel uploads, collapses to one comparable key.
 *
 * Rules (per spec 8.2): uppercase, trim, collapse internal whitespace, strip
 * punctuation, and standardise legal-entity tokens (PVT / PRIVATE / PVT LTD).
 */
class NameNormalizer
{
    public static function normalize(?string $raw): string
    {
        if ($raw === null) {
            return '';
        }

        // Latin transliteration + uppercase.
        $value = Str::upper(Str::ascii(trim($raw)));

        // Strip punctuation: () [] . , / \ - and stray quotes.
        $value = preg_replace('/[()\[\]\.,\/\\\\\-\'"&]+/u', ' ', $value);

        // Collapse internal whitespace.
        $value = preg_replace('/\s+/u', ' ', $value);
        $value = trim($value);

        // Standardise legal-entity tokens to a single canonical form.
        // PRIVATE -> PVT, then drop a trailing "PVT LTD" / "PVT" / "LTD" noise pair
        // into one canonical "PVT LTD" marker so spelling variants collapse.
        $value = preg_replace('/\bPRIVATE\b/u', 'PVT', $value);
        $value = preg_replace('/\bLIMITED\b/u', 'LTD', $value);

        // Normalise "PVT LTD" / "PVT" / "LTD" sequences to a single canonical token.
        $value = preg_replace('/\bPVT\s+LTD\b/u', 'PVTLTD', $value);
        $value = preg_replace('/\bPVT\b/u', 'PVTLTD', $value);
        $value = preg_replace('/\bLTD\b/u', 'PVTLTD', $value);
        $value = preg_replace('/\bPVTLTD\b(\s+PVTLTD\b)+/u', 'PVTLTD', $value);

        $value = preg_replace('/\s+/u', ' ', $value);

        return trim($value);
    }

    /**
     * A tidy display name for storing a brand-new shop in the shared master.
     * Collapses whitespace and, when the raw text is single-case (e.g. an
     * ALL-CAPS or all-lowercase cash form), converts it to Title Case while
     * keeping common legal-entity tokens readable. Mixed-case input (already
     * typed nicely) is left as-is. The matching key is unaffected — it is
     * always derived via normalize().
     */
    public static function displayName(?string $raw): string
    {
        $value = trim(preg_replace('/\s+/u', ' ', (string) $raw));

        if ($value === '') {
            return '';
        }

        // Only re-case when the text is entirely upper or entirely lower.
        if ($value === Str::upper($value) || $value === Str::lower($value)) {
            $value = Str::title(Str::lower($value));

            // Restore conventional capitalisation for legal-entity tokens.
            $replacements = [
                '/\bPvt\b/u' => 'Pvt', '/\bLtd\b/u' => 'Ltd',
                '/\bPlc\b/u' => 'PLC', '/\bLlc\b/u' => 'LLC',
            ];
            $value = preg_replace(array_keys($replacements), array_values($replacements), $value);
        }

        return $value;
    }
}
