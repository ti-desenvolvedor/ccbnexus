<?php

ini_set('display_errors', '1');
error_reporting(E_ALL);

echo "start\n";

try {
    require __DIR__.'/vendor/autoload.php';
    echo "autoload_ok\n";
    echo 'g2fa='.(class_exists(\PragmaRX\Google2FA\Google2FA::class) ? 'yes' : 'no')."\n";
    echo 'bacon='.(class_exists(\BaconQrCode\Writer::class) ? 'yes' : 'no')."\n";

    $app = require __DIR__.'/bootstrap/app.php';
    echo "app_ok\n";
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    echo "boot_ok\n";
    echo 'routes_profile_two_factor_begin='.(app('router')->has('profile.two-factor.begin') ? 'yes' : 'no')."\n";
} catch (Throwable $e) {
    echo 'ERR='.$e::class.' '.$e->getMessage()."\n";
    echo $e->getFile().':'.$e->getLine()."\n";
    echo $e->getTraceAsString()."\n";
}
