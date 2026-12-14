param(
    [Parameter(Mandatory=$true)][string]$Login,
    [Parameter(Mandatory=$true)][string]$Name
)
$securePassword = Read-Host 'Contraseña nueva (mínimo 12 caracteres)' -AsSecureString
$taskCredential = [PSCredential]::new('devshark', $securePassword)
$previousPassword = [Environment]::GetEnvironmentVariable('DEVSHARK_ADMIN_PASSWORD', 'Process')
try {
    $env:DEVSHARK_ADMIN_PASSWORD = $taskCredential.GetNetworkCredential().Password
    & 'C:\xampp\php\php.exe' (Join-Path $PSScriptRoot 'create_admin.php') $Login $Name
    $taskExitCode = $LASTEXITCODE
} finally {
    [Environment]::SetEnvironmentVariable('DEVSHARK_ADMIN_PASSWORD', $previousPassword, 'Process')
    $taskCredential = $null
    $securePassword.Dispose()
}
exit $taskExitCode
