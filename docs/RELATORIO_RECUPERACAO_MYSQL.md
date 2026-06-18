# Relatório — Recuperação MySQL XAMPP (Aria)

**Data:** 2026-06-15  
**Projeto:** Localiza VIP  
**Erro Laravel:** `SQLSTATE[HY000] [2002]` — conexão recusada (MySQL não inicia)  
**Erro MySQL:** Aria recovery failed / `mysql.plugin` / Aborting

---

## 1. Diagnóstico

### Instalação
| Item | Valor |
|------|--------|
| XAMPP | `C:\xampp` |
| MariaDB | 10.4.32 (via log `mysql_error.log`) |
| Data dir | `C:\xampp\mysql\data` |
| Backup XAMPP | `C:\xampp\mysql\backup` |
| Laravel `.env` | `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=localiza_vip`, `DB_USERNAME=root`, `DB_PASSWORD=` (vazio) — **correto para XAMPP padrão** |

### Causa provável da corrupção
No log (`mysql_error.log`, **2026-06-15 12:25:45**):

```
Cannot find checkpoint record at LSN (1,0x5cb6)
Aria recovery failed. Please run aria_chk -r on all Aria tables and delete all aria_log.######## files
Could not open mysql.plugin table
Failed to initialize plugins.
Aborting
```

**Interpretação:**
- O motor **Aria** (tabelas de sistema em `mysql\`, ex.: `plugin`) ficou com logs inconsistentes.
- Possíveis gatilhos: desligamento abrupto do PC/XAMPP, `mysqld` encerrado à força, ou queda de energia.
- O MySQL **aborta antes da porta 3306** → Laravel recebe “conexão recusada”.
- **`localiza_vip`** usa principalmente **InnoDB**; a falha atual é nas tabelas de sistema Aria.

---

## 2. Procedimento criado

| Arquivo | Função |
|---------|--------|
| `RECUPERAR_MYSQL.cmd` | Atalho com backup + reparo |
| `scripts/recuperar-mysql-aria.ps1` | Script PowerShell completo |
| `docs/RELATORIO_RECUPERACAO_MYSQL.md` | Este relatório |

### Passos do script
1. Parar `mysqld`
2. Backup completo → `C:\xampp\mysql\data_backup_YYYYMMDD_HHMMSS\`
3. Remover `aria_log.*` numerados
4. `aria_chk -r` em `mysql\*.MAI`
5. Restaurar `mysql\backup\mysql\` → `mysql\data\mysql\` (com cópia de segurança)
6. Restaurar `ibdata1`, `ib_logfile*`, `aria_log_control` do backup se existirem
7. **Preservar** `localiza_vip` e `localiza`
8. Iniciar MySQL e validar Laravel

---

## 3. Executar localmente

1. XAMPP → **Stop** no MySQL  
2. Execute `RECUPERAR_MYSQL.cmd`  
3. `php artisan serve`

Log: `storage\logs\recuperacao-mysql-*.log`

---

## 4. Limitação

O agente Cursor não executou comandos no Windows nesta sessão. Rode o script no seu PC.
