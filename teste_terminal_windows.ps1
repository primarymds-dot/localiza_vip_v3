# Teste local do Windows (fora do Agent Cursor)
# Executar: powershell -ExecutionPolicy Bypass -File teste_terminal_windows.ps1

Write-Host "=== TESTE PowerShell ==="
Write-Host "TESTE"
Write-Host "PSVersion:" $PSVersionTable.PSVersion
Write-Host "COMSPEC:" $env:COMSPEC
Get-Command cmd, powershell -ErrorAction SilentlyContinue | Format-Table Name, Source

$marker = "C:\Users\FERNANDO\Desktop\localiza_vip\terminal_ok.marker"
"OK $(Get-Date -Format o)" | Set-Content $marker
Write-Host "Marker criado: $marker"
