#!/bin/bash
set -e

echo "==> Web eID Research Demo - macOS Setup"

# 1. Homebrew
if ! command -v brew &>/dev/null; then
    echo "Homebrew not found. Install it first: https://brew.sh"
    exit 1
fi

# 2. PHP
if ! command -v php &>/dev/null; then
    echo "==> Installing PHP..."
    brew install php
fi
echo "PHP: $(php --version | head -1)"

# 3. Composer
if ! command -v composer &>/dev/null; then
    echo "==> Installing Composer..."
    brew install composer
fi
echo "Composer: $(composer --version)"

# 4. PHP dependencies
echo "==> Installing PHP dependencies..."
composer install

# 5. web-eid.js
echo "==> Downloading web-eid.js..."
curl -sL "https://github.com/web-eid/web-eid.js/releases/download/v2.1.0/web-eid.js-v2.1.0.zip" -o /tmp/web-eid.zip
unzip -o /tmp/web-eid.zip -d /tmp/web-eid-extract
cp /tmp/web-eid-extract/es/web-eid.js public/js/web-eid.js
echo "web-eid.js downloaded."

# 6. Bootstrap
echo "==> Downloading Bootstrap..."
curl -sL "https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" -o public/css/bootstrap.min.css
echo "Bootstrap downloaded."

# 7. Caddy
if ! command -v caddy &>/dev/null && [ ! -f ./caddy ]; then
    echo "==> Downloading Caddy..."
    curl -sL "https://caddyserver.com/api/download?os=darwin&arch=arm64" -o caddy
    chmod +x caddy
    echo "Caddy downloaded."
fi

echo ""
echo "==> Setup complete!"
echo ""
echo "Next steps:"
echo "  1. Place your root CA cert in certificates/ (see certificates/README.md)"
echo "  2. In terminal 1 — start PHP:  php -S 127.0.0.1:8181 -t public router.php"
echo "  3. In terminal 2 — start Caddy: ./caddy run  (or: caddy run)"
echo "  4. Open: https://localhost"
