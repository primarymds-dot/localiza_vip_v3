# EXECUCAO TOTAL - Cursor + Localiza VIP
# Duplo clique: EXECUTAR_RESTAURACAO_TOTAL.vbs (eleva como Admin)
# Ou: powershell -ExecutionPolicy Bypass -File EXECUTAR_RESTAURACAO_TOTAL.ps1

$ErrorActionPreference = "Continue"
$root = "C:\Users\FERNANDO\Desktop\localiza_vip"
$ts = Get-Date -Format "yyyyMMdd_HHmmss"
$statusFile = "$root\RESTAURACAO_STATUS.json"
$log = "C:\xampp\EXECUCAO_TOTAL_$ts.log"

function Write-Status($phase, $ok, $detail) {
    $obj = @{
        timestamp = (Get-Date -Format o)
        phase     = $phase
        success   = $ok
        detail    = $detail
    }
    if (Test-Path $statusFile) {
        $all = Get-Content $statusFile -Raw | ConvertFrom-Json
        if ($all -isnot [array]) { $all = @($all) }
        $all += $obj
        $all | ConvertTo-Json -Depth 5 | Set-Content $statusFile -Encoding UTF8
    } else {
        @($obj) | ConvertTo-Json -Depth 5 | Set-Content $statusFile -Encoding UTF8
    }
}

Start-Transcript -Path $log -Force
Write-Host "=== EXECUCAO TOTAL $ts ===" -ForegroundColor Cyan

# FASE A: Corrigir Cursor (Defender + testes locais)
Write-Host "`n[FASE A] Correcao Cursor Agent" -ForegroundColor Cyan
& "$root\corrigir_cursor_agent.ps1"
$cmdOut = cmd /c echo TESTE 2>&1
$psOut  = powershell -NoProfile -Command "Write-Host TESTE" 2>&1
Write-Status "cursor_terminal_cmd" ($cmdOut -match "TESTE") "$cmdOut"
Write-Status "cursor_terminal_ps"  ($psOut -match "TESTE")  "$psOut"

# FASE B: Restauracao Localiza completa
Write-Host "`n[FASE B] Restauracao Localiza VIP" -ForegroundColor Cyan
& "$root\restaurar_localiza_completo.ps1"
$restExit = $LASTEXITCODE

# FASE C: Marker final
$final = @{
    completed_at = (Get-Date -Format o)
    log          = $log
    restauracao_exit_code = $restExit
    cmd_test     = "$cmdOut"
    ps_test      = "$psOut"
    relatorio    = (Get-ChildItem "C:\xampp\RELATORIO_RESTAURACAO_*.txt" -ErrorAction SilentlyContinue | Sort-Object LastWriteTime -Descending | Select-Object -First 1).FullName
}
$final | ConvertTo-Json | Set-Content "$root\RESTAURACAO_CONCLUIDA.json" -Encoding UTF8
Write-Status "final" ($restExit -eq 0 -or $null -eq $restExit) "Ver RESTAURACAO_CONCLUIDA.json"

Stop-Transcript
Write-Host "`nConcluido. Log: $log" -ForegroundColor Green
Write-Host "Status: $root\RESTAURACAO_CONCLUIDA.json" -ForegroundColor Green
if ($Host.Name -eq "ConsoleHost") { Read-Host "Pressione Enter para fechar" }
