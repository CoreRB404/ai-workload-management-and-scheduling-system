"""Simple CLI client that talks to the local `openai_server.py`.

Usage:
  - Start server: set OPENAI_API_KEY and run `uvicorn scripts.openai_server:app --host 127.0.0.1 --port 8001`
  - Run this CLI: `python scripts/openai_cli.py`
"""
import os
import requests

SERVER = os.getenv("OPENAI_SERVER_URL", "http://127.0.0.1:8001")


def chat_once(user_text, system_msg=None):
    messages = []
    if system_msg:
        messages.append({"role": "system", "content": system_msg})
    messages.append({"role": "user", "content": user_text})

    resp = requests.post(SERVER + "/chat", json={"messages": messages})
    resp.raise_for_status()
    data = resp.json()
    return data.get("reply")


def main():
    print("Chat CLI — connect to", SERVER)
    system_msg = input("Optional system message (enter for none): ").strip() or None
    while True:
        try:
            text = input("\nYou: ").strip()
            if not text:
                continue
            if text.lower() in {"quit", "exit"}:
                break
            reply = chat_once(text, system_msg)
            print("\nAssistant:", reply)
        except KeyboardInterrupt:
            break
        except Exception as e:
            print("Error:", e)


if __name__ == '__main__':
    main()
