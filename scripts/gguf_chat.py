#!/usr/bin/env python3
"""
Chat with a local GGUF model using `llama-cpp-python` (llama_cpp).

This script streams tokens from the model until the model finishes.
It is intended for interactive use from PowerShell on Windows.
"""
import argparse
import os
import sys

try:
    from llama_cpp import Llama
except Exception as e:
    print("Failed to import `llama_cpp`. Please install `llama-cpp-python`.", file=sys.stderr)
    raise


def stream_chat(model_path, n_threads=4, temperature=0.7, max_tokens=512):
    if not os.path.exists(model_path):
        print(f"Model file not found: {model_path}", file=sys.stderr)
        sys.exit(1)

    llm = Llama(model_path=model_path, n_threads=n_threads)
    print("Model loaded. Type messages. Exit with Ctrl-C or 'exit'/'quit'.")

    while True:
        try:
            prompt = input("\nUser: ").strip()
        except (EOFError, KeyboardInterrupt):
            print("\nExiting.")
            break

        if not prompt:
            continue
        if prompt.lower() in ("exit", "quit"):
            break

        # Stream the response from the model
        try:
            stream = llm.create(prompt=prompt, max_tokens=max_tokens, temperature=temperature, stream=True)
        except Exception as e:
            print(f"Error while generating: {e}", file=sys.stderr)
            continue

        sys.stdout.write("Assistant: ")
        sys.stdout.flush()

        # The streaming chunks may vary by version; handle common shapes.
        try:
            for chunk in stream:
                text = ""
                if isinstance(chunk, dict):
                    # common: {'choices': [{'delta': '...'}], ...}
                    choices = chunk.get("choices")
                    if choices and isinstance(choices, list):
                        first = choices[0]
                        if isinstance(first, dict):
                            text = first.get("delta") or first.get("text") or first.get("response") or ""
                    # fallback top-level text
                    if not text:
                        text = chunk.get("text", "")
                else:
                    text = str(chunk)

                if text:
                    sys.stdout.write(text)
                    sys.stdout.flush()
        except KeyboardInterrupt:
            print("\nGeneration interrupted by user.")
        except Exception as e:
            print(f"\nStreaming error: {e}", file=sys.stderr)

        print()  # newline after assistant response


def main():
    p = argparse.ArgumentParser(description="Chat with a local GGUF model using llama-cpp-python")
    p.add_argument("--model", "-m", default=r"d:\\tinyllama-1.1b-chat-v1.0.Q5_K_M.gguf", help="Path to GGUF model file")
    p.add_argument("--threads", "-t", type=int, default=4, help="Number of threads")
    p.add_argument("--temp", type=float, default=0.7, help="Sampling temperature")
    p.add_argument("--max-tokens", type=int, default=512, help="Maximum tokens to generate per response")
    args = p.parse_args()

    stream_chat(args.model, n_threads=args.threads, temperature=args.temp, max_tokens=args.max_tokens)


if __name__ == "__main__":
    main()
