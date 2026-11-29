param(
    [string]$ApacheDocumentRoot = 'C:\Bitnami\wampstack-8.1.9-0\apache2\htdocs',
    [string]$AppDirectoryName = 'libora'
)
$ErrorActionPreference = 'Stop'
$projectRoot = Split-Path -Parent $PSScriptRoot
if ($AppDirectoryName -notmatch '^[a-zA-Z0-9_-]+$') { throw 'Use a simple app directory name.' }
$documentRoot = [System.IO.Path]::GetFullPath($ApacheDocumentRoot)
$target = [System.IO.Path]::GetFullPath((Join-Path $documentRoot $AppDirectoryName))
if (-not $target.StartsWith($documentRoot + [System.IO.Path]::DirectorySeparatorChar, [StringComparison]::OrdinalIgnoreCase)) { throw 'Destination must be inside the Apache document root.' }
if (-not (Test-Path -LiteralPath $documentRoot -PathType Container)) { throw 'Apache document root not found.' }
# The marker prevents this script from overwriting an unrelated application.
$marker = Join-Path $target '.libora-local-deployment'
if ((Test-Path -LiteralPath $target) -and -not (Test-Path -LiteralPath $marker)) { throw 'Destination already exists and is not a Libora deployment.' }
New-Item -ItemType Directory -Force -Path $target | Out-Null
Set-Content -LiteralPath $marker -Value 'Libora public entry points only.' -Encoding ascii
$publicRoot = (Join-Path $projectRoot 'public').Replace('\', '/').Replace("'", "\'")
foreach ($entry in @('index.php', 'api.php')) {
    # PHP resolves __DIR__ in the original source, keeping server code and config
    # outside Apache. Deploy contains only these wrappers and public assets.
    Set-Content -LiteralPath (Join-Path $target $entry) -Value ("<?php require '" + $publicRoot + '/' + $entry + "';") -Encoding ascii
}
Copy-Item -LiteralPath (Join-Path $projectRoot 'public\assets') -Destination $target -Recurse -Force
Write-Output ('Libora available at http://127.0.0.1/' + $AppDirectoryName + '/')
