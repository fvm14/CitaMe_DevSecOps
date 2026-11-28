<?php

namespace Tests\Unit;

use App\Support\PasswordGenerator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Tests\TestCase;

class PasswordGeneratorTest extends TestCase
{
    public function test_las_contrasenas_generadas_cumplen_la_politica(): void
    {
        for ($i = 0; $i < 200; $i++) {
            $password = PasswordGenerator::make();
            $this->assertSame(16, strlen($password));
            $this->assertTrue(
                Validator::make(['p' => $password], ['p' => Password::defaults()])->passes(),
                "No cumple la politica: {$password}"
            );
        }
    }
}
