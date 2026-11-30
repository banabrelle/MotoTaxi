<?php

namespace Tests\Unit;

use App\Services\PriceCalculator;
use App\Support\Geo;
use App\Support\Phone;
use PHPUnit\Framework\TestCase;

/** Tests sans base de données : formules et normalisation. */
class CoreLogicTest extends TestCase
{
    private array $pricing = ['per_km' => 150, 'min_fare' => 300, 'round_to' => 50, 'road_factor' => 1.3];

    public function test_phone_is_normalized(): void
    {
        $this->assertSame('+237670000001', Phone::normalize('6 70 00 00 01'));
        $this->assertSame('+237670000001', Phone::normalize('237670000001'));
        $this->assertSame('+237670000001', Phone::normalize('+237 670-000-001'));
        $this->assertNull(Phone::normalize('12345'));
        $this->assertNull(Phone::normalize(null));
    }

    public function test_distance_is_zero_for_same_point_and_about_1km_for_0_009_degrees(): void
    {
        $this->assertEqualsWithDelta(0.0, Geo::distanceKm(7.3167, 13.5833, 7.3167, 13.5833), 0.0001);
        $this->assertEqualsWithDelta(1.0, Geo::distanceKm(7.3167, 13.5833, 7.3167 + 0.009, 13.5833), 0.02);
    }

    public function test_geojson_point_is_longitude_first(): void
    {
        $this->assertSame(['type' => 'Point', 'coordinates' => [13.58, 7.31]], Geo::point(13.58, 7.31));
    }

    public function test_price_has_a_minimum_fare(): void
    {
        $price = (new PriceCalculator($this->pricing))->estimate(7.3167, 13.5833, 7.3168, 13.5834);
        $this->assertSame(300, $price);
    }

    public function test_price_grows_with_distance_and_is_rounded_to_50(): void
    {
        $calc = new PriceCalculator($this->pricing);
        $short = $calc->estimate(7.3167, 13.5833, 7.3267, 13.5833);   // ~1,1 km
        $long = $calc->estimate(7.3167, 13.5833, 7.3567, 13.5833);    // ~4,4 km

        $this->assertGreaterThan($short, $long);
        $this->assertSame(0, $short % 50);
        $this->assertSame(0, $long % 50);
    }
}
