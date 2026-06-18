# Relatório de Segurança — Conta Master

**Projeto:** Localiza VIP  
**Data:** 15/06/2026  
**Escopo:** Autenticação e administração Master (sem alteração de planos, créditos, APIs, módulos ou consultas)

---

## Nível de segurança

| Área | Antes | Depois |
|------|-------|--------|
| Senha Master | Sem requisitos mínimos | Mín. 16 caracteres, complexidade, bloqueio de senhas comuns e vazadas |
| 2FA Master | Inexistente | TOTP (Google Authenticator) opcional em `/master` |
| Tentativas de login | Rate limit só em produção, só por IP | IP + e-mail, cooldown progressivo, ativo via config |
| Recuperação de senha | Código em texto, sem expiração, sem rate limit | Expiração, rate limit, limpeza do código, senha forte para Master |
| Sessão Master | Igual aos demais (120 min) | Expiração dedicada (`MASTER_SESSION_LIFETIME`, padrão 60 min) |
| Sessão única | Implementada para todos | Mantida — novo login encerra sessão anterior |
| Auditoria | IP + usuário em `acessos` | + dispositivo, eventos de segurança, tentativas falhas no usuário |
| Hash de senhas | bcrypt via cast `hashed` | Mantido; `HASH_DRIVER` configurável (bcrypt/argon2id) |
| APP_DEBUG produção | Dependia só do `.env` | Forçado `false` no `AppServiceProvider` em produção |
| Exposição de credenciais | `auth-diagnosis.json` com hash SQL | Diagnóstico sem senha/hash; `.env.example` sem senha padrão fraca |

**Estimativa geral:** **Médio → Alto** para contas Master (com 2FA ativado e `ADMIN_IP_ALLOWLIST` configurado).

---

## Vulnerabilidades encontradas

1. **Senhas Master fracas** — validação apenas `max:250`.
2. **Sem 2FA** — acesso apenas e-mail/senha.
3. **Rate limit incompleto** — desativado fora de produção; sem limite por e-mail; recuperação sem proteção.
4. **Recuperação insegura** — código em texto no banco, sem expiração, enumeração de e-mail, senhas curtas.
5. **Sessão Master longa** — mesma duração de usuários comuns.
6. **Diagnóstico com hash de senha** — `storage/logs/auth-diagnosis.json` expunha hash.
7. **Credencial padrão no `.env.example`** — `MASTER_RECOVERY_PASSWORD=102030`.
8. **APP_DEBUG** — podia permanecer `true` em produção se mal configurado.
9. **Rotas admin** — protegidas por `auth` + `role:Master` + `restrict.admin`; IP allowlist vazio por padrão (risco se senha vazada).
10. **Endpoint local `/_auth-diagnose`** — expõe dados de auth (apenas `local`).

---

## Correções aplicadas

### 1. Senha forte Master
- `app/Rules/SenhaMasterForte.php`
- `app/Support/SenhaMaster.php`
- Regras em cadastro/atualização Master e perfil Master (`RulesUserTrait`)
- Recuperação e CLI `app:recover-master` com validação/geração forte

### 2. Autenticação em duas etapas (2FA)
- `app/Support/TotpAutenticacao.php` (TOTP RFC 6238)
- Fluxo no login (`Login.php` + `login.blade.php`)
- Ativação/desativação em `/master` (`Masters.php` + view)

### 3. Limite de tentativas e brute force
- `app/Support/LimiteTentativasLogin.php` — IP + e-mail, cooldown progressivo
- `app/Support/EventoSeguranca.php` + tabela `eventos_seguranca`
- Registro de falhas de login, recuperação e 2FA

### 4. Hash seguro
- Cast `'password' => 'hashed'` mantido no `User`
- `config/hashing.php` — `HASH_DRIVER` via `.env`

### 5. Expiração de sessão Master
- `app/Support/SessaoMaster.php`
- `app/Http/Middleware/ValidarSessaoMaster.php`

### 6. Sessão única
- Já existente (`SessaoUnica` + `ValidarSessaoUnica`) — mantido

### 7. Registro de acessos
- `UltimoAcesso` — dispositivo (User-Agent)
- Campos em `users`: `ultimo_acesso_em`, `ultimo_acesso_ip`, `ultimo_acesso_dispositivo`, `tentativas_login_falhas`
- Painel em `/master`

### 8. Rotas administrativas
- Verificadas: todas as rotas Master usam `middleware(['role:Master', 'auth', 'restrict.admin'])`
- Rotas públicas: apenas `/` (login) e `/logaut`
- APIs (`routes/api.php`): sem rotas admin; callbacks com throttle

### 9. APP_DEBUG em produção
- `AppServiceProvider` força `app.debug = false` em `production`

### 10. Exposição de credenciais
- **`.env`**: não versionado; `.env.example` sem senha fraca padrão
- **Logs**: `auth-diagnosis.json` sem hash/senha
- **Backups**: revisar permissões de `storage/` e dumps MySQL (não alterado — recomenda-se criptografar backups)
- **Temporários**: senhas nunca persistidas em texto; recuperação envia por e-mail (comportamento legado mantido)

---

## Arquivos modificados / criados

### Novos
- `app/Rules/SenhaMasterForte.php`
- `app/Support/SenhaMaster.php`
- `app/Support/TotpAutenticacao.php`
- `app/Support/EventoSeguranca.php`
- `app/Support/SessaoMaster.php`
- `app/Http/Middleware/ValidarSessaoMaster.php`
- `app/Models/EventoSeguranca.php`
- `database/migrations/2026_06_15_000001_add_master_security_fields_to_users_table.php`
- `database/migrations/2026_06_15_000002_create_eventos_seguranca_table.php`
- `database/migrations/2026_06_15_000003_add_dispositivo_to_acessos_table.php`
- `docs/RELATORIO_SEGURANCA_MASTER.md`

### Modificados
- `app/Livewire/Auth/Login.php`
- `app/Livewire/Masters/Masters.php`
- `app/Livewire/Traits/RulesUserTrait.php`
- `app/Support/LimiteTentativasLogin.php`
- `app/Support/UltimoAcesso.php`
- `app/Support/EnsureMasterUser.php`
- `app/Models/User.php`
- `app/Models/Acesso.php`
- `app/Http/Kernel.php`
- `app/Providers/AppServiceProvider.php`
- `app/Console/Commands/RecoverMasterAccessCommand.php`
- `config/security.php`
- `config/hashing.php`
- `routes/web.php`
- `resources/views/livewire/auth/login.blade.php`
- `resources/views/livewire/masters/masters.blade.php`
- `.env.example`

---

## Deploy — comandos obrigatórios

```bash
php artisan migrate
php artisan optimize:clear
```

## Configuração recomendada em produção

```env
APP_ENV=production
APP_DEBUG=false
ADMIN_IP_ALLOWLIST=seu.ip.fixo.aqui
LOGIN_RATE_LIMIT_ENABLED=true
MASTER_SESSION_LIFETIME=60
HASH_DRIVER=bcrypt
BCRYPT_ROUNDS=12
```

## Próximos passos recomendados (opcional)

1. Ativar 2FA em todas as contas Master via `/master`.
2. Configurar `ADMIN_IP_ALLOWLIST` com IP fixo do administrador.
3. Trocar senha Master emergência: `php artisan app:recover-master --force --password="SuaSenhaForte16+Chars"`.
4. Remover ou proteger `storage/logs/auth-diagnosis.json` em servidores existentes.
5. Considerar criptografia de backups do banco.
