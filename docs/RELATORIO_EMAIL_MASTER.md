# Relatório — E-mail principal de recuperação Master

**Data:** 2026-06-14  
**E-mail configurado:** `modelismoaerohobby@gmail.com`

---

## Resumo executivo

O e-mail principal de recuperação da conta Master foi configurado em `MASTER_RECOVERY_EMAIL` e o código foi alinhado para usar `config('master.email')` em vez do endereço fixo `master@gmail.com`. Os fluxos de recuperação de senha enviam mensagens para o campo `users.email` da conta — portanto o banco deve refletir o mesmo endereço configurado no `.env`.

---

## Conta Master encontrada

| Campo | Valor |
|-------|-------|
| **Resolução CLI** | `MasterRoleAccess::resolverContaPrincipal()` → usuário com e-mail igual a `config('master.email')`, ou primeiro usuário com role `Master` |
| **E-mail configurado** | `modelismoaerohobby@gmail.com` |
| **E-mail anterior (padrão)** | `master@gmail.com` |
| **E-mail atual (config)** | `modelismoaerohobby@gmail.com` |
| **E-mail no banco** | Executar `php artisan app:verify-master-email` para confirmar após `app:update-master` |

> **Ação necessária no servidor:** se o banco ainda tiver `master@gmail.com`, rode:
>
> ```bash
> php artisan config:clear
> php artisan app:update-master --email="modelismoaerohobby@gmail.com" --current-email="master@gmail.com"
> php artisan app:verify-master-email
> ```

---

## Verificações solicitadas

| # | Verificação | Resultado |
|---|-------------|-----------|
| 1 | E-mail existe na conta Master atual | Depende do banco — após `app:update-master`, o usuário Master terá `modelismoaerohobby@gmail.com` |
| 2 | `app:update-master` reconhece o e-mail como conta principal | **Sim** — `resolverContaMaster()` usa `MasterRoleAccess::emailPrincipal()` |
| 3 | Fluxos de recuperação de senha utilizam esse endereço | **Sim** — `Login::solicitarCodigoRecuperacao()` e `Login::recuperar()` enviam para `$user->email` (banco) |
| 4 | Códigos e notificações de segurança vão para esse e-mail | **Sim** — desde que `users.email` = e-mail configurado; eventos de segurança são registrados em log/DB (não enviam e-mail separado) |
| 5 | Configuração permanece após atualizações | **Sim** — `.env` + `config/master.php`; `EnsureMasterUser` e `MasterRoleAccess` leem `config('master.email')` |

---

## Confirmação — recuperação de senha

Fluxo web (`app/Livewire/Auth/Login.php`):

1. Usuário informa `modelismoaerohobby@gmail.com` na tela de login.
2. `solicitarCodigoRecuperacao()` localiza `User::where('email', $email)` e envia `SendCodigo` para `$user->email`.
3. `recuperar()` valida código e envia `SendRecuperacaoSenha` para `$user->email`.

Para Master, senhas geradas seguem `SenhaMaster::gerar()` (política reforçada).

---

## Arquivos alterados

| Arquivo | Alteração |
|---------|-----------|
| `.env` | `MASTER_RECOVERY_EMAIL=modelismoaerohobby@gmail.com` |
| `.env.example` | Valor padrão atualizado para o novo e-mail |
| `app/Support/MasterRoleAccess.php` | `emailPrincipal()`, `resolverContaPrincipal()`; `ensure()`/`report()` usam config |
| `app/Livewire/Auth/Login.php` | `MasterRoleAccess::ensure()` no login usa e-mail configurado |
| `app/Console/Commands/UpdateMasterAccessCommand.php` | Resolução via `emailPrincipal()` |
| `app/Console/Commands/FixMasterRolesCommand.php` | Mensagens dinâmicas com e-mail configurado |
| `app/Console/Commands/VerifyMasterEmailCommand.php` | **Novo** — comando de diagnóstico |
| `tests/Feature/MasterRecoveryEmailTest.php` | **Novo** — testes automatizados |

---

## Testes realizados

### Automatizados (PHPUnit)

Arquivo: `tests/Feature/MasterRecoveryEmailTest.php`

- `test_email_principal_vem_da_configuracao`
- `test_resolver_conta_principal_encontra_master_pelo_email_configurado`
- `test_update_master_reconhece_email_configurado_como_conta_principal`
- `test_recuperacao_envia_codigo_para_email_do_usuario_master`

Executar:

```bash
php artisan test --filter=MasterRecoveryEmailTest
```

### Diagnóstico CLI

```bash
php artisan app:verify-master-email
```

### Manual (recomendado)

1. Acessar `/login` → “Esqueci minha senha”.
2. Informar `modelismoaerohobby@gmail.com`.
3. Confirmar recebimento do código no Gmail configurado.
4. Concluir recuperação e validar e-mail com nova senha.

---

## Persistência após deploy/atualização

| Componente | Fonte do e-mail |
|------------|-----------------|
| `config/master.php` | `env('MASTER_RECOVERY_EMAIL')` |
| `EnsureMasterUser` | `config('master.email')` |
| `MasterRoleAccess` | `config('master.email')` |
| `app:update-master` | `MasterRoleAccess::emailPrincipal()` |
| `app:ensure-master` / `app:recover-master` | `EnsureMasterUser::recoveryEmail()` |

Após alterar `.env`, executar `php artisan config:clear` (ou `config:cache` em produção).

---

## Observações

- A constante `MasterRoleAccess::MASTER_EMAIL` permanece apenas como **fallback** quando `MASTER_RECOVERY_EMAIL` não está definido.
- Não altera planos, créditos, integrações MP/Asaas nem permissões legítimas de Master.
- O `.env` não deve ser versionado; manter `MASTER_RECOVERY_EMAIL` no ambiente de produção.
