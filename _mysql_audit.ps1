$ErrorActionPreference = 'SilentlyContinue'
function List-Dir($path) {
    Write-Output "=== $path ==="
    if (-not (Test-Path $path)) { Write-Output "(NAO EXISTE)"; return }
    Get-ChildItem -LiteralPath $path -Force | Sort-Object Name | ForEach-Object {
        if ($_.PSIsContainer) {
            $count = (Get-ChildItem -LiteralPath $_.FullName -Recurse -Force -File | Measure-Object).Count
            Write-Output ("[DIR]  {0,-50} {1,12} arquivos" -f $_.Name, $count)
        } else {
            Write-Output ("[FILE] {0,-50} {1,15} bytes  {2}" -f $_.Name, $_.Length, $_.LastWriteTime.ToString('yyyy-MM-dd HH:mm:ss'))
        }
    }
    Write-Output ""
}
function Check-File($path) {
    if (Test-Path -LiteralPath $path) {
        $f = Get-Item -LiteralPath $path -Force
        Write-Output ("EXISTE  {0,-30} {1,15} bytes  {2}" -f $f.Name, $f.Length, $f.FullName)
    } else {
        Write-Output ("AUSENTE {0}" -f (Split-Path $path -Leaf))
    }
}
$data = 'C:\xampp\mysql\data'
List-Dir $data
List-Dir "$data\localiza_vip"
List-Dir "$data\mysql"
List-Dir 'C:\xampp\mysql\backup'
Write-Output "=== ARQUIVOS CRITICOS ==="
@('ibdata1','ibtmp1','ib_logfile0','ib_logfile1','aria_log_control','aria_log.00000001') | ForEach-Object {
    Check-File (Join-Path $data $_)
}
