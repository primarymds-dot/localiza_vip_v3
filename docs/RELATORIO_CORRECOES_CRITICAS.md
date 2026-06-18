# Relatório — Correções Críticas de Segurança

**Projeto:** Localiza VIP  
**Data:** 15/06/2026  
**Escopo:** Apenas itens classificados como **Crítico** na auditoria

---

## Vulnerabilidades corrigidas

| # | Vulnerabilidade | Severidade |
|---|-----------------|------------|
| 1 | `GET /api/cron` público — alterava saldos e pedidos | Crítico |
| 2 | `GET /api/consulta/{id}` público — expunha dados Mercado Pago | Crítico |
| 3 | IDOR em Clientes (`show`, `update`, `delete`, `addPeriodo`) | Crítico |
| 4 | IDOR em Pedidos (visualização e exclusão) | Crítico |
| 5 | Role `Administrador` inexistente — checagem nunca executava | Crítico |

---

## Antes e depois

### 1. GET /api/cron

| | Antes | Depois |
|---|--------|--------|
| **Acesso** | Qualquer pessoa na internet | Token `CRON_SECRET` obrigatório (produção) |
| **Validação** | Nenhuma | Query `?token=` ou header `X-Cron-Secret` |
| **Ambiente local** | Aberto | Aberto se `CRON_SECRET` vazio (dev) |

**Impacto:** O agendador externo (`wget`, cron do servidor) **deve** incluir o token. Atualize o `.env` e o comando do cron.

```env
CRON_SECRET=seu-token-forte-aleatorio
```

```bash
wget -O /dev/null "https://seudominio.com/api/cron?token=seu-token-forte-aleatorio"
```

---

### 2. GET /api/consulta/{id} (Mercado Pago)

| | Antes | Depois |
|---|--------|--------|
| **Acesso** | Público, sem login | Sessão autenticada (`Master` ou `Vendedor`) |
| **Autorização** | Nenhuma | Master: qualquer ID; Vendedor: só pedidos com `identificador_pagamento` e `vendedor_id` próprio |
| **POST /api/consulta** | Inalterado | Inalterado (API de consulta de dados) |

**Impacto:** Chamadas anônimas passam a retornar `401`. Vendedor só consulta pagamentos dos próprios pedidos.

---

### 3. IDOR — Clientes

| Ação | Antes | Depois |
|------|--------|--------|
| `show($id)` | Carregava qualquer cliente | `AutorizacaoRecurso::exigirCliente()` |
| `update()` | Atualizava sem checar dono | Validação antes do update |
| `delete` | Excluía qualquer ID | Validação antes do destroy |
| `addPeriodo` | Condição com bug (`&&` em vez de `||`) | Valida cliente + pedido do vendedor |
| `confirmedAddSaldo` | Sem revalidação | Revalida cliente e pedido |

**Impacto:** Vendedor A não acessa clientes do vendedor B. Master mantém acesso total.

---

### 4. IDOR — Pedidos

| Ação | Antes | Depois |
|------|--------|--------|
| `Pedido` (visualizar) | Role `Administrador` (inexistente) — sem bloqueio | `exigirPedido()` no `mount` e `render` |
| `confirmedDelete()` | Excluía qualquer pedido | `exigirPedido()` antes de excluir |

**Impacto:** Vendedor só vê/exclui próprios pedidos. Master inalterado.

---

### 5. Role "Administrador"

| | Antes | Depois |
|---|--------|--------|
| **Código** | `if ($this->role == 'Administrador')` | Removido; lógica centralizada em `AutorizacaoRecurso` com role `Vendedor` |

---

## Arquivos modificados

### Novos
- `app/Support/AutorizacaoRecurso.php`
- `app/Http/Middleware/VerificarCronSecret.php`
- `tests/Feature/SecurityCriticalFixesTest.php`
- `docs/RELATORIO_CORRECOES_CRITICAS.md`

### Modificados
- `routes/api.php`
- `config/security.php`
- `app/Http/Kernel.php`
- `app/Http/Controllers/Bancos/MpController.php`
- `app/Livewire/Pedidos/Pedido.php`
- `app/Livewire/Pedidos/Pedidos.php`
- `app/Livewire/Clientes/Clientes.php`
- `.env.example`
- `README.md`

---

## Possíveis impactos

| Item | Risco | Mitigação |
|------|-------|-----------|
| Cron sem token | Cron para de rodar em produção | Definir `CRON_SECRET` e atualizar `wget`/crontab |
| Consulta MP via API | Integrações anônimas quebrem | Usar login no painel ou autenticação de sessão |
| Livewire IDOR | Erro 403 ao manipular IDs alheios | Comportamento esperado; lista já filtrava por vendedor |

**Não alterado:** planos, créditos, `POST /api/consulta`, módulos, layout, demais funcionalidades.

---

## Testes

Arquivo: `tests/Feature/SecurityCriticalFixesTest.php`

| Teste | O que valida |
|-------|----------------|
| `test_cron_rejeita_sem_token_em_ambiente_de_teste` | Cron retorna 403 sem token |
| `test_cron_aceita_token_valido` | Cron retorna 200 com token |
| `test_consulta_mp_rejeita_usuario_nao_autenticado` | MP consulta retorna 401 |
| `test_consulta_mp_rejeita_vendedor_sem_pedido_vinculado` | Vendedor alheio recebe 403 |
| `test_consulta_mp_permite_vendedor_do_pedido` | Vendedor dono recebe 200 |
| `test_autorizacao_recurso_bloqueia_cliente_de_outro_vendedor` | Exception ao acessar cliente alheio |
| `test_autorizacao_recurso_permite_cliente_do_vendedor` | Acesso permitido ao próprio cliente |

Executar localmente:

```bash
php artisan test --filter=SecurityCriticalFixesTest
php artisan optimize:clear
```

---

## Deploy

1. Adicionar ao `.env` de produção:
   ```env
   CRON_SECRET=gerar-string-aleatoria-longa
   ```
2. Atualizar crontab / agendador com `?token=...`
3. Rodar `php artisan config:clear`
