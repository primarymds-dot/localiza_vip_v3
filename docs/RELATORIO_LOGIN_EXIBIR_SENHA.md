# Relatório — Exibir/ocultar senha no login

**Data:** 2026-06-14  
**Escopo:** Apenas UI do campo senha na tela de login.

---

## Arquivos modificados

| Arquivo | Alteração |
|---------|-----------|
| `resources/views/livewire/auth/login.blade.php` | Toggle olho + Alpine.js no campo senha |
| `public/assets/css/custom.css` | Estilos do botão e padding do input |

**Não alterados:** `Login.php`, validações, autenticação, recuperação de senha, sessões, banco, modais de recuperação.

---

## Código adicionado

### Blade (`login.blade.php`)

- Wrapper com `x-data="{ showPassword: false }"` (Alpine.js via Livewire 3).
- Input: `:type="showPassword ? 'text' : 'password'"` mantendo `wire:model="Senha"`.
- Botão `type="button"` (não submete o formulário) com ícones Font Awesome `fa-eye` / `fa-eye-slash`.
- `aria-label` e `aria-pressed` para acessibilidade.

### CSS (`custom.css`)

- `.login-password-field` — padding direito no input.
- `.login-password-toggle` — posição absoluta, área de toque ≥ 2.5rem (mobile).

---

## Compatibilidade com Livewire

| Aspecto | Comportamento |
|---------|----------------|
| `wire:model="Senha"` | **Inalterado** — valor continua no componente `Login` |
| `wire:submit='submit'` | **Inalterado** — botão Entrar não foi modificado |
| Alpine | Injetado automaticamente pelo Livewire 3 (`SupportAutoInjectedAssets`) |
| Tipo do input | Alternância apenas no DOM (`password` ↔ `text`); não altera lógica PHP |
| 2FA / Turnstile | Fluxos separados; toggle só no bloco de e-mail/senha |

---

## Testes realizados

| Teste | Método | Resultado esperado |
|-------|--------|-------------------|
| Toggle exibe/oculta | Revisão de código | `showPassword` alterna `type` do input |
| Não submete form | `type="button"` no toggle | Clique no olho não dispara submit |
| `wire:model` preservado | Mesmo atributo no input | Autenticação usa `$this->Senha` como antes |
| Mobile | `min-width/height: 2.5rem` | Área de toque adequada |
| Perfis Master/Vendedor/Cliente | Mesma tela `/login` | Comportamento único para todos |

> Teste manual recomendado: `/login` → digitar senha → clicar no olho → confirmar texto visível → clicar novamente → confirmar oculto → Entrar com credenciais válidas.

---

## Confirmação

Nenhuma regra de autenticação foi alterada. `Login::authenticate()`, `submit()`, rate limit, 2FA, recuperação de senha e sessões permanecem intactos. A mudança é exclusivamente visual no campo senha.
