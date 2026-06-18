# Relatório — Possibilidade de recuperação de dados

**Data:** 2026-06-14  
**Escopo:** Somente verificação — nenhum arquivo foi restaurado ou alterado.

---

## Resumo executivo

**Não foram encontrados backups SQL utilizáveis** nos diretórios oficiais do projeto nem nos caminhos preparados em `C:\xampp`. O diretório `storage/backups` existe mas está **vazio**. Scripts de backup (`fase1_backup_mysql.ps1`, `restaurar_localiza_completo.ps1`) foram preparados, porém o relatório interno confirma que **nenhum dump foi gerado** (`RELATORIO_RESTAURACAO_STATUS.txt`).

A recuperação via backup automático do Laravel **não ocorreu**: a tabela `backup_registros` só foi criada em 13/06/2026 e os logs mostram erros ao acessar a tela de backup antes disso — sem registro de backup concluído.

---

## 1. Diretórios verificados

| Caminho | Existe? | Conteúdo |
|---------|---------|----------|
| `storage/backups/` | Sim | Apenas `.gitignore` — **nenhum arquivo `.sql`** |
| `backups/` (raiz) | **Não** | Diretório inexistente |
| `database/backups/` | **Não** | Diretório inexistente |
| `config('backup.path')` | → `storage/backups` | Mesmo diretório acima |

### Padrão de nome dos backups do sistema

Definido em `BackupService.php`:

```
localiza_vip_YYYY-MM-DD_HHMMSS.sql
```

Exemplo: `localiza_vip_2026-06-14_020000.sql`

---

## 2. Arquivos de backup encontrados no projeto

| Nome | Tamanho | Data de criação |
|------|---------|-----------------|
| *(nenhum)* | — | — |

### Arquivos `.sql` no repositório (não são backup de dados)

| Arquivo | Observação |
|---------|------------|
| `vendor/maximebf/debugbar/.../pdo_storage_schema.sql` | Schema Debugbar |
| `vendor/laravel/sail/.../create-testing-database.sql` | Sail/testing |

---

## 3. Dumps SQL recentes — busca ampliada

| Local pesquisado | Resultado |
|------------------|-----------|
| `c:\Users\FERNANDO\Desktop\localiza_vip\` | 0 dumps de dados |
| `c:\Users\FERNANDO\Desktop\` | 0 arquivos `localiza_vip*.sql` |
| `c:\Users\FERNANDO\Desktop\LOCALIZA_BACKUP_FALLBACK\` | Pasta **não existe** |
| `c:\Users\FERNANDO\OneDrive\` | 0 arquivos `.sql` |
| `C:\xampp\backup_sql_*.sql` | **Não encontrado** |
| `C:\xampp\backup_data_*` | **Não encontrado** |
| `C:\xampp\RELATORIO_RESTAURACAO_*.txt` | **Não encontrado** |
| `C:\xampp\fase1_backup_*.log` | **Não encontrado** |

**Conclusão:** Não há dump SQL recente disponível nos caminhos conhecidos.

---

## 4. Histórico do sistema de backup Laravel

| Item | Situação |
|------|----------|
| Migration `backup_registros` | Criada em 13/06/2026 |
| Tela de backup em `/configuracao` | Erros em 13/06 — tabela ainda não existia |
| `backup:run --auto` (agendado 02:00) | Sem evidência de execução bem-sucedida nos logs |
| `BackupTest` (PHPUnit) | Pode gerar `.sql` temporários em `storage/backups`, mas usa `RefreshDatabase` + limpeza — **não preserva backups de produção** |

### Escopo do backup PHP (quando mysqldump indisponível)

Tabelas em `config/backup.php`:

- `permissions`, `roles`, `role_has_permissions`
- `configuracoes`, `modulos`, `planos`
- `users`, `model_has_roles`, `model_has_permissions`

**Não inclui:** `pedidos`, `historico_consultas`, `historico_transferencias`, `notificacoes_globais`, etc.

Com `mysqldump`, o backup seria o banco completo — mas nenhum arquivo desse tipo foi localizado.

---

## 5. Último backup encontrado

| Campo | Valor |
|-------|-------|
| **Último backup SQL no projeto** | **Nenhum** |
| **Último backup em `C:\xampp`** | **Nenhum** (`backup_sql_*` / `backup_data_*` ausentes) |
| **Última tentativa documentada** | Scripts preparados em 13/06/2026 — **não executados com sucesso** (`RELATORIO_RESTAURACAO_STATUS.txt`, linha 33) |

---

## 6. Quantidades aproximadas (usuários, clientes, pedidos)

**Não é possível inferir a partir de backups** — não há arquivo SQL para analisar.

| Métrica | Via backup | Observação |
|---------|------------|------------|
| **Usuários** | Indisponível | Sem dump; banco atual esvaziado por `migrate:fresh` (testes) |
| **Clientes** | Indisponível | Clientes são `users` com role `Cliente` — sem backup |
| **Pedidos** | Indisponível | Tabela `pedidos` nem entra no backup PHP |

### Referências indiretas (não são backup)

- Logs de 14/06 mostram **user ID 1** ativo com role Master antes da perda de dados.
- `C:\xampp\mysql\data\localiza_vip\` contém apenas arquivos `.frm` (estrutura); **sem `users.ibd`** — dados InnoDB ausentes ou em tablespace compartilhado vazio após `migrate:fresh`.
- Banco legado `localiza` em `C:\xampp\mysql\data\localiza\` tem mais tabelas (incl. `pedidos.frm`), mas **não constitui backup** e não foi validado neste relatório.

---

## 7. Possíveis vias de recuperação (informação apenas — não executadas)

| Via | Viabilidade | Risco |
|-----|-------------|-------|
| Restaurar `.sql` de `storage/backups` | **Inviável** — pasta vazia | — |
| Restaurar `C:\xampp\backup_sql_*.sql` | **Inviável** — arquivos não existem | — |
| `app:recover-master` | Recria **apenas** conta Master | Não recupera clientes/pedidos |
| Backup físico `mysql_corrompido` | **Indisponível** — pasta removida/integrada | — |
| Google Drive / OneDrive | **Não localizado** | — |
| Recuperação forense `ibdata1` | Teórica, complexa | Alto risco, fora do escopo |

---

## 8. Recomendações (para quando autorizar ações)

1. **Imediato:** Executar manualmente `fase1_backup_mysql.ps1` ou `mysqldump` **antes** de qualquer outra alteração — para preservar o estado atual (mesmo que vazio).
2. **Restaurar acesso Master:** `php artisan app:recover-master --force` (não recupera dados históricos).
3. **Buscar backups externos:** pen drives, e-mail, hospedagem, phpMyAdmin export anterior, snapshots de VM.
4. **Isolar testes:** configurar `phpunit.xml` com SQLite `:memory:` para evitar novo `migrate:fresh` no banco de desenvolvimento.
5. **Após recuperação:** gerar primeiro backup real via `php artisan backup:run` ou painel Configuração → Backup.

---

## Conclusão

| Pergunta | Resposta |
|----------|----------|
| Existe backup recuperável no projeto? | **Não** |
| Existe dump SQL recente? | **Não** |
| Último backup encontrado | **Nenhum** |
| Usuários / clientes / pedidos no backup | **Não mensurável** — sem arquivo fonte |
| Restauração recomendada agora? | **Não** — aguardar localizar fonte de dados ou aceitar recriação da conta Master |

Nenhum dado foi restaurado ou modificado durante esta verificação.
