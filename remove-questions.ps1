$ErrorActionPreference = 'Stop'
$p = Join-Path (Get-Location) 'resources/js/front/catalog/product-details.js'
if (!(Test-Path -LiteralPath $p)) { throw 'Run this from the accessories_store project root.' }
$s = [IO.File]::ReadAllText($p)
$marker = "    const key = 'dk-product-questions-' + root.dataset.id;"
$i = $s.IndexOf($marker, [StringComparison]::Ordinal)
if ($i -ge 0) {
    $tail = $s.Substring($i)
    if ($tail -notmatch 'function readQuestions\(' -or $tail -notmatch 'data-question-form' -or $tail -notmatch '(?s)render\(\);\s*\}\)\(\);\s*$') { throw 'Unexpected question code. No file changed.' }
    $end = $s.LastIndexOf('})();')
    if ($end -le $i) { throw 'Unexpected script structure. No file changed.' }
    $new = $s.Substring(0,$i) + $s.Substring($end)
    [IO.File]::WriteAllText($p, $new, (New-Object System.Text.UTF8Encoding($false)))
    Write-Host 'Removed legacy question JavaScript.'
} elseif ($s.Contains('dk-product-questions-')) { throw 'Question code differs from expected version. No file changed.' }
else { Write-Host 'Question JavaScript already absent.' }
