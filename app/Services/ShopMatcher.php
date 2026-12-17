<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Models\Shop;
use App\Models\ShopAlias;
use App\Support\NameNormalizer;
use Illuminate\Support\Collection;

/**
 * Tiered matching pipeline (spec §8.2). Resolves a noisy parsed outlet name to
 * the shared shop master, stopping at the first confident hit:
 *
 *   Tier 1  exact normalized name          -> matched
 *   Tier 2  stored alias                    -> matched
 *   Tier 3a fuzzy score >= high (92)         -> matched
 *   Tier 3b fuzzy score 75..92               -> needs_review (1-3 suggestions)
 *   Tier 3c fuzzy score < 75                 -> new (near-miss list for the guard)
 */
class ShopMatcher
{
    private int $highThreshold;
    private int $midThreshold;
    private int $maxSuggestions;

    /** @var Collection<int, array{id:int,name:string,normalized:string}> */
    private Collection $shops;

    /** @var array<string,int> normalized alias text => shop id */
    private array $aliasMap;

    public function __construct()
    {
        $this->highThreshold = (int) config('kms.matching.high_threshold', 92);
        $this->midThreshold = (int) config('kms.matching.mid_threshold', 75);
        $this->maxSuggestions = (int) config('kms.matching.max_suggestions', 3);

        $this->loadIndex();
    }

    public function loadIndex(): void
    {
        $this->shops = Shop::query()
            ->select('id', 'name', 'normalized_name')
            ->get()
            ->map(fn (Shop $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'normalized' => $s->normalized_name,
            ])
            ->values();

        $this->aliasMap = ShopAlias::query()
            ->pluck('shop_id', 'normalized_alias')
            ->toArray();
    }

    /**
     * Match a single raw outlet name.
     *
     * @return array{
     *     status: string, shop_id: int|null, shop_name: string|null,
     *     score: int, tier: string, suggestions: array<int, array{id:int,name:string,score:int}>
     * }
     */
    public function match(string $rawName): array
    {
        $normalized = NameNormalizer::normalize($rawName);

        // Tier 1 — exact normalized.
        $exact = $this->shops->firstWhere('normalized', $normalized);
        if ($exact && $normalized !== '') {
            return $this->result(MatchStatus::Matched, $exact['id'], $exact['name'], 100, 'exact');
        }

        // Tier 2 — alias.
        if ($normalized !== '' && isset($this->aliasMap[$normalized])) {
            $shopId = $this->aliasMap[$normalized];
            $shop = $this->shops->firstWhere('id', $shopId);
            if ($shop) {
                return $this->result(MatchStatus::Matched, $shop['id'], $shop['name'], 100, 'alias');
            }
        }

        // Tier 3 — fuzzy ranking against the master.
        $ranked = $this->rank($normalized);
        $best = $ranked->first();
        $bestScore = $best['score'] ?? 0;

        $suggestions = $ranked->take($this->maxSuggestions)
            ->map(fn ($r) => ['id' => $r['id'], 'name' => $r['name'], 'score' => $r['score']])
            ->values()
            ->all();

        if ($best && $bestScore >= $this->highThreshold) {
            return $this->result(MatchStatus::Matched, $best['id'], $best['name'], $bestScore, 'fuzzy_high', $suggestions);
        }

        if ($best && $bestScore >= $this->midThreshold) {
            return $this->result(MatchStatus::NeedsReview, null, null, $bestScore, 'fuzzy_mid', $suggestions);
        }

        // Low confidence — new shop, but surface near-misses for the "create anyway" guard.
        return $this->result(MatchStatus::New, null, null, $bestScore, 'fuzzy_low', $suggestions);
    }

    /** Rank all shops by similarity to the normalized query, descending. */
    private function rank(string $normalized): Collection
    {
        if ($normalized === '') {
            return collect();
        }

        return $this->shops
            ->map(function (array $shop) use ($normalized) {
                $shop['score'] = $this->similarity($normalized, $shop['normalized']);

                return $shop;
            })
            ->sortByDesc('score')
            ->values();
    }

    /**
     * Similarity percentage 0..100 combining similar_text() with a
     * Levenshtein-based ratio (helps with truncation, e.g. a name that is a
     * clean prefix of a longer master name scores high).
     */
    public function similarity(string $a, string $b): int
    {
        if ($a === '' || $b === '') {
            return 0;
        }
        if ($a === $b) {
            return 100;
        }

        similar_text($a, $b, $percentSimilar);

        $maxLen = max(strlen($a), strlen($b));
        $lev = levenshtein(
            substr($a, 0, 255),
            substr($b, 0, 255)
        );
        $levRatio = $maxLen > 0 ? (1 - $lev / $maxLen) * 100 : 0;

        // Reward clean prefix containment (truncated upload names).
        $containment = 0;
        if (str_starts_with($b, $a) || str_starts_with($a, $b)) {
            $containment = (min(strlen($a), strlen($b)) / $maxLen) * 100;
        }

        // Token overlap coefficient — when every word of the shorter name appears
        // in the longer one (e.g. a truncated "…CASTLE O VILLA" vs "…VILLA RESORT")
        // this is a strong identity signal. Only trusted for multi-word names.
        $tokenOverlap = 0;
        $ta = array_filter(explode(' ', $a));
        $tb = array_filter(explode(' ', $b));
        $minTokens = min(count($ta), count($tb));
        if ($minTokens >= 2) {
            $intersect = count(array_intersect($ta, $tb));
            $tokenOverlap = ($intersect / $minTokens) * 100;
        }

        return (int) round(max($percentSimilar, $levRatio, $containment, $tokenOverlap));
    }

    /** Shops near a normalized name — used to warn before creating a duplicate. */
    public function nearMisses(string $rawName, int $limit = 3): array
    {
        $normalized = NameNormalizer::normalize($rawName);

        return $this->rank($normalized)
            ->take($limit)
            ->map(fn ($r) => ['id' => $r['id'], 'name' => $r['name'], 'score' => $r['score']])
            ->values()
            ->all();
    }

    private function result(MatchStatus $status, ?int $shopId, ?string $shopName, int $score, string $tier, array $suggestions = []): array
    {
        return [
            'status' => $status->value,
            'shop_id' => $shopId,
            'shop_name' => $shopName,
            'score' => $score,
            'tier' => $tier,
            'suggestions' => $suggestions,
        ];
    }
}
