#!/bin/bash
# Fetches what the speaking partner hears and speaks with: bash models.sh FOLDER. Files that are there already stay.
# Hearing: NVIDIA stt_de_fastconformer_hybrid_large_pc, CC-BY-4.0, converted by k2-fsa/sherpa-onnx.
# Voice: Thorsten (medium) of rhasspy/piper-voices, recordings by Thorsten Müller, CC0.
set -euo pipefail
folder=$1
hear=https://github.com/k2-fsa/sherpa-onnx/releases/download/asr-models/sherpa-onnx-nemo-stt_de_fastconformer_hybrid_large_pc-int8.tar.bz2
voice=https://huggingface.co/rhasspy/piper-voices/resolve/8d2c956a41f53fda9e69322732b123196795ab29/de/de_DE/thorsten/medium/de_DE-thorsten-medium.onnx
check() {
    (cd "$1" && sha256sum -c --quiet - 2> /dev/null <<'SUMS'
fcf42d4fd55b42b0b11fed368b04467f0a636a52f44bcacd3f4667697c26e259  hear.onnx
abb1136142604d6d1766ad5060bd4f4b1048d7a096cd094b2d40eec3e666be9f  hear.txt
fd270eb3d1ebf91d763f8a0f949b1b1bebdfefaea18c3aaf8577dd34536e064f  voice.onnx
e5bb7410dcbbcc0be6f4544f6bc66612b315ab5cb3099ec44bb46d860bc7cca9  voice.onnx.json
SUMS
    )
}
! [ -d "$folder" ] || ! check "$folder" || exit 0
mkdir -p "$folder"
new=$(mktemp -d "$folder/.new.XXXX")
trap 'rm -rf "$new"' EXIT
get() { curl -fsSL --retry 3 --connect-timeout 20 -o "$new/$1" "$2"; }
get hear.tar.bz2 "$hear"
python3 - "$new" <<'PY'
import shutil, sys, tarfile
with tarfile.open(f"{sys.argv[1]}/hear.tar.bz2") as pack:
    for member in pack:
        name = {"model.int8.onnx": "hear.onnx", "tokens.txt": "hear.txt"}.get(member.name.rsplit("/", 1)[-1])
        if name and member.isfile():
            with pack.extractfile(member) as source, open(f"{sys.argv[1]}/{name}", "wb") as target:
                shutil.copyfileobj(source, target)
PY
rm "$new/hear.tar.bz2"
get voice.onnx "$voice"
get voice.onnx.json "$voice.json"
check "$new" || { echo "The models of the speaking partner are not the known ones." >&2; exit 1; }
chmod 644 "$new"/*
mv "$new"/* "$folder/"
