<?php

namespace Tests\Unit;

use App\Support\IsoDate;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IsoDateTest extends TestCase
{
    public function test_a_real_date_is_read_as_the_start_of_that_day(): void
    {
        $date = IsoDate::parse('2024-02-29');

        $this->assertSame('2024-02-29 00:00:00', $date?->toDateTimeString());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidDates(): array
    {
        return [
            'a day that does not exist'   => ['2024-02-31'],
            'a leap day in a normal year' => ['2023-02-29'],
            'a month out of range'        => ['2024-13-01'],
            'a day out of range'          => ['2024-01-00'],
            'the wrong order'             => ['02-05-2024'],
            'no zero padding'             => ['2024-2-9'],
            'trailing text'               => ['2024-02-09 10:00'],
            'not a date'                  => ['yesterday'],
            'empty'                       => [''],
        ];
    }

    #[DataProvider('invalidDates')]
    public function test_anything_that_is_not_a_real_yyyy_mm_dd_date_is_rejected(string $value): void
    {
        $this->assertNull(IsoDate::parse($value));
    }
}
