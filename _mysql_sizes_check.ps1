# Registra e compara tamanhos InnoDB — aborta apenas se .ibd ou ibdata1 mudarem.
param(
    [Parameter(Mandatory = $true)]
    [ValidateSet('register', 'compare')]
    [string]$Action,

    [string]$Phase = 'before',
    [string]$OutputFile = '',
    [string]$BeforeFile = '',
    [string]$AfterFile = '',
    [string]$AlertFile = '',
    [string]$DataDir = 'C:\xampp\mysql\data',
    [string]$LocalizaVipDir = 'C:\xampp\mysql\data\localiza_vip'
)

$ErrorActionPreference = 'Stop'

function Get-CriticalFiles {
    param([string]$Root, [string]$DbDir)

    $files = [ordered]@{}

    $ibdata1 = Join-Path $Root 'ibdata1'
    if (Test-Path -LiteralPath $ibdata1) {
        $files[$ibdata1] = 'ibdata1'
    }

    foreach ($name in @('ib_logfile0', 'ib_logfile1', 'ibtmp1')) {
        $path = Join-Path $Root $name
        if (Test-Path -LiteralPath $path) {
            $files[$path] = 'ib_log'
        }
    }

    Get-ChildItem -LiteralPath $Root -Filter 'aria_log*' -File -ErrorAction SilentlyContinue |
        Sort-Object Name |
        ForEach-Object { $files[$_.FullName] = 'aria_log' }

    if (Test-Path -LiteralPath $DbDir) {
        Get-ChildItem -LiteralPath $DbDir -Filter '*.ibd' -File | Sort-Object Name | ForEach-Object {
            $files[$_.FullName] = 'ibd'
        }
    }

    return $files
}

function Register-Sizes {
    param([string]$Path, [string]$PhaseName, [string]$Root, [string]$DbDir)

    $entries = @()
    $files = Get-CriticalFiles -Root $Root -DbDir $DbDir
    $recordedAt = Get-Date -Format 'o'

    foreach ($kv in $files.GetEnumerator()) {
        $item = Get-Item -LiteralPath $kv.Key
        $entries += [pscustomobject]@{
            arquivo  = $item.Name
            caminho  = $item.FullName
            tipo     = $kv.Value
            bytes    = $item.Length
            datahora = $recordedAt
            fase     = $PhaseName
        }
    }

    $dir = Split-Path -Parent $Path
    if ($dir -and -not (Test-Path -LiteralPath $dir)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }

    $entries | Export-Csv -LiteralPath $Path -NoTypeInformation -Encoding UTF8
    Write-Host "Registrados $($entries.Count) arquivos em $Path"

    return $entries.Count
}

function Test-AbortOnChange {
    param([string]$Type)

    return ($Type -eq 'ibd' -or $Type -eq 'ibdata1')
}

