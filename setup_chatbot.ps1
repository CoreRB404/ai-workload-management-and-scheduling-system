# AI Chatbot Setup Script
# This script installs and configures the AI chatbot for your scheduling system

Write-Host "===========================================================" -ForegroundColor Cyan
Write-Host "  AI Chatbot Setup for Teacher Scheduling System" -ForegroundColor Cyan
Write-Host "===========================================================" -ForegroundColor Cyan
Write-Host ""

$ErrorActionPreference = "Stop"

# Get project root
$projectRoot = $PSScriptRoot
Set-Location $projectRoot

Write-Host "[1/6] Checking Prerequisites..." -ForegroundColor Yellow

# Check Python
try {
    $pythonVersion = python --version 2>&1
    Write-Host "  ✓ Python found: $pythonVersion" -ForegroundColor Green
} catch {
    Write-Host "  ✗ Python not found! Please install Python 3.8+ from https://python.org" -ForegroundColor Red
    exit 1
}

# Check pip
try {
    $pipVersion = pip --version 2>&1
    Write-Host "  ✓ pip found: $pipVersion" -ForegroundColor Green
} catch {
    Write-Host "  ✗ pip not found! Please ensure pip is installed" -ForegroundColor Red
    exit 1
}

Write-Host ""
Write-Host "[2/6] Installing Python Dependencies..." -ForegroundColor Yellow

# Upgrade pip
Write-Host "  Upgrading pip..." -ForegroundColor Gray
python -m pip install --upgrade pip --quiet

# Install requirements
if (Test-Path "requirements.txt") {
    Write-Host "  Installing packages from requirements.txt..." -ForegroundColor Gray
    pip install -r requirements.txt
    Write-Host "  ✓ Python dependencies installed" -ForegroundColor Green
} else {
    Write-Host "  ✗ requirements.txt not found!" -ForegroundColor Red
    exit 1
}

Write-Host ""
Write-Host "[3/6] Checking Ollama Installation..." -ForegroundColor Yellow

# Check if Ollama is installed
$ollamaInstalled = $false
try {
    $ollamaVersion = ollama --version 2>&1
    if ($LASTEXITCODE -eq 0) {
        $ollamaInstalled = $true
        Write-Host "  ✓ Ollama is installed: $ollamaVersion" -ForegroundColor Green
    }
} catch {
    $ollamaInstalled = $false
}

if (-not $ollamaInstalled) {
    Write-Host "  ✗ Ollama not found!" -ForegroundColor Red
    Write-Host ""
    Write-Host "  Ollama is required to run the AI chatbot locally." -ForegroundColor Yellow
    Write-Host "  Please install Ollama from: https://ollama.com" -ForegroundColor Yellow
    Write-Host ""
    Write-Host "  Installation steps:" -ForegroundColor Cyan
    Write-Host "    1. Visit https://ollama.com" -ForegroundColor White
    Write-Host "    2. Download Ollama for Windows" -ForegroundColor White
    Write-Host "    3. Run the installer" -ForegroundColor White
    Write-Host "    4. After installation, run: ollama pull llama2" -ForegroundColor White
    Write-Host ""
    
    $continue = Read-Host "  Do you want to continue setup without Ollama? (y/n)"
    if ($continue -ne 'y') {
        exit 1
    }
} else {
    # Check if llama2 model is available
    Write-Host "  Checking for llama2 model..." -ForegroundColor Gray
    $models = ollama list 2>&1
    
    if ($models -match "llama2") {
        Write-Host "  ✓ llama2 model is available" -ForegroundColor Green
    } else {
        Write-Host "  ⚠ llama2 model not found. Downloading..." -ForegroundColor Yellow
        Write-Host "  This may take several minutes depending on your internet connection." -ForegroundColor Gray
        
        ollama pull llama2
        
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  ✓ llama2 model downloaded successfully" -ForegroundColor Green
        } else {
            Write-Host "  ✗ Failed to download llama2 model" -ForegroundColor Red
            Write-Host "  You can manually download it later with: ollama pull llama2" -ForegroundColor Yellow
        }
    }
    
    # Check if Ollama service is running
    $ollamaRunning = $false
    try {
        $response = Invoke-WebRequest -Uri "http://localhost:11434" -TimeoutSec 2 -ErrorAction SilentlyContinue
        $ollamaRunning = $true
    } catch {
        $ollamaRunning = $false
    }
    
    if ($ollamaRunning) {
        Write-Host "  ✓ Ollama service is running" -ForegroundColor Green
    } else {
        Write-Host "  ⚠ Ollama service is not running" -ForegroundColor Yellow
        Write-Host "  Starting Ollama service..." -ForegroundColor Gray
        
        # Start Ollama in background
        Start-Process -FilePath "ollama" -ArgumentList "serve" -WindowStyle Hidden
        Start-Sleep -Seconds 3
        
        try {
            $response = Invoke-WebRequest -Uri "http://localhost:11434" -TimeoutSec 2 -ErrorAction SilentlyContinue
            Write-Host "  ✓ Ollama service started successfully" -ForegroundColor Green
        } catch {
            Write-Host "  ⚠ Could not start Ollama service automatically" -ForegroundColor Yellow
            Write-Host "  Please start it manually with: ollama serve" -ForegroundColor Yellow
        }
    }
}

