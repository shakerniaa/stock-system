"""
Torob (no API key needed) market check for a cooperation price list.

    python3 torob_check.py list_2026_12_06 <out.json>

For each priced row it searches «<brand> <family> <model> استوک», keeps the
results whose title carries the model number and a matching CPU class and
(when the title says so) RAM/SSD sizes that agree, and records the cheapest
few. Titles are noisy (new vs stock, bundles), so the numbers are a guide
for the owner's profit rule, not an oracle.
"""
import importlib
import json
import re
import subprocess
import sys
import urllib.parse

FA = str.maketrans('۰۱۲۳۴۵۶۷۸۹٫', '0123456789.')


def fetch(q):
    url = 'https://api.torob.com/v4/base-product/search/?q=' + urllib.parse.quote(q) + '&page=0&sort=popularity&size=48'
    out = subprocess.run(['curl', '-s', '-m', '25', '-A', 'Mozilla/5.0', url], capture_output=True, text=True).stdout
    try:
        return json.loads(out).get('results', [])
    except Exception:
        return []


def norm(s):
    return re.sub(r'[\s\-_/]+', '', s.translate(FA).lower())


def cpu_ok(name, cpu):
    n = name.translate(FA).lower()
    c = cpu.lower()
    if c.startswith('xeon'):
        return 'xeon' in n
    if c.startswith('ryzen'):
        return 'ryzen' in n or 'رایزن' in n
    cls = re.match(r'i([3579])', c)
    if cls:
        return bool(re.search(r'(core\s*)?i\s?-?%s\b' % cls.group(1), n)) or ('core i' + cls.group(1)) in n
    return True


def ram_ssd_ok(name, ram, ssd):
    n = name.translate(FA).lower()
    ok = True
    m = re.search(r'(\d+)\s*(?:gb|گیگ)[^\d]{0,12}(?:ram|رم)|(?:ram|رم)[^\d]{0,12}(\d+)', n)
    if m:
        got = int(m.group(1) or m.group(2))
        if got in (4, 8, 12, 16, 32, 64) and got != ram:
            ok = False
    return ok


def main():
    mod = importlib.import_module(sys.argv[1])
    res = []
    for row, brand, family, model, cpu, ram, ssd, disp, gpu, price in mod.ROWS:
        if price is None or family == '?':
            continue
        q = f'{brand} {family} {model} استوک'
        rs = fetch(q)
        key = norm(model.replace('Gen ', 'g').replace('Gen', 'g'))
        hits = []
        for r in rs:
            name = r.get('name1') or ''
            nn = norm(name)
            mkey = norm(re.sub(r'^\d+\s*', '', model)) if brand == 'Dell' and family == 'XPS' else key
            if mkey not in nn:
                continue
            if not cpu_ok(name, cpu) or not ram_ssd_ok(name, ram, ssd):
                continue
            p = r.get('price')
            if p:
                hits.append((int(p), name))
        hits.sort()
        res.append({'row': row, 'q': q, 'supplier': price, 'hits': hits[:5], 'n': len(hits)})
        mn = hits[0][0] / 1e6 if hits else None
        print(f'{row:>3} {brand} {family} {model} {cpu} {ram}/{ssd}: supplier {price}M | torob min {mn} (n={len(hits)})')
    json.dump(res, open(sys.argv[2], 'w'), ensure_ascii=False, indent=1)


if __name__ == '__main__':
    main()
