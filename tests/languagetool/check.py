"""Checks the rules on cases.txt against a running LanguageTool: python3 check.py http://127.0.0.1:8081"""
import json, os, sys, urllib.parse, urllib.request

ask = urllib.request.build_opener(urllib.request.ProxyHandler({}))
bad = total = 0
for line in open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'cases.txt'), encoding='utf-8'):
    if line.startswith('#') or not line.strip():
        continue
    rule, text = (part.strip() for part in line.split(' | '))
    data = urllib.parse.urlencode({'language': 'de-DE', 'text': text}).encode()
    found = [m['rule']['id'] for m in json.load(ask.open(sys.argv[1] + '/v2/check', data, 60))['matches']]
    total += 1
    if (rule not in found) if rule != '-' else found:
        bad += 1
        print(f'{rule} | {text} -> {found}')
print(f'{total - bad} of {total} sentences are right')
sys.exit(1 if bad else 0)
