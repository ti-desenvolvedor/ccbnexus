# Desenho: RBAC escopado (D4 — decisão PO)

## Problema

Spatie `teams=false`: roles/permissions são globais. Facilitador/Moderador numa regional podem ter o mesmo papel em outra sem intenção. Eventos e avisos precisam de âmbito regional vs administração e restrição por tipo.

## Decisão

**Opção B — `scoped_role_assignments`** (implementada).

- Spatie continua a listar capabilities (`criar_evento`, `aprovar_evento`, …).
- Escopo fica em `scoped_role_assignments` (`user_id`, `role_id`, `regional_id`, `administration_id` nullable).
- Tipos de evento opcionais: pivot `scoped_role_assignment_event_type` (vazio = todos no âmbito).
- `ScopedAccessService` é consultado por Policies e `AgendaReadQuery`.
- `events.administration_id` e avisos/alterações/coletas com `administration_id` opcional.

**Não** usar Spatie `teams=true` nesta onda.

## Matriz `event_types.meta.allowed_scopes`

| Tipo (slug) | Âmbitos |
|---|---|
| `batismo`, `santa-ceia`, `ensaio-regional` | `regional` |
| `reuniao`, `treinamento` | `regional`, `administration` |
| Restantes do seed | `regional` até nova decisão PO |

Invariante no `EventService`: tipo só-regional rejeita `administration_id`.

## Regras de atribuição

- Assignment com `administration_id` null = **nível regional** (só recursos com adm null).
- Assignment com adm = só essa administração.
- Multi-assignment no mesmo user = união dos âmbitos.
- `canAccessAdministration`: com assignments, só adms geríveis (não todas da regional).

## Backfill

```bash
php artisan nexus:backfill-scoped-assignments
```

## Testes / gate produção

- Personas: `tests/Support/CreatesRbacPersonas.php`
- Smoke: `RbacPersonaSmokeTest`
- Matriz: `ScopedAccessMatrixTest`
- ScopeLeak + secretaria + agenda devem passar antes de produção.

## Cargos

Catálogo público (cargos) **não** concede login nem permissões.
