<?php

namespace Tests\Feature;

use App\Models\Plot;
use Tests\TestCase;

class PlotBoundaryTest extends TestCase
{
    public function test_mapped_area_of_a_100_metre_square_is_about_one_hectare(): void
    {
        $side = rad2deg(100 / 6378137);
        $plot = new Plot(['boundary' => [[0, 0], [0, $side], [$side, $side], [$side, 0]]]);

        $this->assertEqualsWithDelta(1.0, $plot->mappedArea(), 0.001);
    }

    public function test_plot_without_an_outline_has_no_mapped_area(): void
    {
        $this->assertNull((new Plot)->mappedArea());
    }
}
