<?php

namespace Tests\Unit;

use App\Support\Phoniness;
use PHPUnit\Framework\TestCase;

class PhoninessTest extends TestCase
{
    public function test_it_is_the_percentage_of_bingos_that_were_phoney(): void
    {
        $this->assertSame(25.0, Phoniness::percentage(1, 4));
        $this->assertSame(0.0, Phoniness::percentage(0, 4));
    }

    public function test_it_is_unknown_when_no_bingos_were_played(): void
    {
        $this->assertNull(Phoniness::percentage(0, 0));
    }
}
