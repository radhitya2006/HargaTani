<?php

namespace Tests\Unit;

use App\Support\NdviCalculator;
use App\Support\PolygonGeometry;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class NdviAndPolygonTest extends TestCase
{
    public function test_ndvi_formula_and_normalization(): void
    {
        // (0.42 - 0.11) / (0.42 + 0.11) = 0.31 / 0.53 = 0.5849
        $this->assertSame(0.5849, NdviCalculator::calculate(0.42, 0.11));

        // Scaled digital numbers (0..10000) normalize identically
        $b08 = NdviCalculator::normalizeBandValue(4200);
        $b04 = NdviCalculator::normalizeBandValue(1100);
        $this->assertSame(0.5849, NdviCalculator::calculate($b08, $b04));

        $this->assertSame('baik', NdviCalculator::classify(0.5849)['code']);
        $this->assertSame('rendah', NdviCalculator::classify(0.22)['code']);
        $this->assertTrue(NdviCalculator::isSignificantChange(0.60, 0.48));
        $this->assertFalse(NdviCalculator::isSignificantChange(0.58, 0.56));
    }

    public function test_ndvi_rejects_zero_sum_or_negative_bands(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NdviCalculator::calculate(0.0, 0.0);
    }

    public function test_freshness_reports_non_realtime_age(): void
    {
        $today = CarbonImmutable::parse('2026-12-03', 'Asia/Makassar');
        $this->assertSame('empty', NdviCalculator::freshness(null, $today)['status']);
        $this->assertSame('fresh', NdviCalculator::freshness($today->subDays(3), $today)['status']);
        $this->assertSame('moderate', NdviCalculator::freshness($today->subDays(10), $today)['status']);
        $this->assertSame('stale', NdviCalculator::freshness($today->subDays(20), $today)['status']);
    }

    public function test_polygon_geometry_measures_bali_field_and_rejects_invalid_rings(): void
    {
        $measured = PolygonGeometry::parseAndMeasure([
            'type' => 'Polygon',
            'coordinates' => [[
                [115.1200, -8.5400],
                [115.1220, -8.5400],
                [115.1220, -8.5380],
                [115.1200, -8.5380],
            ]],
        ]);

        $this->assertCount(5, $measured['geojson']['coordinates'][0]);
        $this->assertEqualsWithDelta(-8.5390, $measured['centroid_lat'], 0.0005);
        $this->assertEqualsWithDelta(115.1210, $measured['centroid_lng'], 0.0005);
        $this->assertGreaterThan(4.0, $measured['area_hectares']);
        $this->assertLessThan(6.0, $measured['area_hectares']);

        $this->expectException(InvalidArgumentException::class);
        PolygonGeometry::parseAndMeasure([
            'type' => 'Polygon',
            'coordinates' => [[[115.12, -8.54], [115.13, -8.54]]],
        ]);
    }
}
