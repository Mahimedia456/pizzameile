$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Push-Location (Join-Path $root 'backend')
try {
    if (-not (Test-Path '.env')) {
        Copy-Item '.env.example' '.env'
        Write-Host 'Set DB_PASSWORD in backend/.env, save and close Notepad.' -ForegroundColor Cyan
        Start-Process notepad.exe -ArgumentList (Join-Path (Get-Location).Path '.env') -Wait
    }
    if (-not (Select-String -Path '.env' -Pattern '^DB_PASSWORD=.+$' -Quiet)) { throw 'DB_PASSWORD missing in backend/.env' }
    composer install --no-interaction --prefer-dist
    if ($LASTEXITCODE -ne 0) { throw 'Composer installation failed' }
    php artisan config:clear
    if ($LASTEXITCODE -ne 0) { throw 'Laravel config clear failed' }
    if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=base64:.+$' -Quiet)) {
        if (Select-String -Path '.env' -Pattern '^APP_KEY=.+$' -Quiet) { throw 'Existing nonstandard APP_KEY: check manually; not overwritten.' }
        php artisan key:generate
        if ($LASTEXITCODE -ne 0) { throw 'APP_KEY generation failed' }
    }
    php artisan pm:setup
    if ($LASTEXITCODE -ne 0) { throw 'Local database setup failed' }
    php artisan route:list --path=api/v1
    if ($LASTEXITCODE -ne 0) { throw 'Route check failed' }
    php artisan test
    if ($LASTEXITCODE -ne 0) { throw 'Backend tests failed' }
    Write-Host 'PM06 setup and backend tests passed' -ForegroundColor Green
} finally { Pop-Location }
