param(
    [string]$AdminUser = 'root',
    [string]$AppUser = 'school_fee_app',
    [string]$Database = 'school_fee_system',
    [string]$TestDatabase = 'school_fee_test',
    [string]$AppPassword = '',
    [switch]$Force
)

$ErrorActionPreference = 'Stop'

function Find-MySqlClient {
    $candidates = @(
        'C:\Program Files\MySQL\MySQL Server 8.0\bin\mysql.exe',
        'C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe',
        'C:\xampp\mysql\bin\mysql.exe'
    )

    foreach ($candidate in $candidates) {
        if (Test-Path -LiteralPath $candidate) {
            return $candidate
        }
    }

    throw 'mysql.exe was not found. Install MySQL 8 or update this script with the correct path.'
}

function Assert-Identifier([string]$Value, [string]$Name) {
    if ($Value -notmatch '^[A-Za-z0-9_]+$') {
        throw "$Name may only contain letters, numbers, and underscores."
    }
}

function New-RandomPassword {
    $characters = (48..57) + (65..90) + (97..122)
    return -join ($characters | Get-Random -Count 32 | ForEach-Object { [char]$_ })
}

function Set-EnvValue([string]$Content, [string]$Key, [string]$Value) {
    $pattern = "(?m)^$Key=.*$"

    if ($Content -match $pattern) {
        return $Content -replace $pattern, "$Key=$Value"
    }

    return $Content.TrimEnd() + "`r`n$Key=$Value`r`n"
}

function Invoke-MySqlQuery([string]$Sql) {
    $previousPassword = $env:MYSQL_PWD

    try {
        $env:MYSQL_PWD = $adminPassword
        $result = & $mysqlExe `
            --host=127.0.0.1 `
            --port=3306 `
            --user=$AdminUser `
            --batch `
            --skip-column-names `
            --default-character-set=utf8mb4 `
            --execute=$Sql

        if ($LASTEXITCODE -ne 0) {
            throw "MySQL command failed with exit code $LASTEXITCODE."
        }

        return $result
    } finally {
        $env:MYSQL_PWD = $previousPassword
    }
}

Assert-Identifier $AppUser 'AppUser'
Assert-Identifier $Database 'Database'
Assert-Identifier $TestDatabase 'TestDatabase'

$backendPath = Split-Path -Parent $PSScriptRoot
$envPath = Join-Path $backendPath '.env'
$mysqlEnvPath = Join-Path $backendPath '.env.mysql'
$testingEnvPath = Join-Path $backendPath '.env.testing'
$mysqlExe = Find-MySqlClient

if (-not (Test-Path -LiteralPath $envPath)) {
    throw "The base .env file was not found at $envPath."
}

if ((Test-Path -LiteralPath $mysqlEnvPath) -and -not $Force) {
    throw "$mysqlEnvPath already exists. Re-run with -Force only after reviewing the existing file."
}

$secureAdminPassword = Read-Host "MySQL admin password for '$AdminUser'" -AsSecureString
$adminPassword = [Runtime.InteropServices.Marshal]::PtrToStringAuto(
    [Runtime.InteropServices.Marshal]::SecureStringToBSTR($secureAdminPassword)
)

if ([string]::IsNullOrWhiteSpace($AppPassword)) {
    $AppPassword = New-RandomPassword
}

if ($AppPassword -notmatch '^[A-Za-z0-9]+$') {
    throw 'AppPassword must contain only letters and numbers so it can be written safely to MySQL and .env files.'
}

$existingDatabases = @(Invoke-MySqlQuery "SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME IN ('$Database', '$TestDatabase') ORDER BY SCHEMA_NAME;")

if ($existingDatabases.Count -gt 0 -and -not $Force) {
    throw "These databases already exist: $($existingDatabases -join ', '). No changes were made. Choose different names or re-run with -Force only if you intend to use these databases."
}

$existingUsers = @(Invoke-MySqlQuery "SELECT CONCAT(User, '@', Host) FROM mysql.user WHERE User = '$AppUser' ORDER BY Host;")

if ($existingUsers.Count -gt 0 -and -not $Force) {
    throw "The MySQL user '$AppUser' already exists at: $($existingUsers -join ', '). No credentials were changed. Choose a different -AppUser or re-run with -Force only if you intend to reset that user's password."
}

$sql = @"
CREATE DATABASE IF NOT EXISTS ``$Database`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE IF NOT EXISTS ``$TestDatabase`` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$AppUser'@'localhost' IDENTIFIED BY '$AppPassword';
CREATE USER IF NOT EXISTS '$AppUser'@'127.0.0.1' IDENTIFIED BY '$AppPassword';
ALTER USER '$AppUser'@'localhost' IDENTIFIED BY '$AppPassword';
ALTER USER '$AppUser'@'127.0.0.1' IDENTIFIED BY '$AppPassword';
GRANT ALL PRIVILEGES ON ``$Database``.* TO '$AppUser'@'localhost';
GRANT ALL PRIVILEGES ON ``$Database``.* TO '$AppUser'@'127.0.0.1';
GRANT ALL PRIVILEGES ON ``$TestDatabase``.* TO '$AppUser'@'localhost';
GRANT ALL PRIVILEGES ON ``$TestDatabase``.* TO '$AppUser'@'127.0.0.1';
FLUSH PRIVILEGES;
"@

Invoke-MySqlQuery $sql | Out-Null

$mysqlEnv = Get-Content -LiteralPath $envPath -Raw
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_CONNECTION' 'mysql'
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_HOST' '127.0.0.1'
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_PORT' '3306'
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_DATABASE' $Database
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_USERNAME' $AppUser
$mysqlEnv = Set-EnvValue $mysqlEnv 'DB_PASSWORD' $AppPassword

Set-Content -LiteralPath $mysqlEnvPath -Value $mysqlEnv -NoNewline

$testingEnv = Set-EnvValue $mysqlEnv 'APP_ENV' 'testing'
$testingEnv = Set-EnvValue $testingEnv 'DB_DATABASE' $TestDatabase

Set-Content -LiteralPath $testingEnvPath -Value $testingEnv -NoNewline

Write-Host ''
Write-Host 'MySQL setup complete.'
Write-Host "Development database: $Database"
Write-Host "Test database:        $TestDatabase"
Write-Host "App user:             $AppUser"
Write-Host "Environment file:     $mysqlEnvPath"
Write-Host "Testing env file:     $testingEnvPath"
Write-Host ''
Write-Host 'Next commands:'
Write-Host '  php artisan migrate --env=mysql'
Write-Host '  php artisan db:seed --env=mysql'
Write-Host '  php artisan test --configuration=phpunit.mysql.xml'
Write-Host ''
Write-Host 'The generated password is stored only in the git-ignored .env.mysql file.'
