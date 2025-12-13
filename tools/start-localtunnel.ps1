param(
    [int] $Port = 80,
    [string] $Subdomain = "",
    [string] $NPMScript = "lt"
)

# Purpose: Starts localtunnel (npm package 'localtunnel' or 'lt') and prints the public link
# Install locally with: npm i -g localtunnel
# Usage: .\tools\start-localtunnel.ps1 -Port 80 -Subdomain "my-subdomain" (subdomain optional)

# Check for node
if (-not (Get-Command node -ErrorAction SilentlyContinue)) {
    Write-Host "Node.js is not found. Please install Node.js from https://nodejs.org/ then run 'npm i -g localtunnel'." -ForegroundColor Yellow
    exit 1
}

# Check for localtunnel CLI
$ltCmd = Get-Command $NPMScript -ErrorAction SilentlyContinue
if (-not $ltCmd) {
    Write-Host "localtunnel CLI not found. Run 'npm i -g localtunnel' to install the CLI." -ForegroundColor Yellow
    exit 1
}

if ($Subdomain -ne "") {
    $cmd = "lt --port $Port --subdomain $Subdomain"
} else {
    $cmd = "lt --port $Port"
}

Write-Host "Starting localtunnel: $cmd" -ForegroundColor Green
Start-Process -FilePath $ltCmd.Source -ArgumentList "--port", "$Port", @(if ($Subdomain) { "--subdomain"; $Subdomain } ) -NoNewWindow
Write-Host "If the CLI prints the URL to the console, copy it and share. This script does not capture the url automatically." -ForegroundColor Cyan
