#!/bin/bash
# Runs on the test server as root: empties the test school and fills it with invented people.
# reset.php stops at a school that is open or keeps real money.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
export MOODLE=${MOODLE:-/var/www/moodle}
NIKA_PASSWORD=$(sed -n 's/^Тестовые люди.*пароль //p' "${ACCESS:-/root/school-access.txt}")
[ -n "$NIKA_PASSWORD" ] || { echo 'This server has no invented people.' >&2; exit 1; }
export NIKA_PASSWORD
folder=$(mktemp -d)
trap 'rm -rf "$folder"' EXIT
cp "$here/reset.php" "$here/demo.php" "$here/authors.php" "$folder"
chmod -R go=rX "$folder"
cd /tmp
as() { runuser -u www-data -- "$@"; }
as php "$folder/reset.php"
as php "$MOODLE/public/local/nika/cli/setup.php" --demo | tail -3
as php "$folder/demo.php" > /dev/null
as php "$folder/authors.php"
touch "${FILLED:-/root/.school-demo}"
