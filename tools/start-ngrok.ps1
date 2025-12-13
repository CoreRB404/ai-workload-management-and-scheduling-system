param(
    [int] $Port = 80,
    [string] $NgrokExePath = "./ngrok.exe",
    [string] $AuthToken = $env:NGROK_AUTH_TOKEN
)

# Purpose: Starts ngrok to expose the chosen local port and saves the public url to .ngrok-url.txt
# Usage: .\tools\start-ngrok.ps1 -Port 80 -NgrokExePath ".\\ngrok.exe" -AuthToken "your-token"

if (-not (Test-Path -Path $NgrokExePath)) {
    Write-Host "ngrok.exe not found at $NgrokExePath." -ForegroundColor Yellow
    Write-Host "Please download ngrok from https://ngrok.com/download and place the executable in the project root or provide correct path via -NgrokExePath" -ForegroundColor Yellow
    Write-Host "You can also put your ngrok authtoken in the NGROK_AUTH_TOKEN env var or pass -AuthToken" -ForegroundColor Yellow
    exit 1
}

# Set auth token if provided (useful when not already configured in ngrok)
if ($AuthToken) {
    & $NgrokExePath authtoken $AuthToken | Out-Null
}

# Start ngrok in a new background PowerShell process (persistent)
$NgrokLog = Join-Path $PSScriptRoot "ngrok.log"
$PublicUrlFile = Join-Path $PSScriptRoot ".ngrok-url.txt"

Write-Host "Starting ngrok for local port $Port..." -ForegroundColor Green
Start-Process -FilePath $NgrokExePath -ArgumentList "http", "-log=stdout", $Port -NoNewWindow -RedirectStandardOutput $NgrokLog -WindowStyle Hidden

# Wait for the log to contain the public URL (with up to 15 seconds timeout)
$timeout = 15
$elapsed = 0
while ($elapsed -lt $timeout) {
    Start-Sleep -Seconds 1
    $elapsed++
    if (Test-Path $NgrokLog) {
        try {
            $content = Get-Content $NgrokLog -Tail 200 -ErrorAction SilentlyContinue
            foreach ($line in $content) {
                if ($line -match 'https?://') {
                    if ($line -match '(https?://[\w\.-]+(:\d+)?)') {
                        $url = $matches[0]
                        # Save and show
                        Set-Content -Path $PublicUrlFile -Value $url
                        Write-Host "Public URL: $url" -ForegroundColor Cyan
                        Write-Host "Saved to $PublicUrlFile" -ForegroundColor Green
                        exit 0
                    }
                }
            }
        } catch {
            # ignore
        }
    }
}

Write-Host "Timed out waiting for ngrok public URL. Check $NgrokLog for details." -ForegroundColor Red
exit 1
