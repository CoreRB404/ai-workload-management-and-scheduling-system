# Temporarily sharing your local app (public link)

This document explains easy ways to expose your local XAMPP app (e.g. http://localhost/cccc - Copy) to other devices using a temporary public URL. Use with caution — exposing your local server to the public can be a security risk. Stop tunnels when not needed.

## Quick checklist
- Make sure Apache (XAMPP) is running and your site works locally (http://localhost/ or http://localhost:80).
- Confirm which port Apache is using (default 80, sometimes 8080).

## Option A — ngrok (recommended)
1. Sign up at https://ngrok.com and get a free account.
2. Download ngrok for Windows and place `ngrok.exe` in the project root `C:\xampp\htdocs\cccc - Copy\` or any folder in your PATH.
3. Either run `ngrok.exe authtoken <YOUR_TOKEN>` once, or pass it to the script.

From PowerShell (recommended):

```powershell
# Start tunnel for port 80 and save the public url
.
\tools\start-ngrok.ps1 -Port 80 -NgrokExePath "./ngrok.exe" -AuthToken "YOUR_TOKEN"
# The script writes .ngrok-url.txt with the public URL
Get-Content .\tools\.ngrok-url.txt
```

Alternative manual command:

```powershell
./ngrok.exe http 80
# The CLI shows the public https://... URL
```

Notes:
- ngrok gives HTTP and HTTPS URLs.
- Free plan has some limitations (session timeouts, no reserved subdomains for free plan).
- Use ngrok's HTTP Basic Auth feature to protect your site, or add app-level auth.

## Option B — localtunnel (no account required)
1. Install Node.js (https://nodejs.org/).
2. Install the CLI: `npm i -g localtunnel`.
3. Run from your project root:

```powershell
# Start localtunnel
.\tools\start-localtunnel.ps1 -Port 80 -Subdomain "my-subdomain"  # subdomain optional
```

localtunnel prints a shareable URL in the console (e.g. https://my-subdomain.loca.lt).

## Option C — More persistent/secure options
- Cloudflare Tunnel (requires a domain on Cloudflare) — see https://developers.cloudflare.com/cloudflare-one/connections/connect-apps/
- Tailscale + Tailscale Serve — creates private network access (requires Tailscale account and installation)

## Security & troubleshooting
- If the public URL serves a part of your app that changes server-side behavior, be careful.
- If things fail, check:
  - Is Apache running and reachable locally? (http://127.0.0.1:80)
  - Is firewall blocking outbound connections for the tunnel tool?
  - Is the chosen port correct (80 vs 8080)?

## When finished
- Stop the tunnel processes and delete any temporary files (e.g., `.ngrok-url.txt`).
- Revoke ngrok authtoken if it was temporarily used on a public PC.

---
If you'd like, I can: create an even more automated PowerShell helper, or show how to protect your site with a quick Basic Auth proxy; tell me which option you prefer and I'll add it.