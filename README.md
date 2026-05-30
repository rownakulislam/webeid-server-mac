# Web eID Research Demo — macOS

Research backend for demonstrating native messaging MITM attacks against the Web eID authentication flow. Accepts a custom self-signed CA instead of Estonian CA roots; OCSP disabled.

## Requirements

- macOS 12+
- Homebrew
- Chrome + [Web eID extension](https://chromewebstore.google.com/detail/web-eid/ncibgoaomkmdpilpocfeponihegamlic)
- Web eID native app ([Open-EID](https://installer.id.ee/) or standalone)
- A smart card with an auth cert (see `certificates/README.md`)

## Setup

```bash
chmod +x setup.sh
./setup.sh
```

## Run

Terminal 1 — PHP backend:
```bash
php -S 127.0.0.1:8181 -t public router.php
```

Terminal 2 — HTTPS proxy:
```bash
./caddy run
```

Open **https://localhost** in Chrome.

## What was changed from the official PHP example

| | Official example | This demo |
|---|---|---|
| Trusted CAs | Estonian CA bundle | `certificates/` directory |
| OCSP | Enabled | Disabled |
| Certificate policy check | Blacklist only | Unchanged |
| Origin | `https://localhost` | `https://localhost` |
| Error responses | Opaque strings | JSON with message |

## Architecture

```
Chrome (web-eid extension)
    ↓ native messaging
web-eid native app
    ↓ PC/SC
Smart card (VSC / SoftHSM2 / physical)
    ↓ auth token
https://localhost (Caddy)
    ↓ reverse proxy
127.0.0.1:8181 (PHP built-in server)
    ↓ validates token against certificates/
```
