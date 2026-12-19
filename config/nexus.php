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
    | Importação por planilha. Sem IMPORT_QUEUE_CONNECTION (hospedagem sem worker),
    | a própria tela avança o lote em blocos a cada consulta. Com worker (redis/database),
    | o job processa e a tela só assume se o worker parar por stale_seconds.
    */
    'imports' => [
        'queue_connection' => env('IMPORT_QUEUE_CONNECTION'),
        'queue' => env('IMPORT_QUEUE', 'imports'),
        'max_file_kb' => (int) env('IMPORT_MAX_FILE_KB', 5120),
        'max_rows' => (int) env('IMPORT_MAX_ROWS', 2000),
        'retention_days' => (int) env('IMPORT_RETENTION_DAYS', 30),
        'stale_seconds' => (int) env('IMPORT_STALE_SECONDS', 12),
        'evaluate_chunk' => 50,
        'apply_chunk' => 20,
    ],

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

    /*
    | Cabeçalhos HTTP de segurança (App\Http\Middleware\SecurityHeaders).
    | HSTS só sai em produção sob HTTPS. A CSP começa em Report-Only porque
    | Livewire/Alpine precisam de 'unsafe-eval' e scripts inline; passe
    | NEXUS_CSP_REPORT_ONLY=false só depois de validar no navegador.
    */
    'security' => [
        'trusted_proxies' => env('TRUSTED_PROXIES', '*'),
        /*
        | Alertas por e-mail (e log warning) em: login bloqueado, personificação,
        | super-admin concedido, papel alto atribuído, 2FA desativado/bloqueado.
        | Sem e-mails configurados, só fica o log.
        */
        'alerts' => [
            'emails' => env('NEXUS_SECURITY_ALERT_EMAILS', ''),
            'dedup_minutes' => 15,
            'high_roles' => ['Administrador'],
            'activity_events' => [
                'impersonation_started' => 'Personificação iniciada',
                'two_factor_disabled' => 'Verificação em duas etapas desativada',
                'two_factor_challenge_locked' => 'Login bloqueado por códigos 2FA errados',
            ],
        ],
        'headers' => [
            'hsts_max_age' => (int) env('NEXUS_HSTS_MAX_AGE', 31536000),
            'csp_report_only' => (bool) env('NEXUS_CSP_REPORT_ONLY', true),
            'csp' => implode('; ', [
                "default-src 'self'",
                "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
                "style-src 'self' 'unsafe-inline' https://fonts.bunny.net",
                "font-src 'self' https://fonts.bunny.net data:",
                "img-src 'self' data: blob:",
                "connect-src 'self'",
                "frame-ancestors 'self'",
                "base-uri 'self'",
                "form-action 'self'",
                "object-src 'none'",
            ]),
        ],
    ],

    /*
    | Backup diário (spatie/laravel-backup) via scheduler. Exige o cron
    | "* * * * * php artisan schedule:run" no servidor. Cópia fora do servidor:
    | BACKUP_DISKS=backups,s3 (disco S3 compatível) ou baixar storage/app/backups.
    */
    'backup' => [
        'enabled' => (bool) env('BACKUP_ENABLED', false),
    ],

    /*
    | Limpeza diária do storage (nexus:storage-prune). Hospedagem compartilhada
    | tem cota de disco: uploads temporários, cache vencido, sessões e logs
    | não podem acumular. O PDF da lista é refeito se for pedido de novo.
    */
    'storage_prune' => [
        'temp_hours' => (int) env('NEXUS_TEMP_RETENTION_HOURS', 24),
        'pdf_cache_days' => (int) env('NEXUS_PDF_CACHE_RETENTION_DAYS', 30),
        'log_days' => (int) env('LOG_DAILY_DAYS', 14),
    ],

    /*
    | Pedido de acesso público: por IP, a partir de captcha_after envios na
    | última hora pede o código da imagem; em max_per_hour recusa.
    */
    'access_request' => [
        'captcha_after' => 2,
        'max_per_hour' => 6,
    ],

    /*
    | Termo de acesso, responsabilidade e privacidade (LGPD).
    | Ao mudar o texto, troque a versão: o pedido de acesso grava qual versão foi aceita.
    | privacy_email recebe pedidos do titular (acesso, correção, eliminação).
    */
    'terms' => [
        'version' => '2026-12-09',
        'privacy_email' => env('NEXUS_PRIVACY_EMAIL', env('MAIL_FROM_ADDRESS')),
    ],

    /*
    | Verificação em duas etapas (TOTP). Super-admin e quem tem alguma das
    | permissões abaixo (global ou por papel escopado) é obrigado a ativar;
    | os demais podem ativar no perfil.
    */
    'two_factor' => [
        'enforce' => (bool) env('NEXUS_2FA_ENFORCE', true),
        'required_permissions' => ['personificar_usuario', 'aprovar_acesso', 'gerenciar_usuarios'],
        'issuer' => env('NEXUS_2FA_ISSUER', 'CCB Nexus'),
        'recovery_codes' => 8,
        'challenge_ttl_minutes' => 5,
        'max_challenge_attempts' => 5,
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
        // Arco-íris (vermelho→anil→violeta) + variantes (navy, pastéis, marrom, cinza).
        'palettes' => [
            'blue',
            'navy',
            'indigo',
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
            'yellow',
            'brown',
            'gray',
            'black',
        ],
        // Labels PT + swatch (cor do botão no menu). brown = marrom real; gray = o antigo “marrom” cinza.
        'palette_meta' => [
            'blue' => ['label' => 'Azul', 'swatch' => '#2563eb'],
            'navy' => ['label' => 'Azul marinho', 'swatch' => '#1a3070'],
            'indigo' => ['label' => 'Anil', 'swatch' => '#4f46e5'],
            'teal' => ['label' => 'Teal', 'swatch' => '#0f766e'],
            'green' => ['label' => 'Verde', 'swatch' => '#15803d'],
            'green_dark' => ['label' => 'Verde escuro', 'swatch' => '#047857'],
            // Pastéis = fills claros (swatch = cor do CTA); satélites saturados ficam em teal/purple/orange.
            'pastel_mint' => ['label' => 'Menta pastel', 'swatch' => '#5eead4'],
            'purple' => ['label' => 'Roxo', 'swatch' => '#7c3aed'],
            'pastel_lilac' => ['label' => 'Lilás pastel', 'swatch' => '#c084fc'],
            'rose' => ['label' => 'Rosa', 'swatch' => '#db2777'],
            'pastel_peach' => ['label' => 'Pêssego pastel', 'swatch' => '#fdba74'],
            'red' => ['label' => 'Vermelho', 'swatch' => '#dc2626'],
            'red_dark' => ['label' => 'Vermelho escuro', 'swatch' => '#721424'],
            'orange' => ['label' => 'Laranja', 'swatch' => '#c2410c'],
            // Amarelo vivo (#eab308); CTAs usam fill amarelo + texto escuro (não dourado/marrom).
            'yellow' => ['label' => 'Amarelo', 'swatch' => '#eab308'],
            'brown' => ['label' => 'Marrom', 'swatch' => '#794824'],
            'gray' => ['label' => 'Cinza', 'swatch' => '#475569'],
            'black' => ['label' => 'Preto', 'swatch' => '#0f172a'],
        ],
        'default_theme' => 'light',
        'default_palette' => 'blue',
        'sidebar_modes' => ['expanded', 'icons'],
        'default_sidebar' => 'expanded',
    ],
];
