# Relatório — Logo na tela de login

**Data:** 2026-06-14  
**Escopo:** Apenas exibição visual da marca no login.

---

## Arquivo alterado

| Arquivo | Alteração |
|---------|-----------|
| `public/assets/css/custom.css` | Tamanho e renderização da logo de login |
| `resources/views/components/marca/localiza-vip.blade.php` | Atributos `width`/`height` da imagem (180×180) |

**Não alterados:** login, autenticação, campos, rotas, `main.css`, sidebar, funcionalidades.

---

## Classes CSS alteradas

| Classe | O que mudou |
|--------|-------------|
| `.localiza-vip-login-brand__avatar` | Tamanho do círculo + `padding` interno |
| `.localiza-vip-login-brand__avatar-img` | `object-fit`, nitidez, remoção do `scale` |
| `@media (max-width: 767.98px)` → `.localiza-vip-login-brand__avatar` | Tamanho mobile |

---

## Antes e depois

### Container (`.localiza-vip-login-brand__avatar`)

| Viewport | Antes | Depois | Variação |
|----------|-------|--------|----------|
| Desktop | 128×128 px | 180×180 px | **+40,6%** |
| Mobile (≤768px) | 108×108 px | 152×152 px | **+40,7%** |

### Imagem (`.localiza-vip-login-brand__avatar-img`)

| Propriedade | Antes | Depois |
|-------------|-------|--------|
| `object-fit` | `cover` (cortava bordas) | `contain` (imagem inteira) |
| `transform` | `scale(1.06)` | *(removido)* |
| `image-rendering` | *(padrão)* | `-webkit-optimize-contrast`, `high-quality` |
| Padding no avatar | 0 | 0,65rem desktop / 0,55rem mobile |

### Atributos HTML da `<img>`

| Atributo | Antes | Depois |
|----------|-------|--------|
| `width` / `height` | 128 | 180 |

---

## Resultado esperado

- Logo **centralizada** no círculo (`flex` + `object-position: center`).
- **Sem corte** da imagem (`object-fit: contain`).
- **Maior e mais legível** (~40% acima do tamanho anterior).
- Layout do card de login **inalterado** (mesmas classes, mesmo fluxo).
- Responsiva: círculo menor no mobile, proporções mantidas.

---

## Confirmação

Nenhuma regra de autenticação, campo do formulário, rota ou funcionalidade foi modificada. Apenas a apresentação da marca na variante `login` do componente `<x-marca.localiza-vip>`.
