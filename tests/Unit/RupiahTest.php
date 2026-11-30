<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class RupiahTest extends TestCase
{
    public function test_formats_like_prototype(): void
    {
        $this->assertSame('Rp 389.000', rupiah(389000));
        $this->assertSame('Rp 716.400', rupiah(776000 - 77600 + 18000));
        $this->assertSame('Rp 0', rupiah(0));
        $this->assertSame('Rp 1.234.568', rupiah(1234567.5));
    }
}
