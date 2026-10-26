param(
    [ValidateRange(1024,65535)][int]$Port = 8260,
    [switch]$NoBrowser
)
$ErrorActionPreference = 'Stop'
Push-Location -LiteralPath $PSScriptRoot
try {
    $php = Join-Path $PSScriptRoot 'runtime/php/php.exe'
    if (-not (Test-Path -LiteralPath $php -PathType Leaf)) {
        throw 'Extract the complete ZIP before starting the project.'
    }
    $phpOptions = @('-n','-d','opcache.enable=0','-d','extension_dir=runtime/php/ext','-d','extension=pdo_sqlite','-d','extension=mbstring','-d','display_errors=0','-d','log_errors=1','-d','date.timezone=Asia/Shanghai')
    & $php @phpOptions -r "exit(extension_loaded('pdo_sqlite') && extension_loaded('mbstring') ? 0 : 1);"
    if ($LASTEXITCODE -ne 0) { throw 'PHP could not start. Check the Microsoft Visual C++ x64 runtime and extract the full archive.' }
    $probe = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $Port)
    try { $probe.Start() } catch { throw "Port $Port is occupied. Choose a different port, for example Start.cmd -Port 8262." } finally { $probe.Stop() }
    $url = "http://127.0.0.1:$Port/"
    $server = Start-Process -FilePath $php -WorkingDirectory $PSScriptRoot -ArgumentList ($phpOptions + @('-S',"127.0.0.1:$Port",'-t','public')) -WindowStyle Hidden -PassThru -RedirectStandardError (Join-Path $PSScriptRoot 'server.log')
    try {
        $ready = $false
        for ($i = 0; $i -lt 30; $i++) {
            if ($server.HasExited) { break }
            try {
                $response = Invoke-WebRequest -UseBasicParsing -Uri $url -TimeoutSec 2
                if ($response.StatusCode -eq 200) { $ready = $true; break }
            } catch { Start-Sleep -Milliseconds 250 }
        }
        if (-not $ready) { throw 'Startup check failed. Read server.log in the project directory.' }
        Write-Host "North Stand 2026 is running at $url"
        Write-Host 'Admin user: admin. Read data/runtime/initial-admin.txt for the initial password.'
        Write-Host 'Press Ctrl+C in this window to stop.'
        if (-not $NoBrowser) { Start-Process $url }
        while (-not $server.HasExited) { Start-Sleep -Seconds 1 }
    } finally {
        if (-not $server.HasExited) { $server.Kill(); $server.WaitForExit() }
        $server.Dispose()
    }
} finally { Pop-Location }
