<?php

namespace Tests\Unit;

use App\Hr\Validari;
use PHPUnit\Framework\TestCase;

class ValidariTest extends TestCase
{
    public function test_idnp(): void
    {
        $this->assertNull(Validari::idnp('1008600038413')); // опубликованный пример IDNO, та же формула
        $this->assertNull(Validari::idnp('2000000000015'));
        $this->assertNull(Validari::idnp(' 2000 0000 00015 '));
        $this->assertStringContainsString('cifra de control', Validari::idnp('2000000000016'));
        $this->assertStringContainsString('13 cifre', Validari::idnp('200000000001'));
        $this->assertStringContainsString('13 cifre', Validari::idnp('20000000000AB'));
        $this->assertNotNull(Validari::idnp(''));
    }

    public function test_iban(): void
    {
        $this->assertNull(Validari::iban('MD24AG000225100013104168')); // пример из реестра IBAN
        $this->assertNull(Validari::iban('md24 ag00 0225 1000 1310 4168'));
        $this->assertStringContainsString('cifrele de control', Validari::iban('MD24AG000225100013104169'));
        $this->assertStringContainsString('24 de caractere', Validari::iban('RO49AAAA1B31007593840000'));
        $this->assertStringContainsString('24 de caractere', Validari::iban('MD24AG00022510001310416'));
    }
}
