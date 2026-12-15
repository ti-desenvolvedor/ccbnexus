<?php

namespace Database\Seeders;

use App\Models\EventRoleTemplate;
use App\Models\EventType;
use App\Models\NotificationRuleTemplate;
use App\Models\WhatsAppNoticeTemplate;
use Illuminate\Database\Seeder;

class CcbReferenceDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $eventTypes = [
            ['name' => 'Batismo', 'slug' => 'batismo', 'sort_order' => 10, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Santa Ceia', 'slug' => 'santa-ceia', 'sort_order' => 20, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Reunião', 'slug' => 'reuniao', 'sort_order' => 30, 'bulletin' => false, 'scopes' => ['regional', 'administration']],
            ['name' => 'Treinamento', 'slug' => 'treinamento', 'sort_order' => 35, 'bulletin' => false, 'scopes' => ['regional', 'administration']],
            ['name' => 'Ensaio Regional', 'slug' => 'ensaio-regional', 'sort_order' => 40, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Reunião da Mocidade', 'slug' => 'reuniao-mocidade', 'sort_order' => 50, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Culto para Jovens (12+)', 'slug' => 'culto-jovens-12', 'sort_order' => 60, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RCO', 'slug' => 'rco', 'sort_order' => 70, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RMA', 'slug' => 'rma', 'sort_order' => 80, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RA', 'slug' => 'ra', 'sort_order' => 90, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RRM', 'slug' => 'rrm', 'sort_order' => 100, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RGA', 'slug' => 'rga', 'sort_order' => 110, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RRA', 'slug' => 'rra', 'sort_order' => 91, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RRP', 'slug' => 'rrp', 'sort_order' => 92, 'bulletin' => false, 'scopes' => ['regional']],
            ['name' => 'RLA', 'slug' => 'rla', 'sort_order' => 81, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'RLM', 'slug' => 'rlm', 'sort_order' => 82, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'AGO', 'slug' => 'ago', 'sort_order' => 120, 'bulletin' => false, 'scopes' => ['regional']],
            ['name' => 'RGE', 'slug' => 'rge', 'sort_order' => 130, 'bulletin' => false, 'scopes' => ['regional']],
            ['name' => 'Reunião Organistas', 'slug' => 'reuniao-organistas', 'sort_order' => 140, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Obra da Piedade', 'slug' => 'reuniao-obra-piedade', 'sort_order' => 150, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Comunicado', 'slug' => 'comunicado', 'sort_order' => 160, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Mocidade Online (RMO)', 'slug' => 'mocidade-online', 'sort_order' => 55, 'bulletin' => true, 'scopes' => ['regional']],
            ['name' => 'Exame Musical', 'slug' => 'exame-musical', 'sort_order' => 170, 'bulletin' => false, 'scopes' => ['regional']],
        ];

        foreach ($eventTypes as $row) {
            EventType::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                    'meta' => [
                        'default_include_on_baptism_list' => (bool) $row['bulletin'],
                        'default_whatsapp_enabled' => ! $row['bulletin'] || in_array($row['slug'], ['batismo', 'reuniao-mocidade', 'ensaio-regional'], true),
                        'allowed_scopes' => $row['scopes'],
                        'report_section' => match ($row['slug']) {
                            'batismo' => 'batismos',
                            'reuniao-mocidade', 'mocidade-online' => 'mocidade',
                            'culto-jovens-12' => 'jovens12',
                            'ensaio-regional' => 'ensaios',
                            'reuniao' => 'reunioes',
                            'treinamento' => 'treinamentos',
                            'reuniao-organistas' => 'organistas',
                            'reuniao-obra-piedade' => 'obra-piedade',
                            'ra' => 'ra',
                            'rrm' => 'rrm',
                            'rga' => 'rga',
                            'rco' => 'rco',
                            'rma' => 'rma',
                            'rra' => 'rra',
                            'rrp' => 'rrp',
                            'rla' => 'rla',
                            'rlm' => 'rlm',
                            'santa-ceia' => 'santa-ceia',
                            'comunicado' => 'avisos',
                            default => null,
                        },
                    ],
                ],
            );
        }

        $eventRoles = [
            ['name' => 'Preside', 'slug' => 'preside', 'sort_order' => 10],
            ['name' => 'Atende', 'slug' => 'atende', 'sort_order' => 20],
            ['name' => 'Encarregado', 'slug' => 'encarregado', 'sort_order' => 30],
        ];

        foreach ($eventRoles as $row) {
            EventRoleTemplate::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                ],
            );
        }

        $notificationRules = [
            ['name' => 'Aviso: 30 dias antes', 'days_before' => 30, 'sort_order' => 10],
            ['name' => 'Aviso: 15 dias antes', 'days_before' => 15, 'sort_order' => 20],
            ['name' => 'Aviso: 7 dias antes', 'days_before' => 7, 'sort_order' => 30],
            ['name' => 'Aviso: 1 dia antes', 'days_before' => 1, 'sort_order' => 40],
        ];

        foreach ($notificationRules as $row) {
            NotificationRuleTemplate::query()->updateOrCreate(
                ['days_before' => $row['days_before']],
                [
                    'name' => $row['name'],
                    'is_active' => true,
                    'sort_order' => $row['sort_order'],
                ],
            );
        }

        // Formatação WhatsApp: *negrito* + emoji via \u{...} (UTF-8 estável no Windows).
        // Sem letras fraktur/matemáticas. Destino dos grupos fica só na UI.
        $memo = "\u{1F4DD}";   // 📝
        $pin = "\u{1F4CD}";    // 📍
        $tie = "\u{1F454}";    // 👔
        $cal = "\u{1F4C5}";    // 📅
        $clock = "\u{23F0}";   // ⏰
        $push = "\u{1F4CC}";   // 📌
        $shirt = "\u{1F455}";  // 👕
        $link = "\u{1F517}";   // 🔗
        $stop = "\u{26D4}";    // ⛔
        $date = "\u{1F4C6}";   // 📆
        $nine = "\u{1F558}";   // 🕘

        $waTemplates = [
            [
                'name' => 'WhatsApp: Reunião local (padrão)',
                'slug' => 'wa-reuniao-local-padrao',
                'is_default' => true,
                'body' => implode("\n", [
                    '*Congregação Cristã no Brasil*',
                    '-------------------------------------',
                    'A Paz de Deus! Amém!',
                    '',
                    $memo.' *COMUNICADO!*',
                    '',
                    '*{event_title}*',
                    '',
                    'Próxima *{weekday}*, dia *{date}*, às *{time}*',
                    $pin.' Local: *{location}*',
                    '',
                    '{audience_text}',
                    '',
                    $tie.' Traje: *{dress_code}*',
                    '',
                    '{notes}',
                    '',
                    '{signature}',
                ]),
            ],
            [
                'name' => 'WhatsApp: Híbrido (presencial + online)',
                'slug' => 'wa-hibrido',
                'is_default' => false,
                'body' => implode("\n", [
                    $stop.' *A Paz de Deus.*',
                    '',
                    'Segue informe de *{event_title}*.',
                    '',
                    $cal.' *Data:* {date}',
                    $clock.' *Hora:* {time}',
                    '',
                    $push.' *Atentar para o local de realização:*',
                    '{location_hybrid}',
                    '',
                    $tie.' Traje: *{dress_code}*',
                    '',
                    '{notes}',
                    '',
                    '{signature}',
                ]),
            ],
            [
                'name' => 'WhatsApp: Lembrete com link',
                'slug' => 'wa-lembrete-link',
                'is_default' => false,
                'body' => implode("\n", [
                    $stop.' *{event_title}*',
                    '',
                    'Prezados irmãos(ãs), A Paz de Deus!',
                    '',
                    '*LEMBRETE*',
                    '{notes}',
                    '',
                    $link.' *Link:* {link}',
                    '',
                    '{signature}',
                ]),
            ],
            [
                'name' => 'WhatsApp: Treinamento / Convite (link confirmação)',
                'slug' => 'wa-treinamento-convite',
                'is_default' => false,
                'body' => implode("\n", [
                    '*{event_title}*',
                    '',
                    '{notes}',
                    '',
                    $date.' *Data:* {date}',
                    $nine.' *Horário:* {time}',
                    $pin.' Local: *{location}*',
                    $shirt.' Traje: *{dress_code}*',
                    '',
                    $link.' *Confirme sua participação pelo link:*',
                    '{link}',
                    '',
                    '{signature}',
                ]),
            ],
        ];

        foreach ($waTemplates as $row) {
            WhatsAppNoticeTemplate::query()->updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'body' => $row['body'],
                    'is_active' => true,
                    'is_default' => (bool) ($row['is_default'] ?? false),
                ],
            );
        }
    }
}
