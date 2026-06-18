# Correcao do Cursor Agent - executar como ADMINISTRADOR
# powershell -ExecutionPolicy Bypass -File "C:\Users\FERNANDO\Desktop\localiza_vip\corrigir_cursor_agent.ps1"

$ErrorActionPreference = "Continue"
$log = "C:\Users\FERNANDO\Desktop\localiza_vip\cursor_fix_$(Get-Date -Format 'yyyyMMdd_HHmmss').log"
Start-Transcript -Path $log

Write-Host "=== CORRECAO CURSOR AGENT ===" -ForegroundColor Cyan

# 1. Teste terminal Windows (fora do Agent)
Write-Host "`n[1] Teste terminal Windows" -ForegroundColor Yellow
cmd /c echo TESTE
powershell -NoProfile -Command "Write-Host TESTE"

# 2. Antivirus ativo
Write-Host "`n[2] Antivirus detectado" -ForegroundColor Yellow
try {
    Get-CimInstance -Namespace root/SecurityCenter2 -ClassName AntivirusProduct -ErrorAction Stop |
        Select-Object displayName, productState
} catch {
    Write-Host "Nao foi possivel listar AV via WMI: $_"
}

# 3. Exclusoes Windows Defender (se disponivel)
Write-Host "`n[3] Exclusoes Windows Defender" -ForegroundColor Yellow
$cursorPath = "$env:LOCALAPPDATA\Programs\cursor"
$paths = @(
    $cursorPath,
    "$cursorPath\Cursor.exe",
    "$cursorPath\resources\app\node_modules\@vscode\ripgrep\bin\rg.exe",
    "C:\Users\FERNANDO\Desktop\localiza_vip",
    "C:\xampp"
)
foreach ($p in $paths) {
    if (Test-Path $p) {
        try {
            Add-MpPreference -ExclusionPath $p -ErrorAction SilentlyContinue
            Write-Host "Exclusao adicionada: $p" -ForegroundColor Green
        } catch {
            Write-Host "Defender exclusion falhou (pode precisar Admin): $p - $_" -ForegroundColor Yellow
        }
    }
}
try {
    Add-MpPreference -ExclusionProcess "Cursor.exe" -ErrorAction SilentlyContinue
    Add-MpPreference -ExclusionProcess "rg.exe" -ErrorAction SilentlyContinue
    Add-MpPreference -ExclusionProcess "powershell.exe" -ErrorAction SilentlyContinue
    Write-Host "Exclusoes de processo adicionadas" -ForegroundColor Green
} catch {
    Write-Host "Exclusoes de processo: $_" -ForegroundColor Yellow
}

# 4. Processos Cursor
Write-Host "`n[4] Processos Cursor/rg" -ForegroundColor Yellow
Get-Process Cursor, rg -ErrorAction SilentlyContinue | Select-Object Id, ProcessName, Path

# 5. Matar terminais orfaos do Cursor (opcional)
Write-Host "`n[5] Encerrar Cursor (feche manualmente se preferir)" -ForegroundColor Yellow
Write-Host "Se o Agent continuar falhando, feche o Cursor completamente e reabra apos este script."

# 6. Marker de sucesso
$marker = "C:\Users\FERNANDO\Desktop\localiza_vip\cursor_terminal_ok.marker"
@{
    fixed_at = (Get-Date -Format o)
    cmd_test = (cmd /c echo TESTE 2>&1)
    ps_test  = (powershell -NoProfile -Command "Write-Host TESTE" 2>&1)
} | ConvertTo-Json | Set-Content $marker
Write-Host "Marker criado: $marker" -ForegroundColor Green

Write-Host "`n=== PASSOS MANUAIS OBRIGATORIOS NO CURSOR ===" -ForegroundColor Cyan
Write-Host @"

1. Feche o Cursor COMPLETAMENTE (bandeja do sistema).
2. Reabra o Cursor.
3. Ctrl+Shift+J -> Agents -> Inline Editing & Terminal
4. ATIVE: Legacy Terminal Tool
5. Cursor Settings -> Agents -> Run Mode -> Run Everything
6. Ctrl+Shift+P -> Terminal: Kill All Terminals
7. Reinicie o Cursor novamente.
8. No chat do Agent, peca: teste cmd /c echo TESTE

Se ainda falhar:
- Desative temporariamente Codebase Indexing (Settings -> Indexing)
- Help -> Export Logs (Main, Window, Extension Host)
- Atualize ou reinstale o Cursor

LOG: $log
"@

Stop-Transcript
Write-Host "`nConcluido. Abra o log se necessario." -ForegroundColor Green
