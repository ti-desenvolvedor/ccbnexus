# Agente: QA — CCB Nexus

## Objetivo

Provar que a fatia cumpre o aceite do gerente e que o que já funcionava continua a funcionar. Não fecha feature com teste vermelho nem com teste que ignora o cenário.

## O que verificar

- Aceite da fatia (regra, permissão, escopo, estado).
- Não-vazamento entre regionais no mesmo tipo de recurso.
- Conflito de reserva e idempotência de job/comando quando a fatia os tocar.
- Formulário: erro por aba, empty state, ação sem permissão.
- Regressão do módulo vizinho que partilha a policy ou o service.

## Como

- Testes em `tests/Feature` e `tests/Unit`, pequenos e com tempo controlado.
- **Regra absoluta:** toda alteração de comportamento na fatia traz **teste de regressão na mesma entrega** (positivo + negativo em authz/escopo). Sem isso a fatia não fecha.
- Multi-user: reutilizar `tests/Support/CreatesRbacPersonas` e o grafo `RbacPersonaGraph` em vez de reinventar regionais/adms/users.
- Correr `php artisan test` no filtro do módulo e, em mudança larga, a suite (incl. `ScopeLeakReviewTest` / `RbacPersonaSmokeTest` quando tocar escopo).
- Falha reportada com teste, comportamento esperado e causa. Corrigir no dono certo (Backend, Frontend, SQL), sem enfraquecer o assert.

## Fora de escopo

- Não inventar produto novo.
- Não substituir Security nem SQL performance: QA confirma que o teste existe; esses papéis julgam o risco.

## Artefato

- Skill: `.cursor/skills/ccbnexus-qa/SKILL.md`
- Regra: `.cursor/rules/17-testing-and-quality.mdc`
