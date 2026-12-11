# Puts a new Gmail App Password in MAIL_PASS of the project's .env (the user 2026-12-11), so nobody opens .env by hand.
# Run bin\set-mail-pass.bat (double-click). The password is typed hidden; Google's spaces ("abcd efgh ijkl mnop") are removed.
# -Value is only for tests (it would stay in the command history); -EnvFile points at another file for tests.
param([string]$EnvFile = (Join-Path $PSScriptRoot '..\.env'), [string]$Value = '')

if (-not (Test-Path $EnvFile)) { Write-Host ".env not found: $EnvFile (copy .env.example to .env first)."; exit 1 }
if ($Value -eq '') {
    $secure = Read-Host 'New App Password (hidden)' -AsSecureString
    $Value = [Runtime.InteropServices.Marshal]::PtrToStringBSTR([Runtime.InteropServices.Marshal]::SecureStringToBSTR($secure))
}
$Value = $Value -replace '\s', ''
if ($Value -notmatch '^[A-Za-z0-9]{16}$') { Write-Host 'Not changed: an App Password is 16 letters (spaces are fine).'; exit 1 }

$path = (Resolve-Path $EnvFile).Path
$lines = [IO.File]::ReadAllLines($path)
$found = $false
$lines = @($lines | ForEach-Object { if ($_ -match '^\s*MAIL_PASS\s*=') { $found = $true; "MAIL_PASS=$Value" } else { $_ } })
if (-not $found) { $lines += "MAIL_PASS=$Value" }
[IO.File]::WriteAllLines($path, $lines, (New-Object Text.UTF8Encoding $false)) # no BOM, like the file was
Write-Host 'MAIL_PASS updated. Now press "Send a test" in Settings -> Alerts to check it.'
