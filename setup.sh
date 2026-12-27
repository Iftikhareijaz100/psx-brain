#!/bin/bash
# Run once in a fresh cloud session: the tests expect the code at /home/claude/site
set -e
R="$(cd "$(dirname "$0")" && pwd)"
mkdir -p /home/claude
[ -e /home/claude/site ] || ln -s "$R" /home/claude/site
[ -e /home/claude/watch ] || ln -s "$R/watch" /home/claude/watch
cp "$R/testdata/coins.json" /tmp/coins.json
php -v | head -1
pip install playwright==1.63.0 --break-system-packages -q && { ls /opt/pw-browsers/chromium* >/dev/null 2>&1 || python3 -m playwright install --with-deps chromium; } || echo "Page tests need Playwright + Chromium; server tests (php t_*.php) work without it."
