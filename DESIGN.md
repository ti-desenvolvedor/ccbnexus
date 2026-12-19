---
name: CCB Nexus
description: Painel operacional multi-regional — shell Operate (sidebar + topbar)
colors:
  primary-600: "#2563eb"
  slate-50: "#f8fafc"
  slate-900: "#0f172a"
  slate-950: "#020617"
  topbar-bg-light: "rgb(255 255 255)"
  topbar-text-light: "rgb(15 23 42)"
  topbar-muted-light: "rgb(100 116 139)"
  amber-pin: "#f59e0b"
typography:
  body:
    fontFamily: "Figtree, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.5
  heading:
    fontFamily: "Figtree, ui-sans-serif, system-ui, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 700
    lineHeight: 1.25
rounded:
  lg: "0.75rem"
  xl: "0.75rem"
  2xl: "1rem"
spacing:
  touch: "2.75rem"
  topbar: "4rem"
components:
  button-primary:
    backgroundColor: "{colors.primary-600}"
    textColor: "#ffffff"
    rounded: "{rounded.xl}"
    height: "{spacing.touch}"
  topbar-icon:
    height: "{spacing.touch}"
    width: "{spacing.touch}"
    rounded: "{rounded.lg}"
---

## Overview

CCB Nexus is an **Operate** panel for facilitators: dense, scannable, Portuguese (pt-BR). Brand lives in precise chrome details (logo, primary palette tokens, 44px targets), not marketing heroics. Visual authority is the existing Livewire + Tailwind shell in `resources/views/layouts/app.blade.php` and `resources/css/app.css`.

## Colors

Primary is palette-driven via `data-palette` on `<html>` (blue default, navy, greens, reds, orange, brown). Surfaces use slate neutrals; dark mode toggles `.dark`. Topbar/sidebar use CSS variables (`--topbar-*`, `--sidebar-*`). Pins use amber. Status: amber pending, emerald published, slate draft.

## Typography

Figtree throughout. Body `text-sm` / `text-base` in forms. Section titles `text-lg`–`text-2xl font-semibold|bold`. Avoid decorative display faces in the authenticated shell.

## Layout

Fixed sidebar `w-72` on `lg+` (icon rail when minimized). Sticky topbar `h-16`. Main content padded `px-4 sm:px-6 lg:px-8`. Mobile: drawer sidebar ≤85vw; only the icon topbar stays sticky below `md`. Agenda quick editor: bottom sheet on small screens, right drawer from `sm`.

## Elevation & Depth

Soft shadows on dropdowns (`shadow-xl`) and dialogs. Borders from topbar/sidebar tokens. Prefer ring focus (`focus-visible:ring-2 ring-primary-500`) over glow.

## Shapes

Rounded-xl controls and cards; rounded-2xl for command palette / large dialogs. Touch targets `min-h-11` / `min-w-11`.

## Components

- Topbar: search → Ctrl+K, pin, Fixadas, Atalhos, Recentes, Aparência, account.
- Command palette and keyboard chords (`g` / `n`).
- `x-nexus.searchable-select`, empty states, dialogs — see `agents/usabilidade.md`.
- Agenda quick drawer for create/edit main fields; full form remains multi-tab.
- Alerts, three levels: `x-nexus.inline-message` (field/line), `x-nexus.alert` (simple box), `x-nexus.callout` (premium, for things that block the next step). Callout: 4px left stripe, tone gradient, solid icon tile, title + count badge, `chips` slot (`x-nexus.callout-chip label value`), `actions` slot (`x-nexus.callout-action`, `variant="ghost"` for secondary, `arrow` on the primary). Tones `danger | warning | success | info` (info follows the palette). Styles live in `.nexus-callout*` in `app.css`. Stack at most 2–3 per screen, or none of them stand out.

```blade
<x-nexus.callout tone="warning" icon="document" title="Análise de documentos" badge="1 pendência">
    Há itens aguardando conferência antes de liberar.
    <x-slot:chips><x-nexus.callout-chip label="Documentos" value="1 pendente" /></x-slot:chips>
    <x-slot:actions>
        <x-nexus.callout-action variant="ghost" :href="$docsUrl">Ver documentos</x-nexus.callout-action>
        <x-nexus.callout-action arrow wire:click="review">Analisar documentos (1)</x-nexus.callout-action>
    </x-slot:actions>
</x-nexus.callout>
```

## Do's and Don'ts

- Do keep Operate density, pt-BR copy, and 44px targets.
- Do scope every list to the active regional context.
- Don't invent a second visual world (cream/serif, purple gradients, broadsheet) for the panel.
- Don't use pins/recents to bypass authorization — links are navigational only.
