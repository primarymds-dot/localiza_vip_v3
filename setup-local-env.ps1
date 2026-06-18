$envPath = Join-Path $PSScriptRoot '.env'
if (-not (Test-Path $envPath)) {
    Copy-Item (Join-Path $PSScriptRoot '.env.example') $envPath
}

$content = Get-Content $envPath -Raw

function Set-EnvValue {
    param([string]$Key, [string]$Value)
    $pattern = "(?m)^$Key=.*$"
    $line = "$Key=$Value"
    if ($content -match $pattern) {
        $script:content = $content -replace $pattern, $line
    } else {
        $script:content += "`r`n$line"
    }
}

Set-EnvValue 'APP_NAME' '"Localiza VIP"'
Set-EnvValue 'APP_ENV' 'local'
Set-EnvValue 'APP_DEBUG' 'true'
Set-EnvValue 'APP_URL' 'http://127.0.0.1:8000'
Set-EnvValue 'DB_CONNECTION' 'mysql'
Set-EnvValue 'DB_HOST' '127.0.0.1'
Set-EnvValue 'DB_PORT' '3306'
Set-EnvValue 'DB_DATABASE' 'localiza_vip'
Set-EnvValue 'DB_USERNAME' 'root'
Set-EnvValue 'DB_PASSWORD' ''
Set-EnvValue 'MAIL_MAILER' 'log'
Set-EnvValue 'FILESYSTEM_DISK' 'public'
Set-EnvValue 'TURNSTILE_SITE_KEY' '""'
Set-EnvValue 'TURNSTILE_SECRET_KEY' '""'

Set-Content -Path $envPath -Value $content -Encoding UTF8
Write-Host '.env configurado para desenvolvimento local.'
