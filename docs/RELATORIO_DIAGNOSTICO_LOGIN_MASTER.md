# Relatório — Diagnóstico de login Master (urgente)

**Data:** 2026-06-14  
**Escopo:** Somente diagnóstico — nenhum dado foi alterado nesta análise.

---

## Resumo executivo

O login Master falha porque **não existe mais nenhum usuário na tabela `users`** do banco `localiza_vip`. A conta ID 1 existia e foi atualizada com sucesso às 12:57:12, mas **45 segundos depois** o comando `php artisan test --filter=MasterRecoveryEmailTest` executou `migrate:fresh` no **mesmo banco MySQL de desenvolvimento**, apagando todos os dados permanentemente.

Não há divergência de conexão entre Artisan, login web e `App\Models\User`. O problema é **perda de dados por testes automatizados no banco errado**.

---

## 1. Banco utilizado pelo Laravel

| Componente | Conexão | Host | Database | Evidência |
|------------|---------|------|----------|-----------|
| `.env` (app local) | `mysql` | `127.0.0.1:3306` | `localiza_vip` | `.env` linhas 11–16 |
| `app:update-master` | `mysql` (default) | `127.0.0.1` | `localiza_vip` | Log `local.INFO` 12:57:12 |
| `app:verify-master-email` | `mysql` (default) | `127.0.0.1` | `localiza_vip` | Mesmo `.env` |
| Login web (`Login.php`) | `mysql` (default) | `127.0.0.1` | `localiza_vip` | Log erro 12:55:09 `Connection: mysql` |
| `App\Models\User` | Conexão default (`mysql`) | — | `localiza_vip` | Sem `getConnectionName()` customizado |

### Outras conexões configuradas (não usadas no login)

| Conexão | Driver | Uso |
|---------|--------|-----|
| `sqlite` | SQLite | Padrão Laravel; **não** configurada no `.env` |
| `dados_externo` | SQLite (`dados.db`) | Apenas `BuscarDadosController` — consultas externas |
| `pgsql`, `sqlsrv` | — | Não utilizadas |

**Conclusão:** Login, Artisan e Eloquent usam o **mesmo** MySQL `localiza_vip`. Não há uso de SQLite para autenticação.

---

## 2. Quantidade de usuários (estado atual estimado)

| Métrica | Valor |
|---------|-------|
| `App\Models\User::find(1)` | `null` (confirmado no tinker, terminal 7) |
| `User::count()` esperado | **0** (após `migrate:fresh` + rollback dos testes) |
| Contas com role Master | **0** (`app:verify-master-email`) |

Para confirmar localmente (somente leitura):

```bash
php scripts/diagnose-db-connection.php
```

---

## 3. Usuário atualizado por `app:update-master`

| Campo | Valor |
|-------|-------|
| **Momento** | 2026-06-14 12:57:12 |
| **Ambiente** | `local` |
| **ID** | 1 |
| **E-mail anterior** | `master@gmail.com` |
| **E-mail novo** | `modelismoaerohobby@gmail.com` |
| **Role Master** | sim (no momento da atualização) |
| **Log** | `storage/logs/laravel.log` — `Conta Master atualizada via CLI` |

Esse usuário **existia** no banco real. Foi removido pelo teste executado em seguida.

---

## 4. Roles encontradas

Após o `migrate:fresh` dos testes, as roles criadas dentro das transações de teste foram revertidas. Estado esperado:

| Tabela | Estado esperado |
|--------|-----------------|
| `roles` | Vazia ou só estrutura migrada (sem seed automático nas migrations) |
| `model_has_roles` | Vazia |
| `permissions` | Vazia |

Variações `Master` / `master` / `MASTER`: o sistema usa **`Master`** (case-sensitive no Spatie). Antes da perda de dados, logs mostram `roles: ["Master"]` para o usuário ID 1.

---

## 5. Tabela `model_has_roles`

Antes da destruição (log 12:55:34):

```json
{"id":1,"roles":["Master"],"role_first":"Master"}
```

Após os testes: **sem vínculos** — tabela efetivamente vazia junto com `users`.

---

## 6. Critérios `app:update-master` vs `app:verify-master-email`

**Não há divergência de critérios entre os comandos no mesmo momento.** Ambos usam:

- `App\Models\User` na conexão default
- Role `Master` via Spatie `whereHas('roles', ...)`
- `MasterRoleAccess::emailPrincipal()` / `resolverContaPrincipal()`

A aparente inconsistência veio da **linha do tempo**:

| Horário | Evento | user_id no log |
|---------|--------|----------------|
| 12:57:12 | `app:update-master` (ambiente **local**) | **1** |
| 12:57:54–57 | `php artisan test --filter=MasterRecoveryEmailTest` (ambiente **testing**) | — |
| 12:57:57 | `app:update-master` dentro do teste | **2** |
| Depois | `app:verify-master-email` / tinker | Nenhum usuário |

O teste `MasterRecoveryEmailTest` usa `RefreshDatabase`, que no MySQL executa:

