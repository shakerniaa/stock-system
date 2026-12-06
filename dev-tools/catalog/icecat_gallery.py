"""
Official manufacturer gallery images from Open Icecat (the product-content
feed manufacturers publish for retailers).

    python3 icecat_gallery.py <out_dir> <key> <icecat_id>[,<icecat_id>…] [max]

Picks, among the given Icecat products, the one with the most usable
gallery shots, and downloads up to `max` of them (default 6) as
<key>-raw-N.jpg. Port-strip banners and extreme aspect ratios are skipped;
square-photo.php --strict later drops anything that isn't on white.
"""
import json
import os
import sys
import urllib.request

API = 'https://live.icecat.biz/api/?UserName=openIcecat-live&Language=en&icecat_id={}'


def gallery(icecat_id):
    req = urllib.request.Request(API.format(icecat_id), headers={'User-Agent': 'Mozilla/5.0'})
    try:
        data = json.load(urllib.request.urlopen(req, timeout=30))
    except Exception:
        return '', []
    d = data.get('data') or {}
    title = (d.get('GeneralInfo') or {}).get('Title', '')
    pics = []
    for g in d.get('Gallery') or []:
        w, h = int(g.get('PicWidth') or 0), int(g.get('PicHeight') or 0)
        url = g.get('Pic') or g.get('Pic500x500')
        if url and w >= int(os.environ.get('MINW', '800')) and h and 0.9 <= w / h <= 2.3:
            pics.append(url)
    return title, pics


def main():
    out, key, ids = sys.argv[1], sys.argv[2], sys.argv[3].split(',')
    limit = int(sys.argv[4]) if len(sys.argv) > 4 else 6
    best = max(((i,) + gallery(i) for i in ids), key=lambda r: len(r[2]))
    print(f'{key}: icecat {best[0]} "{best[1][:70]}" usable={len(best[2])}')
    os.makedirs(out, exist_ok=True)
    for n, url in enumerate(best[2][:limit + 4], 1):
        req = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0'})
        with open(os.path.join(out, f'{key}-raw-{n}.jpg'), 'wb') as f:
            f.write(urllib.request.urlopen(req, timeout=60).read())


if __name__ == '__main__':
    main()
