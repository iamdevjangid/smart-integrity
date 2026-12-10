# Smart-Integrity Live Portal Launcher
# Starts Python Flask NLP Microservice (Port 5000) and PHP Web Portal (Port 8000)

$ErrorActionPreference = "Stop"
$ProjectRoot = Split-Path -Parent $MyInvocation.MyCommand.Path
$VenvPython = Join-Path $ProjectRoot ".venv\Scripts\python.exe"
$NlpApp = Join-Path $ProjectRoot "nlp_service\app.py"
$PublicDir = Join-Path $ProjectRoot "public"

# Ensure PHP from WinGet or PATH is found
$PhpExe = Get-Command php -ErrorAction SilentlyContinue | Select-Object -ExpandProperty Source
if (-not $PhpExe) {
    $WinGetPhp = "$env:LOCALAPPDATA\Microsoft\WinGet\Packages\PHP.PHP.8.3_Microsoft.Winget.Source_8wekyb3d8bbwe\php.exe"
    if (Test-Path $WinGetPhp) {
        $PhpExe = $WinGetPhp
    } else {
        throw "php.exe not found. Please install PHP 8.x or add it to PATH."
    }
}

Write-Host "Starting Smart-Integrity Python NLP Microservice on http://127.0.0.1:5000 ..." -ForegroundColor Cyan
$NlpProc = Start-Process -FilePath $VenvPython -ArgumentList "`"$NlpApp`"" -WorkingDirectory (Join-Path $ProjectRoot "nlp_service") -PassThru -WindowStyle Minimized

Start-Sleep -Seconds 2

Write-Host "Starting Smart-Integrity PHP Web Portal on http://127.0.0.1:8000 ..." -ForegroundColor Green
Write-Host "Press Ctrl+C in this window to stop both servers." -ForegroundColor Yellow

try {
    & $PhpExe -S 127.0.0.1:8000 -t $PublicDir
} finally {
    if ($NlpProc -and -not $NlpProc.HasExited) {
        Stop-Process -Id $NlpProc.Id -Force
        Write-Host "Stopped NLP Microservice." -ForegroundColor DarkGray
    }
}
