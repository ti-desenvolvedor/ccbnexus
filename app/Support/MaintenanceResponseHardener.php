<?php

namespace App\Support;

final class MaintenanceResponseHardener
{
    /**
     * Garante que a resposta prerenderizada de manutenção não fique em cache
     * (browser/CDN), senão a página 503 “prende” depois do artisan up.
     */
    public static function harden(?string $maintenancePhpPath = null): bool
    {
        $path = $maintenancePhpPath ?? storage_path('framework/maintenance.php');

        if (! is_file($path)) {
            return false;
        }

        $contents = file_get_contents($path);

        if ($contents === false || str_contains($contents, 'Cache-Control: no-store')) {
            return false;
        }

        $headers = <<<'PHP'
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

PHP;

        $updated = preg_replace(
            '/http_response_code\(\$data\[\'status\'\] \?\? 503\);/',
            "http_response_code(\$data['status'] ?? 503);\n\n".$headers,
            $contents,
            1,
            $count,
        );

        if ($count === 0 || ! is_string($updated)) {
            return false;
        }

        return file_put_contents($path, $updated) !== false;
    }
}