function Compare-Sizes {
    param([string]$BeforePath, [string]$AfterPath, [string]$AlertPath)

    if (-not (Test-Path -LiteralPath $BeforePath)) {
        throw "Arquivo BEFORE ausente: $BeforePath"
    }
    if (-not (Test-Path -LiteralPath $AfterPath)) {
        throw "Arquivo AFTER ausente: $AfterPath"
    }

    $before = Import-Csv -LiteralPath $BeforePath
    $after = Import-Csv -LiteralPath $AfterPath

    $beforeMap = @{}
    foreach ($row in $before) { $beforeMap[$row.caminho] = $row }

    $lines = @()
    $lines += '=== COMPARACAO DE TAMANHOS ==='
    $lines += 'Data: ' + (Get-Date -Format 'o')
    $lines += ''
    $lines += 'BEFORE: ' + $BeforePath
    $lines += 'AFTER:  ' + $AfterPath
    $lines += ''
    $lines += 'Regra de aborto: apenas .ibd de localiza_vip ou ibdata1'
    $lines += 'Somente informativo (nao aborta): ib_logfile0, ib_logfile1, ibtmp1, aria_log*'
    $lines += ''

    $abort = $false
    $ok = 0
    $infoChanges = 0
    $divergences = @()

    foreach ($row in $after) {
        $path = $row.caminho
        if (-not $beforeMap.ContainsKey($path)) {
            $msg = "[NOVO] $($row.arquivo) ($($row.tipo)) — nao existia no BEFORE"
            if (Test-AbortOnChange -Type $row.tipo) {
                $abort = $true
                $lines += $msg
                $divergences += $msg
            } else {
                $infoChanges++
                $lines += "[INFO] $msg"
            }
            continue
        }

        $b = [int64]$beforeMap[$path].bytes
        $a = [int64]$row.bytes

        if ($b -eq $a) {
            $ok++
            $lines += "[OK] $($row.arquivo) — $b bytes"
        } else {
            $delta = $a - $b
            $msg = "[ALTERADO] $($row.arquivo) ($($row.tipo)) — before: $b | after: $a | delta: $delta"
            if (Test-AbortOnChange -Type $row.tipo) {
                $abort = $true
                $lines += $msg
                $divergences += $msg
            } else {
                $infoChanges++
                $lines += "[INFO] $msg"
            }
        }
    }

    foreach ($path in $beforeMap.Keys) {
        if (-not ($after.caminho -contains $path)) {
            $row = $beforeMap[$path]
            $msg = "[AUSENTE] $($row.arquivo) ($($row.tipo)) — existia no BEFORE e sumiu no AFTER"
            if (Test-AbortOnChange -Type $row.tipo) {
                $abort = $true
                $lines += $msg
                $divergences += $msg
            } else {
                $infoChanges++
                $lines += "[INFO] $msg"
            }
        }
    }

    $lines += ''
    $lines += "Resumo: $ok inalterados | $infoChanges mudancas apenas informativas"
    $lines += "Aborto necessario: $(if ($abort) { 'SIM' } else { 'NAO' })"

    if ($abort) {
        $lines += ''
        $lines += '*** ALERTA — PROCEDIMENTO INTERROMPIDO ***'
        $lines += 'Motivo: tamanho de .ibd em localiza_vip ou de ibdata1 diferente do registro BEFORE.'
        $lines += 'MariaDB NAO sera iniciado pelo script.'
        $lines += ''
        $lines += '--- DIVERGENCIAS CRITICAS ---'
        foreach ($d in $divergences) { $lines += $d }
    } else {
        $lines += ''
        $lines += 'Comparacao OK — .ibd e ibdata1 inalterados.'
        if ($infoChanges -gt 0) {
            $lines += 'Mudancas informativas em ib_logfile/ibtmp1/aria_log foram registradas acima.'
        }
    }

    $dir = Split-Path -Parent $AlertPath
    if ($dir -and -not (Test-Path -LiteralPath $dir)) {
        New-Item -ItemType Directory -Path $dir -Force | Out-Null
    }

    $text = ($lines -join [Environment]::NewLine)
    Set-Content -LiteralPath $AlertPath -Value $text -Encoding UTF8
    Write-Host $text

    if ($abort) { exit 2 }
    exit 0
}

switch ($Action) {
    'register' {
        if (-not $OutputFile) { throw 'OutputFile obrigatorio para register' }
        $count = Register-Sizes -Path $OutputFile -PhaseName $Phase -Root $DataDir -DbDir $LocalizaVipDir
        if ($count -eq 0) { throw 'Nenhum arquivo registrado' }
        exit 0
    }
    'compare' {
        if (-not $BeforeFile -or -not $AfterFile -or -not $AlertFile) {
            throw 'BeforeFile, AfterFile e AlertFile obrigatorios para compare'
        }
        Compare-Sizes -BeforePath $BeforeFile -AfterPath $AfterFile -AlertPath $AlertFile
    }
}
