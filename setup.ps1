# AI Schedule Management System - Setup Script
# Run this script after starting XAMPP

Write-Host "================================" -ForegroundColor Cyan
Write-Host "AI Schedule Management Setup" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
Write-Host ""

# Check if in correct directory
$currentPath = Get-Location
if ($currentPath.Path -notlike "*cccc - Copy*") {
    Write-Host "ERROR: Please run this script from the project root directory!" -ForegroundColor Red
    Write-Host "Current directory: $currentPath" -ForegroundColor Yellow
    Write-Host "Expected: c:\xampp\htdocs\cccc - Copy" -ForegroundColor Yellow
    exit 1
}

Write-Host "[1/6] Checking PHP..." -ForegroundColor Yellow
php --version
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERROR: PHP not found. Make sure XAMPP is installed and PHP is in PATH" -ForegroundColor Red
    exit 1
}

Write-Host "[2/6] Checking Composer..." -ForegroundColor Yellow
composer --version
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERROR: Composer not found. Please install Composer first" -ForegroundColor Red
    Write-Host "Download from: https://getcomposer.org/download/" -ForegroundColor Yellow
    exit 1
}

Write-Host "[3/6] Installing dependencies..." -ForegroundColor Yellow
composer install
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERROR: Failed to install dependencies" -ForegroundColor Red
    exit 1
}

Write-Host "[4/6] Setting up environment file..." -ForegroundColor Yellow
if (!(Test-Path ".env")) {
    Copy-Item "env" ".env"
    Write-Host ".env file created successfully" -ForegroundColor Green
} else {
    Write-Host ".env file already exists" -ForegroundColor Green
}

Write-Host "[5/6] Database Setup" -ForegroundColor Yellow
Write-Host "Please ensure:" -ForegroundColor White
Write-Host "  1. XAMPP MySQL is running" -ForegroundColor White
Write-Host "  2. Database 'ai_scheduler' exists in phpMyAdmin" -ForegroundColor White
Write-Host ""
$continue = Read-Host "Have you created the database? (y/n)"
if ($continue -ne 'y') {
    Write-Host "Please create the database first, then run this script again" -ForegroundColor Yellow
    exit 0
}

Write-Host "[6/6] Running migrations..." -ForegroundColor Yellow
php spark migrate
if ($LASTEXITCODE -ne 0) {
    Write-Host "ERROR: Migration failed. Check database connection in .env" -ForegroundColor Red
    exit 1
}

Write-Host ""
Write-Host "Seeding sample data..." -ForegroundColor Yellow
php spark db:seed InitialDataSeeder
if ($LASTEXITCODE -ne 0) {
    Write-Host "WARNING: Seeding failed but you can continue" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "================================" -ForegroundColor Green
Write-Host "Setup Complete!" -ForegroundColor Green
Write-Host "================================" -ForegroundColor Green
Write-Host ""
Write-Host "Access your application at:" -ForegroundColor Cyan
Write-Host "  http://localhost/cccc%20-%20Copy/public/" -ForegroundColor White
Write-Host ""
Write-Host "Or start the development server:" -ForegroundColor Cyan
Write-Host "  php spark serve" -ForegroundColor White
Write-Host "  Then visit: http://localhost:8080" -ForegroundColor White
Write-Host ""
Write-Host "Default credentials (sample data):" -ForegroundColor Cyan
Write-Host "  - 5 Teachers loaded" -ForegroundColor White
Write-Host "  - 8 Subjects loaded" -ForegroundColor White
Write-Host "  - 7 Rooms loaded" -ForegroundColor White
Write-Host "  - 6 Sections loaded" -ForegroundColor White
Write-Host "  - Historical data for AI training" -ForegroundColor White
Write-Host ""
Write-Host "Next steps:" -ForegroundColor Yellow
Write-Host "  1. Visit the dashboard" -ForegroundColor White
Write-Host "  2. Go to 'Generate AI Schedule'" -ForegroundColor White
Write-Host "  3. Select semester and year" -ForegroundColor White
Write-Host "  4. Let AI create your schedule!" -ForegroundColor White
Write-Host ""
