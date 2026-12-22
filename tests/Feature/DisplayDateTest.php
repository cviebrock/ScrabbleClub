<?php

namespace Tests\Feature;

use App\Support\DisplayDate;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class DisplayDateTest extends TestCase
{
    public function test_dates_are_shown_as_day_month_year(): void
    {
        $this->assertSame('02-May-2024', DisplayDate::format(Carbon::parse('2024-05-02')));
        $this->assertSame('02-May-2024', DisplayDate::format('2024-05-02'));
    }

    public function test_no_date_stays_null_so_callers_can_supply_a_fallback(): void
    {
        $this->assertNull(DisplayDate::format(null));
    }
}
