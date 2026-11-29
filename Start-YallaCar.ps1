# Local XAMPP launcher. It does not migrate, seed, delete, or reset any database.
param([string]$PreviousProject = '')
$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$envPath = Join-Path $PSScriptRoot '.env'
if (!(Test-Path -LiteralPath $envPath)) { Copy-Item .env.example .env }
$config = Get-Content -LiteralPath $envPath -Raw
if ($config -notmatch '(?m)^APP_KEY=\S+') {
    if (!$PreviousProject) {
        $candidates = @((Join-Path $env:USERPROFILE 'Desktop\Yalla-Car2'), (Join-Path $env:USERPROFILE 'Desktop\Yalla-Car'))
        $PreviousProject = $candidates | Where-Object { (Test-Path -LiteralPath (Join-Path $_ '.env')) -and ((Resolve-Path $_).Path -ne $PSScriptRoot) } | Select-Object -First 1
    }
    if (!$PreviousProject) { throw 'Existing .env not found. Run again with -PreviousProject "C:\path\to\old\project". Do not generate a new key for the existing database.' }
    $oldConfig = Get-Content -LiteralPath (Join-Path $PreviousProject '.env') -Raw
    $key = [regex]::Match($oldConfig, '(?m)^APP_KEY=([^\r\n]+)').Groups[1].Value
    if (!$key.Trim()) { throw 'Previous APP_KEY is missing. Existing encrypted data requires the original key.' }
    # Preserve existing key privately, plus existing DB connection and optional Stripe TEST credentials.
    foreach ($name in @('APP_KEY','DB_HOST','DB_PORT','DB_DATABASE','DB_USERNAME','DB_PASSWORD','STRIPE_KEY','STRIPE_SECRET','STRIPE_WEBHOOK_SECRET','STRIPE_TEST_CURRENCY','STRIPE_TEST_USD_RATE_MICROS')) {
        $match = [regex]::Match($oldConfig, '(?m)^'+$name+'=([^\r\n]*)')
        if ($match.Success) {
            if (($name -eq 'STRIPE_SECRET' -or $name -eq 'STRIPE_KEY') -and $match.Groups[1].Value -match '(sk|pk|rk)_live_') { throw 'Live Stripe credentials are not allowed in this academic project.' }
            $replacement = $name+'='+$match.Groups[1].Value
            $config = [regex]::Replace($config, '(?m)^'+$name+'=[^\r\n]*', [System.Text.RegularExpressions.MatchEvaluator]{ param($m) $replacement })
        }
    }
    [IO.File]::WriteAllText($envPath, $config, [Text.UTF8Encoding]::new($false))
    foreach ($disk in @('public','private')) {
        $source = Join-Path $PreviousProject ('storage\app\'+$disk)
        $destination = Join-Path $PSScriptRoot ('storage\app\'+$disk)
        New-Item -ItemType Directory -Path $destination -Force | Out-Null
        if (Test-Path -LiteralPath $source) { Get-ChildItem -LiteralPath $source -Force | Where-Object Name -ne '.gitignore' | Copy-Item -Destination $destination -Recurse -Force }
    }
    Write-Host 'Existing environment key and storage copied locally. No secrets printed.'
}
foreach ($dir in @('storage/framework/views','storage/framework/cache/data','storage/framework/sessions','storage/logs','bootstrap/cache')) { New-Item -ItemType Directory -Path $dir -Force | Out-Null }
if (Test-Path public/hot) { Remove-Item -LiteralPath public/hot -Force }
php artisan optimize:clear
if ($LASTEXITCODE -ne 0) { throw 'Laravel cache clear failed.' }
if (!(Test-Path public/storage)) { php artisan storage:link; if ($LASTEXITCODE -ne 0) { throw 'Storage link failed.' } }
php artisan migrate:status
if ($LASTEXITCODE -ne 0) { throw 'Database connection or migration status check failed. Start XAMPP MySQL first.' }
Write-Host 'Opening local server at http://127.0.0.1:8001. No database data has been reset.'
php artisan serve --host=127.0.0.1 --port=8001
