#!/usr/bin/env python3
"""
Simple FastAPI server to serve a local GGUF model (llama-cpp-python).

Run with:
  python scripts/gguf_server.py
or with uvicorn for production:
  uvicorn scripts.gguf_server:app --host 127.0.0.1 --port 8000 --workers 1

The server exposes POST /chat with JSON {"prompt": "...", "max_tokens":512}
and returns JSON {"response":"..."}.
"""
import os
import sys
from typing import Optional

from fastapi import FastAPI, HTTPException
from fastapi.middleware.cors import CORSMiddleware
import requests
from pydantic import BaseModel

try:
    from llama_cpp import Llama  # type: ignore
    LlamaImported = True
except Exception:
    LlamaImported = False
    print("`llama-cpp-python` not available; will try CLI executable fallback.", file=sys.stderr)


class ChatRequest(BaseModel):
    prompt: str
    max_tokens: Optional[int] = 512
    temperature: Optional[float] = 0.7
    threads: Optional[int] = 4


MODEL_DEFAULT = os.getenv("GGUF_MODEL", r"d:\\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf")

app = FastAPI(title="Local GGUF Assistant")

# Allow local browser pages to call the assistant (adjust origins in production)
app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost", "http://127.0.0.1", "http://localhost:80"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


def _extract_text(result):
    # llama_cpp return shapes vary by version; handle common forms
    if not result:
        return ""
    if isinstance(result, dict):
        choices = result.get("choices")
        if choices and isinstance(choices, list) and len(choices) > 0:
            first = choices[0]
            # newer versions: {'text': '...'} or {'delta': '...'}
            if isinstance(first, dict):
                text = first.get("text") or first.get("response") or first.get("delta")
                if isinstance(text, str):
                    return text
        # fallback top-level
        if "text" in result and isinstance(result["text"], str):
            return result["text"]
    return str(result)


@app.on_event("startup")
def load_model():
    model_path = MODEL_DEFAULT
    if not os.path.exists(model_path):
        print(f"Model file not found at {model_path}. Set GGUF_MODEL env var to correct path.")
        return
    # Store model instance on app state
    try:
        if LlamaImported:
            app.state.llm = Llama(model_path=model_path, n_threads=4)
            app.state.use_cli = False
            print("GGUF model loaded via llama-cpp-python.")
        else:
            # Try to find a CLI executable (llama.cpp main/llama.exe) to call
            cli_exec = os.getenv("LLAMA_CLI") or os.path.join(os.getcwd(), "llama.exe")
            if not os.path.exists(cli_exec):
                # common alternative name
                alt = os.path.join(os.getcwd(), "main.exe")
                if os.path.exists(alt):
                    cli_exec = alt

            if os.path.exists(cli_exec):
                app.state.cli_exec = cli_exec
                app.state.use_cli = True
                app.state.model_path = model_path
                print(f"Using CLI backend: {cli_exec}")
            else:
                # If no Python or CLI backend, check for external API credentials
                openai_key = os.getenv("EXTERNAL_OPENAI_API_KEY") or os.getenv("OPENAI_API_KEY")
                openai_model = os.getenv("EXTERNAL_OPENAI_MODEL")
                openai_url = os.getenv("EXTERNAL_OPENAI_URL", "https://api.openai.com/v1/chat/completions")
                if openai_key and openai_model:
                    app.state.external = True
                    app.state.external_key = openai_key
                    app.state.external_model = openai_model
                    app.state.external_url = openai_url
                    app.state.use_cli = False
                    print("Using external OpenAI-compatible API backend.")
                else:
                    app.state.llm = None
                    app.state.use_cli = False
                    app.state.external = False
                    print("No suitable CLI executable or external API found; server will be unavailable until backend is provided.")
    except Exception as e:
        print(f"Failed to load model: {e}")


@app.get("/health")
def health():
    ok = getattr(app.state, "llm", None) is not None
    return {"ok": ok}


@app.post("/chat")
def chat(req: ChatRequest):
    prompt = req.prompt
    # Python backend
    if getattr(app.state, "use_cli", False) is False and getattr(app.state, "llm", None) is not None:
        try:
            result = app.state.llm.create(prompt=prompt, max_tokens=req.max_tokens, temperature=req.temperature)
            text = _extract_text(result)
        except Exception as e:
            raise HTTPException(status_code=500, detail=str(e))
        return {"response": text}

    # CLI backend fallback
    if getattr(app.state, "use_cli", False):
        cli = app.state.cli_exec
        model = getattr(app.state, "model_path", MODEL_DEFAULT)
        # Build command for common llama.cpp-like executables
        cmd = [cli, "-m", model, "-p", prompt, "-n", str(req.max_tokens), "--temp", str(req.temperature)]
        try:
            import subprocess

            proc = subprocess.run(cmd, capture_output=True, text=True, timeout=120)
            if proc.returncode != 0:
                raise RuntimeError(proc.stderr.strip() or f"CLI exited with {proc.returncode}")
            out = proc.stdout.strip()
            return {"response": out}
        except Exception as e:
            raise HTTPException(status_code=500, detail=f"CLI backend error: {e}")

    # External API fallback (OpenAI-compatible)
    if getattr(app.state, "external", False):
        try:
            url = app.state.external_url
            headers = {"Authorization": f"Bearer {app.state.external_key}", "Content-Type": "application/json"}
            payload = {
                "model": app.state.external_model,
                "messages": [{"role": "user", "content": prompt}],
                "max_tokens": req.max_tokens,
                "temperature": req.temperature,
            }
            resp = requests.post(url, json=payload, headers=headers, timeout=30)
            resp.raise_for_status()
            data = resp.json()
            # Try OpenAI response shape
            try:
                text = data["choices"][0]["message"]["content"]
            except Exception:
                # fallback generic key
                text = data.get("response") or data.get("text") or str(data)
            return {"response": text}
        except Exception as e:
            raise HTTPException(status_code=502, detail=f"External API error: {e}")

    raise HTTPException(status_code=503, detail="Model not loaded. Start server with access to the model file, provide CLI backend, or set external API credentials.")


if __name__ == "__main__":
    import uvicorn

    port = int(os.getenv("GGUF_PORT", "8000"))
    host = os.getenv("GGUF_HOST", "127.0.0.1")
    print(f"Starting server on {host}:{port}, model={MODEL_DEFAULT}")
    uvicorn.run("scripts.gguf_server:app", host=host, port=port, reload=False)
