# Decisão: deprecar `audiences` em favor de `public_*`

**Data:** 2026-10-15  
**Estado:** aceite — migração gradual

## Decisão

O catálogo plano `audiences` / pivot `audience_event` fica **legado**. O caminho canónico é a taxonomia:

`public_groups` → `public_subgroups` → `public_departments` → `public_positions`  
com pivot `event_public_position`.

## Compatibilidade

1. UI de eventos já preferem `public_position_ids`.
2. Menu marca “Audiências (legado)”.
3. Seeds de `audiences` podem permanecer até remoção; novos eventos não devem depender delas.
4. Relatórios futuros filtram por cargos/`public_*` apenas.

## Próximos passos

- [ ] Parar de seedar novos audiences planos
- [ ] Script opcional: mapear audience legado → public_group/position 1:1
- [ ] Remover rotas/CRUD legado após um ciclo de release

## Estado em 2026-11-12

- Prod: linhas de `audiences` apagadas (backup em `audiences_bak_20261112`); pivots vazios.
- Código: removidos menu, rotas `agenda.audiences.*`, CRUD Livewire (`AudienceList`/`AudienceForm`), `AudiencePolicy`, model `Audience`, `Event::audiences()`, sync em `EventService` e seed de audiências.
- Mantidas (sem uso no código): tabelas `audiences` e `audience_event`. Remover numa migração própria, só depois de validar prod e de apagar `audiences_bak_20261112`.
- Regressão: `SidebarNavigationTest` garante menu e rota ausentes.

