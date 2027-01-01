#!/bin/bash
# Installs the demonstration, starts the video server and the website, walks through the school in Chrome.
# Expects what prepare.sh has left. The password exists only for this run.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
logs=$(dirname "$DATA")
NIKA_PASSWORD=$(openssl rand -hex 8)
export NIKA_PASSWORD
secret=$(openssl rand -hex 24)

cd "$MOODLE"
php admin/cli/install_database.php --agree-license --lang=en --fullname='Deutsch mit Alyona' --shortname='Deutsch mit Alyona' \
    --adminpass="$NIKA_PASSWORD" --adminemail=admin@example.invalid > "$logs/install.log"
php public/local/nika/cli/setup.php --demo
for setting in videourl=ws://localhost:7880 videokey=ci "videosecret=$secret" pronunciationurl=http://127.0.0.1:8095; do
    php admin/cli/cfg.php --component=local_nika --name="${setting%%=*}" --set="${setting#*=}"
done
php "$here/demo.php" | tail -1

curl -fsSL -o /tmp/livekit.tgz "https://github.com/livekit/livekit/releases/download/v$LIVEKIT/livekit_${LIVEKIT}_linux_amd64.tar.gz"
echo "$LIVEKIT_SHA  /tmp/livekit.tgz" | sha256sum -c
tar -xzf /tmp/livekit.tgz -C /tmp livekit-server
cat > /tmp/livekit.yaml <<YAML
port: 7880
bind_addresses: ["127.0.0.1"]
rtc:
  tcp_port: 7881
  port_range_start: 50000
  port_range_end: 50100
  use_external_ip: false
  node_ip: 127.0.0.1
  interfaces:
    includes: [lo]
  enable_loopback_candidate: true
room:
  max_participants: 8
keys:
  ci: $secret
YAML
bash "$here/../../server/languagetool/fetch.sh" "${LANGUAGETOOL:-/tmp/school-languagetool/languagetool}"
(cd "${LANGUAGETOOL:-/tmp/school-languagetool/languagetool}" &&
    exec java -Xmx600m -XX:+UseSerialGC -cp 'rules:jars/*' org.languagetool.server.HTTPServer --port 8081 --config languagetool.properties) > "$logs/languagetool.log" 2>&1 &
php admin/cli/cfg.php --component=assignfeedback_nika --name=url --set=http://127.0.0.1:8081
/tmp/livekit-server --config /tmp/livekit.yaml > "$logs/livekit.log" 2>&1 &
# The real model is too large for every run, .github/workflows/pronunciation.yml checks it.
python3 "$here/../../server/pronunciation/fake.py" > "$logs/pronunciation.log" 2>&1 &
PHP_CLI_SERVER_WORKERS=8 php -d max_input_vars=6000 -S localhost:8080 -t public > "$logs/web.log" 2>&1 &
sleep 5

cd "$here"
npm ci --no-audit --no-fund
# The first check loads the dictionaries and can take longer than the 9 seconds LanguageTool allows, so warm it up as its service does.
curl -fsS -o /dev/null --retry 30 --retry-delay 1 --retry-all-errors -d language=de-DE -d 'text=Heute ich gehe in die Schule.' http://127.0.0.1:8081/v2/check
python3 ../languagetool/check.py http://127.0.0.1:8081
node journey.js
node expel.js
php race.php
VIDEO_SECRET=$secret bash talk.sh
