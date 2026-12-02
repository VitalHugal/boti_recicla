<?php

namespace Tests\Unit;

use App\Rules\Cpf;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CpfRuleTest extends TestCase
{
    public static function cpfs(): array
    {
        return [
            'valid' => ['52998224725', true],
            'valid 2' => ['11144477735', true],
            'wrong check digit' => ['52998224724', false],
            'repeated digits' => ['11111111111', false],
            'too short' => ['5299822472', false],
            'with letters' => ['5299822472a', false],
        ];
    }

    #[DataProvider('cpfs')]
    public function test_validates_check_digits(string $cpf, bool $expected): void
    {
        $this->assertSame($expected, Cpf::isValid($cpf));
    }
}
