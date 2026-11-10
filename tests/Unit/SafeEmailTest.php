<?php

namespace Tests\Unit;

use App\Rules\SafeEmail;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class SafeEmailTest extends TestCase
{
    public function test_accepts_plain_address(): void
    {
        $this->assertTrue($this->passes('maria@example.com'));
    }

    public function test_rejects_crlf_and_control_characters(): void
    {
        $this->assertFalse($this->passes("maria@example.com\r\nBcc: x@evil.com"));
        $this->assertFalse($this->passes("maria@exa\nmple.com"));
        $this->assertFalse($this->passes("maria@example.com\x00"));
        $this->assertFalse($this->passes(['maria@example.com']));
    }

    private function passes(mixed $value): bool
    {
        return Validator::make(['email' => $value], ['email' => [new SafeEmail]])->passes();
    }
}
