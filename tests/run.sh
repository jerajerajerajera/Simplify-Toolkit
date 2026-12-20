#!/usr/bin/env bash
# Runs every check that needs no panel: php -l, the unit tests, the translations and the Pelican Hub checks.
set -euo pipefail
cd "$(dirname "$0")/.."
find $(ls -d src tests resources lang database 2>/dev/null) -name '*.php' -print0 | xargs -0 -n1 php -l >/dev/null
php tests/server-kind.php
php tests/game-settings.php
php tests/server-icon.php
php tests/modpack.php
php tests/pack-versions.php
php tests/server-software.php
bash tests/loader-files.sh
php tests/sources.php
php tests/start-check.php
php tests/status-ping.php
php tests/game-status.php
php tests/theme-tokens.php
php tests/theme-hooks.php
php tests/game-kind.php
php tests/counter-plugins.php
php tests/addon.php
php tests/automatic-backups.php
php tests/lang.php
php tests/koppelingen.php
php tests/hidden-actions.php
node tests/unsaved-standalone.cjs
python3 tests/hub-check.py
bash tests/secrets.sh
# What a download of the repository holds (the Hub's zip): every file the plugin runs on, nothing of the tests or docs.
archive="$(git archive HEAD 2>/dev/null | tar -t 2>/dev/null || true)"
if [ -n "$archive" ]; then
    for need in plugin.json README.md LICENSE.md src/ resources/ lang/ database/; do
        grep -q "^$need" <<<"$archive" || { echo "FAIL the repository download misses $need"; exit 1; }
    done
    if grep -qE '^(docs|tests|scripts|\.github)/' <<<"$archive"; then echo "FAIL the repository download still holds docs, tests, scripts or .github"; exit 1; fi
    echo "PASS the repository download holds the plugin without docs, tests, scripts and .github"
fi
