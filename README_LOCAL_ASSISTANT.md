# Local GGUF Assistant Service (local model)

This project contains a small local assistant service that uses a GGUF model (via `llama-cpp-python`) and a minimal PHP UI to ask the assistant about your system.

Files added
- `tools/assistant_service/assistant_server.py` - FastAPI service that loads a GGUF model and exposes `/chat` and `/health` endpoints.
- `public/assistant_chat.php` - Simple web UI to interact with the service.
- `requirements.txt` updated to include `llama-cpp-python`, `fastapi`, `uvicorn`, and `python-dotenv`.

Prerequisites
- Python 3.10+ recommended, with a virtual environment.
- Your GGUF model file (e.g. `d:\\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf`) available locally.
- On Windows, PowerShell is used in examples.

Setup (PowerShell)

```powershell
# Create and activate a venv if you don't have one
python -m venv .venv
& .\\.venv\\Scripts\\Activate.ps1

# Install Python dependencies
pip install -r requirements.txt

# (Optional) If `llama-cpp-python` fails to build, follow its installation notes:
# https://github.com/abetlen/llama-cpp-python
```

Run the assistant server

```powershell
# Set the path to your local model (change if needed)
$env:LLAMA_MODEL_PATH = 'd:\\\\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf'

# Start the FastAPI server (development)
uvicorn tools.assistant_service.assistant_server:app --host 127.0.0.1 --port 8000 --workers 1
```

If everything is running, open the PHP UI in your browser:

http://localhost/public/assistant_chat.php

Notes and troubleshooting
- Model loading time depends on CPU/GPU, model size, and quantization. Tiny models should be quick.
- If `llama-cpp-python` fails to install via pip on Windows, follow the upstream build instructions and ensure a C toolchain is available.
- For production or persistent use, consider running the Python service as a background service or Windows service wrapper.

Security
- This service binds to `127.0.0.1` by default; do not expose it publicly unless you add authentication and TLS.

What's next
- Improve prompt handling and context management (chat history).
- Add streaming responses to the PHP UI.
