#!/usr/bin/env bash
# Zips the plugin for upload (Plugins → Add New → Upload Plugin).
set -euo pipefail
cd "$(dirname "$0")"
OUT="../seo-autopilot-$(date +%Y%m%d).zip"
rm -f "$OUT"
cd .. && zip -qr "${OUT#../}" seo-autopilot -x '*.DS_Store' 'seo-autopilot/make-zip.sh' 'seo-autopilot/README.md'
ls -lh "${OUT#../}"
