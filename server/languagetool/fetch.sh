#!/bin/bash
# Кладёт LanguageTool в папку $1: сначала скачивает и сверяет каждый файл, потом меняет старую версию на новую.
# Список jars.sha256: languagetool-server 6.8 без пакета всех языков, language-de, а es, ca и pt сервер требует при запуске.
set -euo pipefail
here=$(cd "$(dirname "$0")" && pwd)
target=${1:?Укажите папку}
want=$(cat "$here/jars.sha256" "$here"/rules/org/languagetool/rules/de/* "$here/languagetool.properties" | sha256sum | cut -d' ' -f1)
[ "$(cat "$target/version" 2> /dev/null)" != "$want" ] || exit 0
mkdir -p "$(dirname "$target")"
new=$(mktemp -d "$(dirname "$target")/languagetool.XXXXXX")
trap 'rm -rf "$new"' EXIT
mkdir "$new/jars"
# Одно соединение на все файлы: на много быстрых запросов Maven Central отвечает отказом 429.
sed -E 's#^[^ ]+  (.*)$#url = "https://repo1.maven.org/maven2/\1"\noutput = "\1"#' "$here/jars.sha256" > "$new/list"
(cd "$new/jars" && curl -fsS --retry 6 --retry-delay 10 --create-dirs -K ../list)
rm "$new/list"
(cd "$new/jars" && sha256sum -c --quiet "$here/jars.sha256")
find "$new/jars" -mindepth 2 -name '*.jar' -exec mv -t "$new/jars" {} +
find "$new/jars" -mindepth 1 -type d -delete
cp -r "$here/rules" "$here/languagetool.properties" "$new/"
echo "$want" > "$new/version"
chmod -R u=rwX,go=rX "$new"
rm -rf "$target"
mv "$new" "$target"
trap - EXIT
