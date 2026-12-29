param(
    [switch]$DryRun,
    [switch]$SkipBuild
)

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$distDir = Join-Path $root 'dist'
$zipPath = Join-Path $distDir 'bangla-mail-release.zip'
$stageDir = Join-Path ([System.IO.Path]::GetTempPath()) ("bangla-mail-stage-" + [Guid]::NewGuid().ToString('N'))

Write-Host "Project root: $root"

if (-not $SkipBuild) {
    Write-Host "Running npm run build..."
    Push-Location $root
    try {
        npm run build
        if ($LASTEXITCODE -ne 0) {
            throw "npm run build failed with exit code $LASTEXITCODE"
        }
    } finally {
        Pop-Location
    }
} else {
    Write-Host "Skipping npm run build (-SkipBuild)."
}

$manifest = Join-Path $root 'public\build\manifest.json'
if (-not (Test-Path $manifest)) {
    throw "Missing $manifest. Run npm run build first."
}

$excludeDirs = @(
    '.git',
    'node_modules',
    'tests',
    'dist',
    (Join-Path $root 'public\cache\img'),
    (Join-Path $root 'storage\app\public\media'),
    (Join-Path $root 'storage\logs'),
    (Join-Path $root 'storage\framework\cache'),
    (Join-Path $root 'storage\framework\sessions'),
    (Join-Path $root 'storage\framework\views')
)

$excludeFiles = @(
    '.env',
    '.env.backup',
    '.env.production',
    '.phpunit.result.cache',
    'database.sqlite',
    'hot'
)

Write-Host "Excluded directories:"
$excludeDirs | ForEach-Object { Write-Host "  - $_" }
Write-Host "Excluded files:"
$excludeFiles | ForEach-Object { Write-Host "  - $_" }
Write-Host "Target archive: $zipPath"

if ($DryRun) {
    Write-Host "DRY RUN complete. No archive was created."
    exit 0
}

New-Item -ItemType Directory -Force -Path $distDir, $stageDir | Out-Null

try {
    $roboArgs = @(
        $root,
        $stageDir,
        '/E',
        '/XD'
    ) + $excludeDirs + @('/XF') + $excludeFiles + @('/NFL', '/NDL', '/NJH', '/NJS')

    & robocopy @roboArgs | Out-Null
    $rc = $LASTEXITCODE
    if ($rc -ge 8) {
        throw "robocopy failed with exit code $rc"
    }

    # Recreate empty writable runtime directories
    @(
        'public\cache\img',
        'storage\app\public\media',
        'storage\logs',
        'storage\framework\cache\data',
        'storage\framework\sessions',
        'storage\framework\views'
    ) | ForEach-Object {
        $d = Join-Path $stageDir $_
        New-Item -ItemType Directory -Force -Path $d | Out-Null
        Set-Content -Path (Join-Path $d '.gitkeep') -Value '' -NoNewline
    }

    if (Test-Path $zipPath) {
        Remove-Item -Force $zipPath
    }

    Compress-Archive -Path (Join-Path $stageDir '*') -DestinationPath $zipPath -CompressionLevel Optimal
    $sizeMb = [Math]::Round((Get-Item $zipPath).Length / 1MB, 2)
    Write-Host "Release bundle created: $zipPath ($sizeMb MB)"
} finally {
    if (Test-Path $stageDir) {
        Remove-Item -Recurse -Force $stageDir
    }
}
