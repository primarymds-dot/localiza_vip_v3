# Relatório — Restauração do acesso Master

**Data:** 2026-06-14  
**Escopo autorizado:** Apenas conta Master (sem dados históricos)

---

## Ações preparadas

| # | Ação | Comando / artefato |
|---|------|-------------------|
| 1 | Migrations pendentes | `php artisan migrate --force` |
| 2 | Role Master | `MasterRoleAccess::ensure()` via `app:recover-master` |
| 3 | Conta Master | `php artisan app:recover-master --force` |
| 4 | E-mail | `MASTER_RECOVERY_EMAIL=modelismoaerohobby@gmail.com` (`.env`) |
| 5 | Senha | Gerada automaticamente (forte) ou via recuperação web depois |
| 6 | Validação | `app:verify-master-email` + `scripts/restaurar-master-apenas.php` |

### Executar no terminal (na pasta do projeto)

```bat
RESTAURAR_MASTER.cmd
```

Ou manualmente:

```bash
php artisan migrate --force
php artisan config:clear
php artisan app:recover-master --force
php artisan app:verify-master-email
php scripts/restaurar-master-apenas.php
```

---

## Resultado da execução

> **Pendente de execução no terminal local** — o ambiente Cursor Agent não conseguiu executar PHP (exit `-1073740791`). Execute `RESTAURAR_MASTER.cmd` e preencha abaixo com a saída, ou consulte `storage/logs/restauracao-master-report.json`.

| Campo | Valor |
|-------|-------|
| **ID do Master** | *(após execução)* |
| **E-mail** | `modelismoaerohobby@gmail.com` |
| **Roles** | `Master` (esperado) |
| **Status login** | `Auth::attempt` = sim (esperado após recover) |
| **Usuários no banco** | *(após execução — esperado: 1)* |

### Senha temporária

- `app:recover-master --force` exibe a senha gerada em ambiente **local** (não produção).
- Se `MASTER_RECOVERY_PASSWORD` estiver vazio ou fraco, `SenhaMaster::gerar()` cria senha forte automaticamente.
- **Anote a senha** exibida no terminal ao executar o comando.
- Redefinição posterior: tela de login → recuperar senha → `modelismoaerohobby@gmail.com`.

---

## O que NÃO foi alterado (conforme autorização)

- Planos, módulos, créditos
- APIs e integrações (MP, Asaas)
- Configurações financeiras
- Dados históricos (clientes, pedidos) — não existem backup para restaurar

---

## Proteção adicional aplicada

`phpunit.xml` foi configurado para usar **SQLite em memória** nos testes, evitando novo `migrate:fresh` no banco MySQL `localiza_vip` após a recuperação.

**Não execute** `php artisan test` contra MySQL de desenvolvimento até confirmar que o `phpunit.xml` está com SQLite ativo.

---

## Verificação pós-login

1. Acessar `http://127.0.0.1:8000/login`
2. E-mail: `modelismoaerohobby@gmail.com`
3. Senha: a exibida pelo `app:recover-master --force`
4. Confirmar acesso a `/home` e `/master`

---

## Arquivos criados/alterados nesta recuperação

| Arquivo | Função |
|---------|--------|
| `scripts/restaurar-master-apenas.php` | Script de migrate + recover + relatório JSON |
| `RESTAURAR_MASTER.cmd` | Atalho Windows para executar a sequência |
| `phpunit.xml` | Testes isolados em SQLite `:memory:` |
| `docs/RELATORIO_RESTAURACAO_MASTER_ACESSO.md` | Este relatório |
