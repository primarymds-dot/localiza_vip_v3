# Relatório — Botão fechar notificação global

**Data:** 2026-06-14  
**Atualização:** 2026-06-14 — fechamento persiste na sessão Laravel (ver `RELATORIO_NOTIFICACAO_GLOBAL_SESSAO.md`).

**Escopo:** Controle de fechamento na sessão do usuário (sem alterar banco).

---

## Objetivo

Adicionar botão **X** no canto superior direito da notificação global exibida no painel (`/home`), permitindo ocultar o alerta somente na sessão visual atual.

---

## Arquivos alterados

| Arquivo | Alteração |
|---------|-----------|
| `resources/views/components/notificacao-global.blade.php` | Botão fechar + classes Bootstrap `alert-dismissible` |

**Não alterados:** modelos, migrations, controllers, regras de visibilidade, configuração, pré-visualização em `/configuracao`, CSS global, planos, créditos, APIs, módulos ou consultas.

---

## Código adicionado

Classes no container do alerta:

- `alert-dismissible fade show`

Botão de fechar (Bootstrap 5):

```html
<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
```

O `data-bs-dismiss="alert"` usa o JavaScript do Bootstrap já carregado em `app.blade.php` para remover o alerta do DOM **apenas no cliente**.

---

## Comportamento

| Requisito | Atendido |
|-----------|----------|
| Ocultar só na tela atual | Sim — remove o elemento no navegador |
| Sem apagar do banco | Sim — nenhuma requisição ao servidor |
| Sem alterar configuração | Sim |
| Sem afetar outros usuários | Sim — ação local no browser |
| Master / Vendedor / Cliente podem fechar | Sim |
| Ao atualizar página ou novo login, volta se ativa | Sim — o servidor renderiza de novo |

A pré-visualização em **Configuração → Notificação Global** não recebeu o botão (não é a notificação do painel).

---

## Confirmação

Nenhuma regra de `NotificacaoGlobal::visivelPara()`, salvamento, público-alvo, ativo/inativo ou fluxo do `Home.php` foi modificada. Apenas a apresentação do componente `<x-notificacao-global>` ganhou o controle de dismiss visual padrão do Bootstrap.
