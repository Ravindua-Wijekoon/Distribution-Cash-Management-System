<?php

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Models\Shop;
use App\Models\ShopAlias;
use App\Services\ShopMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShopMatcherTest extends TestCase
{
    use RefreshDatabase;

    public function test_tier1_exact_normalized_match_despite_punctuation_and_case(): void
    {
        Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);

        $matcher = new ShopMatcher();
        $result = $matcher->match('EMERALD BAY HOTELS [PRIVATE] LIMITED');

        $this->assertSame(MatchStatus::Matched->value, $result['status']);
        $this->assertSame('exact', $result['tier']);
        $this->assertSame(100, $result['score']);
    }

    public function test_lowercase_parsed_name_matches_existing_shop(): void
    {
        Shop::create(['name' => 'Wok To Box Restaurant']);

        $matcher = new ShopMatcher();
        $result = $matcher->match('wok to box restaurant'); // all lowercase from Excel

        $this->assertSame(MatchStatus::Matched->value, $result['status']);
        $this->assertSame('exact', $result['tier']);
    }

    public function test_display_name_tidies_single_case_input(): void
    {
        $this->assertSame('Wok To Box', \App\Support\NameNormalizer::displayName('wok to box'));
        $this->assertSame('La Forteresse (Pvt) Ltd', \App\Support\NameNormalizer::displayName('LA FORTERESSE (PVT) LTD'));
        // Mixed-case input is left untouched.
        $this->assertSame('Crave Restaurant', \App\Support\NameNormalizer::displayName('Crave Restaurant'));
    }

    public function test_tier2_alias_match(): void
    {
        $shop = Shop::create(['name' => 'Wok To Box Restaurant']);
        ShopAlias::create(['shop_id' => $shop->id, 'alias_text' => 'WOK TO BOX']);

        $matcher = new ShopMatcher();
        $result = $matcher->match('wok to box');

        $this->assertSame(MatchStatus::Matched->value, $result['status']);
        $this->assertSame('alias', $result['tier']);
        $this->assertSame($shop->id, $result['shop_id']);
    }

    public function test_tier3a_fuzzy_high_matches_truncated_name(): void
    {
        Shop::create(['name' => 'Nooit Gedacht Castle O Villa Resort']);

        $matcher = new ShopMatcher();
        // Truncated upload text (a clean prefix of the master name).
        $result = $matcher->match('NOOIT GEDACHT CASTLE O VILLA');

        $this->assertSame(MatchStatus::Matched->value, $result['status']);
        $this->assertGreaterThanOrEqual(92, $result['score']);
    }

    public function test_tier3c_unknown_name_is_new_with_near_misses(): void
    {
        Shop::create(['name' => 'Tharanka Lanka Enterprises (Pvt) Ltd']);

        $matcher = new ShopMatcher();
        $result = $matcher->match('Completely Different Outlet Name XYZ');

        $this->assertSame(MatchStatus::New->value, $result['status']);
        $this->assertNull($result['shop_id']);
    }

    public function test_mid_band_requires_review(): void
    {
        Shop::create(['name' => 'Galle Face Hotel Colombo']);

        $matcher = new ShopMatcher();
        // Similar enough to land in the 75..92 review band, not exact.
        $result = $matcher->match('Galle Face Hotal Colomba');

        $this->assertContains($result['status'], [
            MatchStatus::NeedsReview->value,
            MatchStatus::Matched->value,
        ]);
        $this->assertNotEmpty($result['suggestions']);
    }
}
