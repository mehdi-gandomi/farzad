$ErrorActionPreference = 'Stop'
Set-Location (Resolve-Path "$PSScriptRoot/../../..")
if (Get-NetTCPConnection -LocalPort 8765 -State Listen -ErrorAction SilentlyContinue) { throw 'Audit port 8765 in use' }
$run = Join-Path "$env:LOCALAPPDATA/Temp/opencode" ("cmms-audit-" + [guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory $run | Out-Null
$env:CMMS_AUDIT_DIR = $run
$env:LARAVEL_STORAGE_PATH = "$run/storage"
$env:APP_CONFIG_CACHE = "$run/no-config-cache.php"
$env:APP_ENV = 'testing'
$env:APP_DEBUG = 'false'
$env:APP_URL = 'http://127.0.0.1:8765'
$env:APP_KEY = 'base64:' + [Convert]::ToBase64String([Text.Encoding]::ASCII.GetBytes([guid]::NewGuid().ToString('N')))
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = "$run/audit.sqlite"
$env:DB_URL = ''
$env:MAIL_MAILER = 'array'
$env:CACHE_STORE = 'array'
$env:QUEUE_CONNECTION = 'sync'
$env:BROADCAST_CONNECTION = 'null'
$env:SESSION_DRIVER = 'file'
$env:SESSION_COOKIE = 'cmms_audit_8765'
$env:SESSION_DOMAIN = 'null'
$env:SESSION_SECURE_COOKIE = 'false'
$env:LOG_CHANNEL = 'stderr'
$env:ERP_FACTORIES_ENABLED = 'true'
New-Item -ItemType Directory "$run/storage/framework/views","$run/storage/framework/sessions","$run/storage/app/private" -Force | Out-Null
New-Item -ItemType File $env:DB_DATABASE | Out-Null
php artisan migrate --no-interaction | Tee-Object audit/evidence/logs/migrations.txt
if ($LASTEXITCODE -ne 0) { throw 'Audit migrations failed' }
php audit/evidence/scripts/seed-isolated.php
if ($LASTEXITCODE -ne 0) { throw 'Audit fixture failed' }
php artisan route:list --except-vendor --no-interaction | Set-Content audit/evidence/logs/routes.txt
php artisan schedule:list --no-interaction | Set-Content audit/evidence/logs/schedule.txt
Write-Output "AUDIT_DIR=$run"
php artisan serve --host=127.0.0.1