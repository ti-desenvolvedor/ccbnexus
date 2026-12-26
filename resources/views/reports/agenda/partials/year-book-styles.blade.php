@page { size: A4 portrait; margin: 0; }
html, body { background: #ffffff; }
* { box-sizing: border-box; }
body { margin: 0; font-family: DejaVu Sans, sans-serif; color: #1c1917; font-size: 10pt; line-height: 1.2; }
.break { page-break-before: always; }
h1, h2, p { margin: 0; }

.sheet { width: 210mm; background: #ffffff; }
.sheet--cover { background: #1c3328; }
.sheet--inner { padding: 13mm 16mm 11mm; }

table.page { width: 100%; height: 268mm; border-collapse: collapse; }
table.page td.page-body { height: 254mm; vertical-align: top; padding: 0; }
table.page td.page-foot { height: 14mm; vertical-align: bottom; padding: 0; }

.cover { width: 210mm; height: 296mm; border-collapse: collapse; background: #1c3328; }
.cover-shell { padding: 9mm; vertical-align: top; background: #1c3328; }
table.cover-frame { width: 192mm; height: 278mm; border-collapse: collapse; border: 0.7pt solid #d6c7a1; }
table.cover-frame td { background: #1c3328; color: #f4f1ea; }
.cover-corners { width: 100%; border-collapse: collapse; }
.cover-corners td { width: 12mm; height: 12mm; padding: 2.5mm; vertical-align: top; }
.cover-corners td.tr, .cover-corners td.br { text-align: right; }
.cover-corners td.bl, .cover-corners td.br { vertical-align: bottom; }
.cover-corners img { width: 9mm; height: 9mm; }
.cover-brand { height: 78mm; vertical-align: middle; text-align: center; padding: 4mm 12mm 0; }
.cover-logo { width: 78mm; height: auto; }
.cover-hero { height: 118mm; vertical-align: middle; text-align: center; padding: 0 14mm; }
.cover-hero h1 { font-family: DejaVu Serif, serif; font-size: 28pt; font-weight: normal; line-height: 1; color: #f4f1ea; }
.cover-hero h1 span { display: block; margin-top: 5mm; font-size: 58pt; letter-spacing: -0.03em; }
.cover-rule { width: 92mm; height: auto; margin: 8mm auto 0; }
.cover-meta { height: 59mm; vertical-align: bottom; text-align: center; padding: 0 14mm 12mm; }
.cover .regional { font-family: DejaVu Serif, serif; font-size: 16pt; line-height: 1.25; color: #f4f1ea; }
.cover .span { margin-top: 3mm; font-size: 11pt; color: #e7e1d4; }
.cover .note { margin-top: 3mm; font-size: 9pt; color: #e7e1d4; }
.cover-close { margin-top: 6mm; font-size: 8.5pt; letter-spacing: 0.08em; text-transform: uppercase; color: #d6c7a1; }

.section-kicker { font-family: DejaVu Serif, serif; font-size: 22pt; font-weight: normal; color: #1c3328; }
.section-meta { margin-top: 1.5mm; font-size: 9pt; color: #44403c; }
.head { width: 100%; border-collapse: collapse; margin: 0 0 7mm; }
.head td { vertical-align: bottom; padding-bottom: 2.5mm; border-bottom: 0.8pt solid #1c3328; }
.head .year { text-align: right; font-family: DejaVu Serif, serif; font-size: 14pt; color: #1c3328; }

table.index { width: 100%; border-collapse: collapse; margin-top: 4mm; }
table.index td { padding: 2.5mm 0; vertical-align: baseline; }
table.index .name { border-bottom: 0.4pt dotted #a8a29e; font-size: 12pt; }
table.index .detail { width: 42mm; padding-left: 4mm; text-align: right; font-size: 9pt; color: #44403c; }
table.index .page { width: 14mm; padding-left: 4mm; text-align: right; font-family: DejaVu Serif, serif; font-size: 12pt; color: #1c3328; }
table.index tr.lead td { padding-top: 0; }
table.index tr.lead .name { font-family: DejaVu Serif, serif; font-size: 13pt; }

table.listing { width: 100%; border-collapse: collapse; }
table.listing th { text-align: left; font-size: 8pt; font-weight: bold; color: #1c3328; letter-spacing: 0; padding: 0 2mm 1.5mm; border-bottom: 0.8pt solid #1c3328; }
table.listing td { padding: 1.8mm 2mm; vertical-align: top; border-bottom: 0.3pt solid #e7e5e4; }
table.listing .title { font-weight: bold; }
table.listing .meta { margin-top: 0.4mm; font-size: 8pt; color: #44403c; }
table.listing .months { width: 62mm; color: #1c3328; }
table.listing .band td { background: #1c3328; color: #f4f1ea; font-family: DejaVu Serif, serif; font-size: 11pt; border-bottom: 0; padding: 2mm 2mm; }
.listing-lead { margin: -3mm 0 5mm; font-size: 9pt; color: #44403c; }

table.notes { width: 100%; border-collapse: collapse; }
table.notes td { height: 8mm; border-bottom: 0.4pt solid #d6d3d1; font-size: 1pt; line-height: 1; }

table.cal { width: 100%; border-collapse: collapse; margin: 0 0 2.5mm; }
table.cal th { font-size: 8pt; font-weight: bold; color: #1c3328; text-align: center; padding: 0 0 1.5mm; border-bottom: 0.6pt solid #1c3328; }
table.cal td { width: 14.28%; height: 8.5mm; text-align: center; vertical-align: middle; font-size: 9pt; color: #78716c; border-bottom: 0.3pt solid #e7e5e4; }
.mark { box-sizing: content-box; display: block; width: 6.8mm; height: 4.6mm; padding-top: 2.2mm; margin: 0 auto; border: 0.8pt solid transparent; border-radius: 3.7mm; line-height: 1; text-align: center; }
.mark.busy { background: #1c3328; border-color: #1c3328; color: #ffffff; font-weight: bold; }
.mark.holiday { border-color: #b45309; color: #92400e; font-weight: bold; }
.mark.busy.holiday { background: #1c3328; border-color: #f59e0b; color: #fcd34d; }
@foreach (\App\Services\Agenda\AgendaReportColors::COLORS as $key => $color)
.mark.busy.c-{{ $key }} { background: {{ $color['fill'] }}; border-color: {{ $color['fill'] }}; }
.mark.busy.holiday.c-{{ $key }} { border-color: #f59e0b; }
table.entry.c-{{ $key }} .when, table.entry.c-{{ $key }} .what, table.listing tr.c-{{ $key }} .title { color: {{ $color['fill'] }}; }
@endforeach

table.legend { border-collapse: collapse; margin: 0 0 6mm; }
table.legend td { padding: 0 5mm 1.2mm 0; vertical-align: middle; font-size: 8pt; color: #44403c; white-space: nowrap; }
table.legend td.swatch { padding-right: 1.5mm; }
table.legend .mark { width: 3.6mm; height: 3.6mm; padding-top: 0; border-radius: 2.1mm; font-size: 1pt; }

.day { margin: 0 0 3.5mm; }
.day-name { font-family: DejaVu Serif, serif; font-size: 12pt; color: #1c3328; border-bottom: 0.4pt solid #d6d3d1; padding-bottom: 1mm; margin-bottom: 1.5mm; }
table.entry { width: 100%; border-collapse: collapse; margin: 0 0 1.5mm; }
table.entry td { vertical-align: top; }
table.entry .when { width: 32mm; color: #44403c; }
table.entry .what { font-weight: bold; }
table.entry .where { margin-top: 0.3mm; font-size: 8.5pt; color: #44403c; }
.tag { margin-left: 1mm; padding: 0 0.8mm; border: 0.5pt solid #1c3328; border-radius: 0.8mm; font-size: 6.5pt; font-weight: bold; letter-spacing: 0.04em; text-transform: uppercase; color: #1c3328; white-space: nowrap; }
.empty { margin-top: 4mm; font-size: 11pt; color: #44403c; }

table.foot { width: 100%; border-collapse: collapse; }
table.foot td { border-top: 0.6pt solid #1c3328; padding-top: 2.2mm; font-size: 8pt; color: #44403c; }
table.foot .num { text-align: right; font-family: DejaVu Serif, serif; font-size: 10pt; color: #1c3328; }
