#!/bin/sh
# Start AI Safe Space Driven Analysis Production.
# From the downloaded project folder:
#   chmod +x safe-space.sh
#   ./safe-space.sh
# Logins are in LOGINS.md.

set -eu

ROOT=$(CDPATH= cd -- "$(dirname "$0")" && pwd)
if [ ! -f "$ROOT/htdocs/index.php" ]; then
    echo "This script must stay inside the project folder (next to htdocs/)." >&2
    exit 1
fi

cd "$ROOT"
echo "Open http://127.0.0.1:8765"
echo "Logins are listed in LOGINS.md"
exec php -d expose_php=0 -d display_errors=0 -d log_errors=1 -S 127.0.0.1:8765 -t htdocs
