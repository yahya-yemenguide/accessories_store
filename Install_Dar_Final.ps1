param([Parameter(Mandatory=$true)][string]$ProjectRoot)
$ErrorActionPreference = 'Stop'
$ProjectRoot = (Resolve-Path -LiteralPath $ProjectRoot).Path
if (!(Test-Path -LiteralPath (Join-Path $ProjectRoot 'artisan') -PathType Leaf) -or !(Test-Path -LiteralPath (Join-Path $ProjectRoot 'composer.json') -PathType Leaf)) {
    throw 'Select the Laravel project root (the folder containing artisan and composer.json).'
}
function File-Hash([string]$path) {
    $sha = [Security.Cryptography.SHA256]::Create()
    try {
        $normalized = [IO.File]::ReadAllText($path).Replace("`r`n","`n").Replace("`r","`n")
        return ([BitConverter]::ToString($sha.ComputeHash([Text.Encoding]::UTF8.GetBytes($normalized)))).Replace('-','').ToLowerInvariant()
    } finally { $sha.Dispose() }
}
$manifest = Get-Content -LiteralPath (Join-Path $PSScriptRoot 'patch_manifest.json') -Raw -Encoding UTF8 | ConvertFrom-Json
$pending = @()
$conflicts = @()
foreach ($entry in $manifest.files) {
    if ($entry.path -notmatch '^(app/|resources/|tests/|\.github/)[A-Za-z0-9_./-]+$' -or $entry.path -match '(?:^|/)\.\.(?:/|$)') { throw 'Unsafe patch path.' }
    $dest = Join-Path $ProjectRoot $entry.path
    $source = Join-Path $PSScriptRoot $entry.path
    if ($entry.new -and (!(Test-Path -LiteralPath $source -PathType Leaf) -or ((File-Hash $source) -ne $entry.new))) { throw "Patch file is missing or damaged: $($entry.path)" }
    if (Test-Path -LiteralPath $dest -PathType Leaf) {
        $actual = File-Hash $dest
        if ($entry.new -and $actual -eq $entry.new) { continue }
        if (!$entry.old -or $actual -ne $entry.old) { $conflicts += $entry.path; continue }
    } elseif (Test-Path -LiteralPath $dest) {
        $conflicts += $entry.path; continue
    } elseif (!$entry.new) { continue }
    elseif ($entry.old) {
        $conflicts += $entry.path; continue
    }
    $pending += $entry
}
if ($conflicts.Count -gt 0) {
    $conflicts | ForEach-Object { Write-Host "Conflict: $_" -ForegroundColor Yellow }
    throw 'Local project files differ from the reviewed GitHub version. No files were changed. Send the conflict list to Manar/your developer.'
}
if ($pending.Count -eq 0) { Write-Host 'Already installed. No changes needed.'; exit 0 }
$backup = Join-Path (Split-Path -Parent $ProjectRoot) ('Dar_AlKurdi_Before_Update_' + (Get-Date -Format 'yyyyMMdd_HHmmss') + '_' + [Guid]::NewGuid().ToString('N').Substring(0,6))
New-Item -ItemType Directory -Path $backup | Out-Null
foreach ($entry in $pending) {
    $dest = Join-Path $ProjectRoot $entry.path
    if (Test-Path -LiteralPath $dest -PathType Leaf) {
        $copy = Join-Path $backup $entry.path
        New-Item -ItemType Directory -Path (Split-Path -Parent $copy) -Force | Out-Null
        Copy-Item -LiteralPath $dest -Destination $copy
    }
}
$changed = @()
try {
    foreach ($entry in $pending) {
        $dest = Join-Path $ProjectRoot $entry.path
        $changed += $entry
        if ($entry.new) {
            New-Item -ItemType Directory -Path (Split-Path -Parent $dest) -Force | Out-Null
            Copy-Item -LiteralPath (Join-Path $PSScriptRoot $entry.path) -Destination $dest -Force
            if ((File-Hash $dest) -ne $entry.new) { throw "Copy verification failed: $($entry.path)" }
        } else { Remove-Item -LiteralPath $dest -Force }
    }
} catch {
    foreach ($entry in $changed) {
        $dest = Join-Path $ProjectRoot $entry.path
        $saved = Join-Path $backup $entry.path
        if (Test-Path -LiteralPath $saved -PathType Leaf) { Copy-Item -LiteralPath $saved -Destination $dest -Force }
        elseif (Test-Path -LiteralPath $dest -PathType Leaf) { Remove-Item -LiteralPath $dest -Force }
    }
    throw
}
Write-Host "Installed $($pending.Count) changes. Backup: $backup" -ForegroundColor Green
Write-Host 'Next: run php artisan optimize:clear and php artisan view:cache in the project root.'