```php
$this->artisan('migrate:fresh', ...);  // apaga TODAS as tabelas e recria schema
$this->beginDatabaseTransaction();     // dados de teste são revertidos ao final
```

O `phpunit.xml` **não** redireciona para SQLite:

```xml
<!-- <env name="DB_CONNECTION" value="sqlite"/> -->
<!-- <env name="DB_DATABASE" value=":memory:"/> -->
```

Portanto os testes rodaram no banco **`localiza_vip` de desenvolvimento**, não em banco isolado.

---

## 7. Motivo exato da falha de login

Fluxo em `Login::authenticate()` (`app/Livewire/Auth/Login.php`):

```php
$user = User::where('email', $email)->first();

if (! $user) {
    return ['erro' => 'E-mail ou senha inválidos.', 'motivo' => 'usuario_nao_encontrado'];
}
```

| Causa | Detalhe |
|-------|---------|
| **Causa primária (atual)** | Usuário com e-mail `modelismoaerohobby@gmail.com` **não existe** em `users` após `migrate:fresh` |
| **Mensagem exibida** | "E-mail ou senha inválidos" |
| **Motivo interno** | `usuario_nao_encontrado` |
| **Não é** | Senha errada, role ausente, cache simulado ou banco SQLite |

### Problema secundário (anterior à perda de dados)

Às 12:55:09 o login **autenticou** o usuário ID 1, mas falhou em `finalizarLogin()`:

```
Unknown column 'tentativas_login_falhas' in 'field list'
```

Isso indica que migrations de segurança não estavam aplicadas no schema naquele momento. Após `migrate:fresh` dos testes, o schema foi recriado (colunas possivelmente presentes), mas **os usuários foram perdidos**.

---

## 8. Logs de autenticação relevantes

| Timestamp | Evento |
|-----------|--------|
| 12:55:09 | Login ID 1 — erro ao salvar `tentativas_login_falhas` (migration pendente) |
| 12:55:34 | Sessão ativa — usuário ID 1 com role Master (login parcialmente funcionou) |
| 12:57:12 | `Conta Master atualizada via CLI` — user_id 1 |
| 12:57:57 | `Conta Master atualizada via CLI` — user_id 2, canal **testing** (PHPUnit) |

Não há cache de usuários nos comandos Artisan — leitura direta do MySQL.

---

## 9. Conta Master encontrada

| Pergunta | Resposta |
|----------|----------|
| Conta Master no banco agora? | **Não** |
| Conta existia antes? | **Sim** — ID 1, `modelismoaerohobby@gmail.com`, role Master |
| Foi removida ou perdeu role? | **Removida** (tabela `users` esvaziada por `migrate:fresh`) |
| Dados simulados? | **Não** — `app:update-master` gravou no MySQL real; testes apagaram depois |

---

## 10. Correção necessária (não aplicada neste diagnóstico)

### Restaurar acesso (dados)

1. Recriar conta Master no banco real:
   ```bash
   php artisan app:recover-master --force
   ```
   ou
   ```bash
   php artisan app:update-master --email="modelismoaerohobby@gmail.com" --password="SuaSenhaForte16+Caracteres!"
   ```
   (após `app:ensure-master` / seed manual se necessário)

2. Confirmar:
   ```bash
   php scripts/diagnose-db-connection.php
   php artisan app:verify-master-email
   ```

### Evitar recorrência (código/config — próximo passo)

1. Configurar `phpunit.xml` para banco de testes isolado:
   ```xml
   <env name="DB_CONNECTION" value="sqlite"/>
   <env name="DB_DATABASE" value=":memory:"/>
   ```
   ou MySQL separado: `localiza_vip_test`

2. **Não executar** `php artisan test` com `RefreshDatabase` contra o banco de desenvolvimento até isolar o ambiente.

3. Garantir migrations aplicadas: `php artisan migrate`

---

## Linha do tempo (causa raiz)

```
12:57:12  app:update-master → OK, user ID 1 atualizado no MySQL localiza_vip
12:57:27  php artisan test --filter=MasterRecoveryEmailTest
          └─ RefreshDatabase → migrate:fresh no MESMO banco localiza_vip
          └─ Apaga users, roles, model_has_roles e todo o restante
12:57:57  Testes passam (dados temporários em transação, depois revertidos)
~depois   app:verify-master-email → 0 contas Master
          tinker User::find(1) → null
          Login → usuario_nao_encontrado → "e-mail ou senha inválidos"
```

---

## Conclusão

| Item | Resultado |
|------|-----------|
| Banco utilizado | MySQL `localiza_vip` @ `127.0.0.1` |
| Divergência SQLite/MySQL no login | **Não** |
| Divergência entre comandos Artisan | **Não** (mesmo banco; estado mudou no tempo) |
| Motivo da falha | **Banco de desenvolvimento esvaziado por `RefreshDatabase` + `migrate:fresh` nos testes** |
| Conta Master atual | **Inexistente** |
| Ação urgente | Restaurar Master via CLI + isolar banco de testes |
