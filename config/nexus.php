<?php

return [
    /*
    | Senha inicial do admin (DevAdminUserSeeder).
    | Com config:cache, NÃO usar env() no seeder — só via config.
    | Defina RESET_ADMIN_PASSWORD=true no .env para reaplicar em re-seed.
    */
    'initial_admin_password' => env('INITIAL_ADMIN_PASSWORD'),
    'reset_admin_password' => (bool) env('RESET_ADMIN_PASSWORD', false),

    /*
    | Self-registration público. Em produção deve permanecer false —
    | contas entram via pedido de acesso + aprovação.
    */
    'allow_public_registration' => (bool) env('NEXUS_ALLOW_PUBLIC_REGISTRATION', false),

    /*
    | Senha nova: letra + número + símbolo, mínimo de caracteres.
    | Fraca não grava. O mínimo exige maiúscula e minúscula, número e símbolo. Forte tem 12 caracteres.
    | Senha encontrada em vazamento também não grava.
    | Login: a partir de captcha_after falhas pede o código da imagem;
    | ao chegar em max_attempts bloqueia por lock_seconds.
    */
    'auth' => [
        'password_min' => 8,
        'max_attempts' => 5,
        'captcha_after' => 2,
        'lock_seconds' => 900,
    ],

    'profile_photo' => [
        'max_kb' => 2048,
        'disk' => 'public',
    ],

    /*
    | Calendário da agenda. brasilapi busca os nacionais; se a API falhar, usa a lista local.
    | Nos testes o driver fica em catalog para não depender da rede.
    */
    'holiday_sync' => [
        'driver' => env('HOLIDAY_SYNC_DRIVER', 'brasilapi'),
    ],

    /*
    | PDF da Lista de Batismos convertido a partir do Word pelo LibreOffice (soffice headless).
    | Sem binário configurado, ou se a conversão falhar, o PDF sai pelo DomPDF.
    */
    'baptism_pdf' => [
        'soffice' => env('NEXUS_SOFFICE_BIN'),
        'timeout' => (int) env('NEXUS_SOFFICE_TIMEOUT', 90),
    ],

    'pagination' => [
        'default' => 20,
        'per_page_options' => [10, 15, 20, 25, 50, 100],
        'per_page_min' => 5,
        'per_page_max' => 200,
    ],

    'ui' => [
        'themes' => ['light', 'dark'],
        'palettes' => [
            'blue',
            'navy',
            'teal',
            'green',
            'green_dark',
            'pastel_mint',
            'purple',
            'pastel_lilac',
            'rose',
            'pastel_peach',
            'red',
            'red_dark',
            'orange',
            'brown',
            'gray',
        ],
        // Labels PT + swatch (cor do botão no menu). brown = marrom real; gray = o antigo “marrom” cinza.
        'palette_meta' => [
            'blue' => ['label' => 'Azul', 'swatch' => '#2563eb'],
            'navy' => ['label' => 'Azul marinho', 'swatch' => '#1a3070'],
            'teal' => ['label' => 'Teal', 'swatch' => '#0f766e'],
            'green' => ['label' => 'Verde', 'swatch' => '#15803d'],
            'green_dark' => ['label' => 'Verde escuro', 'swatch' => '#047857'],
            'pastel_mint' => ['label' => 'Menta pastel', 'swatch' => '#5eead4'],
            'purple' => ['label' => 'Roxo', 'swatch' => '#7c3aed'],
            'pastel_lilac' => ['label' => 'Lilás pastel', 'swatch' => '#c4b5fd'],
            'rose' => ['label' => 'Rosa', 'swatch' => '#e11d48'],
            'pastel_peach' => ['label' => 'Pêssego pastel', 'swatch' => '#fdba74'],
            'red' => ['label' => 'Vermelho', 'swatch' => '#dc2626'],
            'red_dark' => ['label' => 'Vermelho escuro', 'swatch' => '#721424'],
            'orange' => ['label' => 'Laranja', 'swatch' => '#c2410c'],
            'brown' => ['label' => 'Marrom', 'swatch' => '#794824'],
            'gray' => ['label' => 'Cinza', 'swatch' => '#475569'],
        ],
        'default_theme' => 'light',
        'default_palette' => 'blue',
        'sidebar_modes' => ['expanded', 'icons'],
        'default_sidebar' => 'expanded',
    ],
];
