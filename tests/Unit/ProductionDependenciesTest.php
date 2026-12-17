<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Produção instala com `composer install --no-dev`: código em app/, routes/ e config/
 * não pode depender de pacotes que só existem em require-dev.
 */
class ProductionDependenciesTest extends TestCase
{
    /** Pacotes dev usados só por comandos de deploy executados no PC do desenvolvedor. */
    private const LOCAL_ONLY = [
        'phpseclib/phpseclib',
    ];

    public function test_runtime_code_does_not_use_dev_only_packages(): void
    {
        $root = dirname(__DIR__, 2);
        $lock = json_decode((string) file_get_contents($root.'/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
        $composer = json_decode((string) file_get_contents($root.'/composer.json'), true, flags: JSON_THROW_ON_ERROR);
        $ownNamespaces = array_map(fn ($ns) => rtrim($ns, '\\'), array_keys($composer['autoload']['psr-4'] ?? []));

        $devNamespaces = [];
        foreach ($lock['packages-dev'] ?? [] as $package) {
            if (in_array($package['name'], self::LOCAL_ONLY, true)) {
                continue;
            }
            foreach (array_keys($package['autoload']['psr-4'] ?? []) as $namespace) {
                $namespace = rtrim($namespace, '\\');
                if ($namespace !== '' && ! in_array($namespace, $ownNamespaces, true)) {
                    $devNamespaces[$namespace] = $package['name'];
                }
            }
        }

        $violations = [];
        foreach (['app', 'routes', 'config'] as $dir) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir));
            foreach ($files as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }
                $source = (string) file_get_contents($file->getPathname());
                foreach ($devNamespaces as $namespace => $package) {
                    if (preg_match('/(?<![\w\\\\])\\\\?'.preg_quote($namespace, '/').'\\\\/', $source) === 1) {
                        $violations[] = $dir.'/'.$files->getSubPathname().' usa '.$namespace.' ('.$package.')';
                    }
                }
            }
        }

        $this->assertSame([], $violations, "Mova estes pacotes para \"require\" no composer.json:\n".implode("\n", $violations));
    }

    public function test_phpspreadsheet_is_a_production_dependency(): void
    {
        $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true, flags: JSON_THROW_ON_ERROR);

        $this->assertArrayHasKey('phpoffice/phpspreadsheet', $composer['require']);
        $this->assertArrayNotHasKey('phpoffice/phpspreadsheet', $composer['require-dev']);
    }
}
