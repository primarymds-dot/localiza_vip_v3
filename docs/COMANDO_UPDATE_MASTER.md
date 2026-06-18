# Comando `app:update-master`

Atualização segura da conta Master via terminal, para recuperação de acesso quando o painel não está disponível.

## 1. Nome do comando

```bash
php artisan app:update-master
```

## 2. Arquivo implementado

`app/Console/Commands/UpdateMasterAccessCommand.php`

## 3. Exemplo de uso (e-mail e senha)

```bash
php artisan app:update-master --email="masterviprecuperation@gmail.com" --password="v9IS40K5$31wl+}3"
```

No PowerShell, use aspas duplas na senha para preservar caracteres especiais.

## 4. Redefinir apenas o e-mail

```bash
php artisan app:update-master --email="novo-email@dominio.com"
```

Com mais de uma conta Master:

```bash
php artisan app:update-master --current-email="antigo@dominio.com" --email="novo@dominio.com"
```

## 5. Redefinir apenas a senha

```bash
php artisan app:update-master --password="SuaSenhaForteCom16+Caracteres!"
```

Com identificação explícita:

```bash
php artisan app:update-master --current-email="master@gmail.com" --password="SuaSenhaForteCom16+Caracteres!"
```
