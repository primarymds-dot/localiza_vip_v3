# Relatório — Correção "Lembrar-me" (login)

**Data:** 2026-06-14  
**Escopo:** Persistência de autenticação após fechar e reabrir o navegador.

---

## Investigação

| # | Verificação | Resultado |
|---|-------------|-----------|
| 1 | Checkbox chega ao método de login | **Corrigido** — `wire:model.boolean="lembrarMe"` + sessão `login_lembrar_me` no fluxo 2FA |
| 2 | `Auth::attempt()` com remember | **N/A** — login manual com `Hash::check`; projeto não usa `Auth::attempt()` |
| 3 | `Auth::login()` com remember | **Corrigido** — `Auth::login($user, $remember)` em `finalizarLogin()` |
| 4 | Campo `remember_token` em `users` | **Sim** — `rememberToken()` na migration `2014_10_12_000000_create_users_table.php` |
| 5 | Cookie persistente | **Corrigido** — criado pelo Laravel via `Auth::login(..., true)` (`remember_web_*`) |
| 6 | Lógica invalidando sessão | **Corrigido** — `ValidarSessaoUnica` restaurava logout ao reabrir; agora `SessaoUnica::restaurarTokenNaSessao()` |
| 7 | Logout remove autenticação | **Sim** — `/logaut` chama `Auth::logout()` + `SessaoUnica::invalidar()`; invalida `remember_token` |

**Causa raiz:** checkbox não vinculado, `Auth::login()` sem remember, e middleware de sessão única deslogando após restore via cookie.

---

## Arquivos alterados

| Arquivo | Alteração |
|---------|-----------|
| `app/Livewire/Auth/Login.php` | `lembrarMe`, `deveLembrarLogin()`, sessão `login_lembrar_me`, `Auth::login($user, $remember)`, `redirectRoute()` |
| `resources/views/livewire/auth/login.blade.php` | `wire:model.boolean="lembrarMe"` no checkbox |
| `app/Support/SessaoUnica.php` | `restaurarTokenNaSessao()` |
| `app/Http/Middleware/ValidarSessaoUnica.php` | Restaura token antes de validar sessão única |
| `tests/Feature/LembrarMeLoginTest.php` | 7 testes automatizados |
| `docs/RELATORIO_LEMBRAR_ME.md` | Este relatório |

**Não alterados:** layout visual, planos, créditos, APIs, módulos, permissões, demais regras de segurança.

---

## Antes e depois

### Checkbox (view)

**Antes:**
```html
<input type="checkbox" class="form-check-input" id="exampleCheck1">
```

**Depois:**
```html
<input type="checkbox" class="form-check-input" id="exampleCheck1"
    wire:model.boolean="lembrarMe">
```

### Login (componente)

**Antes:**
```php
Auth::login($user);
```

**Depois:**
```php
public bool $lembrarMe = false;

private function finalizarLogin(User $user): void
{
    $remember = $this->deveLembrarLogin();
    session()->forget('login_lembrar_me');

    $user = $user->fresh() ?? $user;

    Auth::login($user, $remember);
    SessaoUnica::registrar($user);
    // ...
}

private function deveLembrarLogin(): bool
{
    return $this->lembrarMe || (bool) session('login_lembrar_me', false);
}
```

No fluxo 2FA Master, `login_lembrar_me` é gravado na sessão ao solicitar o código e reaplicado em `finalizarLogin()`.

### Sessão única + remember

**Antes:** cookie remember autenticava, mas `sessao_unica_token` ausente na sessão nova → logout imediato.

**Depois:** `ValidarSessaoUnica` chama `SessaoUnica::restaurarTokenNaSessao()` antes da validação.

---

## Testes executados

```bash
php artisan test --filter=LembrarMeLoginTest
```

| Teste | Descrição |
|-------|-----------|
| `test_login_com_lembrar_me_define_remember_token` | Login Livewire com checkbox → `remember_token` no banco |
| `test_login_sem_lembrar_me_nao_define_remember_token` | Login sem checkbox → token nulo |
| `test_login_livewire_com_remember_persiste_apos_nova_sessao` | Login Livewire + flush de sessão + cookie remember |
| `test_cookie_remember_restaura_autenticacao_apos_sessao_encerrada` | Cookie remember restaura auth |
| `test_logout_encerra_autenticacao` | `/logaut` encerra acesso |
| `test_logout_invalida_remember_token` | Logout rotaciona `remember_token` |
| `test_sessao_unica_restaura_token_apos_remember_sem_deslogar` | Remember + sessão única compatíveis |

### Validação manual

1. Marcar **Lembrar-me**, logar, fechar o navegador, reabrir → acesso direto a `/home`.
2. Logout → exige login novamente.
3. Login sem **Lembrar-me** → sessão padrão (120 min, `config/session.php`).

---

## Possíveis impactos

| Área | Impacto |
|------|---------|
| Segurança | Cookie remember persiste conforme padrão Laravel (~5 anos). Senha **não** é armazenada em texto puro. |
| Logout | Continua invalidando sessão única e rotacionando `remember_token`. |
| Sessão única | Restore via remember no mesmo dispositivo não invalida outro aparelho; novo login em outro dispositivo ainda gera novo token. |
| Master 2FA | Preferência "Lembrar-me" preservada via sessão até conclusão do 2FA. |
| Layout / planos / APIs | Nenhum. |

---

## Observações

- O padrão Laravel para remember neste projeto é `Auth::login($user, $remember)`, não `Auth::attempt()`.
- Nenhuma senha em texto puro é persistida; apenas `remember_token` hash no banco e cookie `remember_web_*` criptografado.
