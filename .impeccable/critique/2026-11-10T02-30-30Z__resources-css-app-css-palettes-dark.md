---
target: modo dark paletas novas (amarelo/anil/preto)
total_score: 9
max_score: 20
na_heuristics: 2,3,7,9,10
p0_count: 1
p1_count: 2
target_identity: "file:C:\\www\\ccbnexus\\resources\\css\\app.css#palettes-dark"
timestamp: 2026-11-10T02-30-30Z
slug: resources-css-app-css-palettes-dark
---
Method: dual-agent (A: 8ffd5961-a6d2-4bca-b884-f0ed8e50c3be · B: 34c1df9c-f567-41d9-bf72-91e646af6575)

## Design Health Score
| # | Heuristic | Score | Key Issue |
|---|-----------|-------|-----------|
| 1 | Visibility of System Status | 1 | Preto+dark some CTAs no chrome |
| 2 | Match System / Real World | n/a | tokens de paleta |
| 3 | User Control and Freedom | n/a | |
| 4 | Consistency and Standards | 2 | Amarelo/Anil fora do remap dark |
| 5 | Error Prevention | 1 | CTAs quase invisíveis |
| 6 | Recognition Rather Than Recall | 2 | links 600 no dark |
| 7 | Flexibility and Efficiency | n/a | |
| 8 | Aesthetic and Minimalist Design | 3 | escalas sólidas no claro |
| 9 | Error Recovery | n/a | |
| 10 | Help and Documentation | n/a | |
| Total | | 9/20 | Critical |

## Design Specificity
Tokens CCB Nexus (labels PT, yellow darkened for CTAs). Dark remaps incompletos vs navy/brown/purple.

Detector: exit 0, 1 advisory off-focus (font-size). Browser skipped (no local serve).

## Overall Impression
Preto+dark era o P0; Amarelo/Anil links fracos. Remaps aplicados na síntese.

## What's Working
1. Yellow 600 darkado para texto branco nos CTAs
2. Indigo com bom contraste white-on-fill
3. Precedente navy/brown/purple para lighten links

## Priority Issues
P0 Preto fill ~1.1:1 vs dark bg — fixed: bg→500, hover→400, text→300
P1 Yellow/Indigo links — fixed: text→300
P2 Gray/Rose/Red also added to dark lighten list

## Persona
Facilitator Preto+dark: CTAs pareciam desativados.
