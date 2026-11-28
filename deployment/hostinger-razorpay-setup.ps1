# Only selected Razorpay fields travel over encrypted SSH stdin. No .env upload.
$ErrorActionPreference = 'Stop'
$minitzRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$minitzPhp = 'C:\xampp\php\php.exe'
$minitzEnv = Join-Path $minitzRoot 'application\.env'
$minitzAutoload = Join-Path $minitzRoot 'application\vendor\autoload.php'
if (!(Test-Path -LiteralPath $minitzPhp) -or !(Test-Path -LiteralPath $minitzEnv)) { throw 'Local PHP or environment file missing.' }
$minitzExtract = [Text.Encoding]::UTF8.GetString([Convert]::FromBase64String('cmVxdWlyZSAkYXJndlsxXTskZD1Eb3RlbnZcRG90ZW52OjpwYXJzZShmaWxlX2dldF9jb250ZW50cygkYXJndlsyXSkpOyRvPVtdO2ZvcmVhY2goWydSQVpPUlBBWV9LRVlfSUQnLCdSQVpPUlBBWV9LRVlfU0VDUkVUJywnUkFaT1JQQVlfV0VCSE9PS19TRUNSRVQnXSBhcyAkaykkb1ska109JGRbJGtdPz8nJztpZihlbXB0eSgkb1snUkFaT1JQQVlfS0VZX0lEJ10pfHxlbXB0eSgkb1snUkFaT1JQQVlfS0VZX1NFQ1JFVCddKSlleGl0KDEpO2VjaG8ganNvbl9lbmNvZGUoJG8sSlNPTl9USFJPV19PTl9FUlJPUik7'))
try {
 $minitzPayload = & $minitzPhp -r $minitzExtract -- $minitzAutoload $minitzEnv 2>$null
 if ($LASTEXITCODE -ne 0 -or !$minitzPayload) { throw 'Could not read the local Razorpay fields. No credentials displayed.' }
 $minitzRelease = (& git -C $minitzRoot rev-parse HEAD).Trim()
 if ($minitzRelease -notmatch '^[a-f0-9]{40}$') { throw 'Source release missing.' }
 $minitzRemote = "curl -fsSL https://raw.githubusercontent.com/chiragkashyap267/minitz/$minitzRelease/deployment/hostinger-razorpay-setup.php -o /tmp/minitz-razorpay-setup.php && php /tmp/minitz-razorpay-setup.php"
 Write-Host 'Connecting to Hostinger. Enter the SSH password if prompted; Razorpay keys stay hidden.'
 $minitzPayload | & ssh -o ConnectTimeout=15 -p 65002 u112743126@89.116.133.187 $minitzRemote
 if ($LASTEXITCODE -ne 0) { throw 'Hostinger setup did not complete. Retry after confirming SSH access.' }
} finally { $minitzPayload = $null }
