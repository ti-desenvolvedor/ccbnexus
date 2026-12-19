<?php

namespace Tests\Unit;

use App\Support\FtpCurlUploader;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class FtpCurlUploaderUrlTest extends TestCase
{
    public function test_file_names_with_spaces_parentheses_and_accents_become_a_valid_url(): void
    {
        $uploader = new FtpCurlUploader(['host' => 'ftp.example.test', 'username' => 'u', 'password' => 'p']);
        $buildUrl = new ReflectionMethod($uploader, 'buildUrl');

        $this->assertSame(
            'ftp://ftp.example.test:21/Lista%20Regional-Mar%20%281%29.pdf',
            $buildUrl->invoke($uploader, 'Lista Regional-Mar (1).pdf')
        );
        $this->assertSame(
            'ftp://ftp.example.test:21/1.%20Agenda%202026%20Vers%C3%A3o%2003.%2028-04-26.xlsx',
            $buildUrl->invoke($uploader, '1. Agenda 2026 Versão 03. 28-04-26.xlsx')
        );
        $this->assertSame('ftp://ftp.example.test:21/app-Bx9_z.js', $buildUrl->invoke($uploader, '/app-Bx9_z.js'));
        $this->assertSame('ftp://ftp.example.test:21/', $buildUrl->invoke($uploader, ''));

        foreach (['Lista Regional-Mar (1).pdf', '1. Agenda 2026 Versão 03. 28-04-26.xlsx'] as $name) {
            $this->assertNotFalse(filter_var($buildUrl->invoke($uploader, $name), FILTER_VALIDATE_URL), $name);
        }
    }
}
