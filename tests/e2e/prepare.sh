#!/bin/bash
# Puts a clean Moodle with the plugins of this repository into $MOODLE, files into $DATA.
# The database $DB ("moodle" by default) must run on localhost for the user "moodle" with the password "moodle".
set -euo pipefail
here=$(cd "$(dirname "$0")/../.." && pwd)
git -c advice.detachedHead=false clone -q --depth 1 -b "$MOODLE_TAG" https://github.com/moodle/moodle.git "$MOODLE"
composer install -q --no-interaction --working-dir="$MOODLE"
cp -r "$here/public/." "$MOODLE/public/"
for folder in content sample; do
    [ ! -d "$here/$folder" ] || cp -r "$here/$folder" "$MOODLE/"
done
mkdir -p "$DATA/lang" "$DATA-phpunit"
for lang in ru uk de pl tr ar ro; do
    curl -fsSL -o "/tmp/$lang.zip" "https://download.moodle.org/download.php/direct/langpack/5.3/$lang.zip"
    unzip -q "/tmp/$lang.zip" -d "$DATA/lang"
done
cat > "$MOODLE/config.php" <<PHP
<?php
unset(\$CFG);
global \$CFG;
\$CFG = new stdClass();
\$CFG->dbtype = 'pgsql';
\$CFG->dblibrary = 'native';
\$CFG->dbhost = '127.0.0.1';
\$CFG->dbname = '${DB:-moodle}';
\$CFG->dbuser = 'moodle';
\$CFG->dbpass = 'moodle';
\$CFG->prefix = 'mdl_';
\$CFG->dboptions = [];
\$CFG->wwwroot = 'http://localhost:8080';
\$CFG->dataroot = '$DATA';
\$CFG->directorypermissions = 02777;
\$CFG->phpunit_prefix = 'phu_';
\$CFG->phpunit_dataroot = '$DATA-phpunit';
\$CFG->routerconfigured = false;
\$CFG->noemailever = true;
require_once(__DIR__ . '/lib/setup.php');
PHP