Write-Host ""
Write-Host "[4/6] Creating Directory Structure..." -ForegroundColor Yellow

# Create chroma_db directory
$chromaDir = Join-Path $projectRoot "chroma_db"
if (-not (Test-Path $chromaDir)) {
    New-Item -ItemType Directory -Path $chromaDir | Out-Null
    Write-Host "  ✓ Created chroma_db directory" -ForegroundColor Green
} else {
    Write-Host "  ✓ chroma_db directory exists" -ForegroundColor Green
}

Write-Host ""
Write-Host "[5/6] Testing Chatbot Service..." -ForegroundColor Yellow

# Test if chatbot script exists
$chatbotScript = Join-Path $projectRoot "chatbot_service.py"
if (Test-Path $chatbotScript) {
    Write-Host "  ✓ Chatbot script found" -ForegroundColor Green
    
    # Test Python imports
    Write-Host "  Testing Python dependencies..." -ForegroundColor Gray
    $testScript = @"
import sys
try:
    import pandas
    import numpy
    import ollama
    import chromadb
    from sentence_transformers import SentenceTransformer
    print("OK")
except ImportError as e:
    print(f"ERROR: {e}")
    sys.exit(1)
"@
    
    $testScript | python
    
    if ($LASTEXITCODE -eq 0) {
        Write-Host "  ✓ All Python dependencies are working" -ForegroundColor Green
    } else {
        Write-Host "  ✗ Some Python dependencies are missing" -ForegroundColor Red
    }
} else {
    Write-Host "  ✗ Chatbot script not found!" -ForegroundColor Red
}

Write-Host ""
Write-Host "[6/6] Building Knowledge Base..." -ForegroundColor Yellow

if ($ollamaInstalled) {
    Write-Host "  This will extract data from your database and build the knowledge base." -ForegroundColor Gray
    Write-Host "  Make sure your database is configured and accessible." -ForegroundColor Gray
    Write-Host ""
    
    $buildKB = Read-Host "  Do you want to build the knowledge base now? (y/n)"
    
    if ($buildKB -eq 'y') {
        Write-Host "  Building knowledge base..." -ForegroundColor Gray
        python "$chatbotScript" build_kb
        
        if ($LASTEXITCODE -eq 0) {
            Write-Host "  ✓ Knowledge base built successfully" -ForegroundColor Green
        } else {
            Write-Host "  ⚠ Knowledge base build failed" -ForegroundColor Yellow
            Write-Host "  You can build it later from the web interface or by running:" -ForegroundColor Yellow
            Write-Host "    python chatbot_service.py build_kb" -ForegroundColor White
        }
    } else {
        Write-Host "  ⚠ Skipped knowledge base build" -ForegroundColor Yellow
        Write-Host "  You can build it later from the web interface or by running:" -ForegroundColor Yellow
        Write-Host "    python chatbot_service.py build_kb" -ForegroundColor White
    }
} else {
    Write-Host "  ⚠ Skipped - Ollama not installed" -ForegroundColor Yellow
}

Write-Host ""
Write-Host "===========================================================" -ForegroundColor Cyan
Write-Host "  Setup Complete!" -ForegroundColor Green
Write-Host "===========================================================" -ForegroundColor Cyan
Write-Host ""

Write-Host "Next Steps:" -ForegroundColor Yellow
Write-Host ""
Write-Host "1. Start your development server:" -ForegroundColor White
Write-Host "   php spark serve" -ForegroundColor Cyan
Write-Host ""
Write-Host "2. Access the AI Chatbot:" -ForegroundColor White
Write-Host "   http://localhost:8080/chatbot" -ForegroundColor Cyan
Write-Host ""
Write-Host "3. Try asking questions like:" -ForegroundColor White
Write-Host "   - What is Teacher Smith's schedule?" -ForegroundColor Gray
Write-Host "   - Which rooms are available on Monday?" -ForegroundColor Gray
Write-Host "   - Show me the workload for all teachers" -ForegroundColor Gray
Write-Host ""

if (-not $ollamaInstalled) {
    Write-Host "⚠ IMPORTANT: Ollama is not installed!" -ForegroundColor Red
    Write-Host "   Install it from https://ollama.com to use the chatbot" -ForegroundColor Yellow
    Write-Host ""
}

Write-Host "For more information, see CHATBOT_INTEGRATION_GUIDE.md" -ForegroundColor Cyan
Write-Host ""

Read-Host "Press Enter to exit"
