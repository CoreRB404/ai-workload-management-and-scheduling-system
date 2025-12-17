# Chat with your GGUF model (local)

This document explains how to run the included interactive chat script `scripts/gguf_chat.py` with a GGUF model file (for example `d:\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf`). The script uses `llama-cpp-python` to load the GGUF model and stream responses.

Prerequisites
- Python 3.8+ installed
- Your GGUF model file available locally (example: `d:\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf`)
- Build of `llama-cpp` available to `llama-cpp-python` (the package will try to build native bindings if needed)

Quick setup (PowerShell)
```powershell
# create and activate a venv (optional but recommended)
python -m venv .venv
& .venv\Scripts\Activate.ps1

# install the project's requirements (this project has `llama-cpp-python` listed)
pip install -r requirements.txt

# If you only want the chat runner without other deps:
pip install llama-cpp-python
```

Run the chat script
```powershell
# adjust the model path if needed
python .\scripts\gguf_chat.py --model "d:\\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf" --threads 8 --temp 0.7 --max-tokens 512
```

Notes
- The script streams tokens as they arrive; it will continue until the generation finishes.
- If the model file is large, loading may take some time and require sufficient RAM.
- If `llama-cpp-python` fails to build, consult its documentation for platform-specific build steps: https://github.com/abetlen/llama-cpp-python

Troubleshooting
- "Model file not found": check you passed the correct `--model` path and that PowerShell has access to the drive.
- Build errors for `llama-cpp`: make sure a C/C++ build toolchain is installed (Visual Studio Build Tools on Windows) and that `cmake` is available.

Safety and limits
- This runner is intentionally small and synchronous. For production usage, consider a process manager, request timeouts, and memory monitoring.