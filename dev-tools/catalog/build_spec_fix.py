"""
Spec-attribute fix-up bundle (mode "attrs"): adds the taxonomy attributes
that the shop filters and the «مشاورهٔ خرید» assistant read, to products
that only had their specs as text. Prices, text, images and RAM/storage
variations are not touched; attributes a product already has are kept.

    python3 build_spec_fix.py [out_dir]     # then import the zip on the live site
"""
import json
import os
import sys
import zipfile

import build_ecg

HERE = os.path.dirname(os.path.abspath(__file__))
OFFICE = build_ecg.OFFICE

# Older products, matched by id (several have no SKU).
BY_ID = {
    38: [('cpu-gen', ['Ryzen 5000'])],          # EliteBook 845 G8, Ryzen 5 PRO 5650U
    114: [('cpu-gen', ['Ryzen 3000'])],         # ProBook 445R G6, Ryzen 5 3500U
    309: [('cpu-gen', ['Ryzen 3000'])],         # ProBook 445 G6, Ryzen 5 PRO 3500U
    138: [('cpu-gen', ['نسل ۷'])],              # ThinkPad T470, i5-7200U
    191: [('cpu-gen', ['نسل ۵'])],              # ThinkPad W550s, Broadwell
    512: [('device-type', OFFICE)],             # ProDesk 600 G3 SFF
    501: [('device-type', OFFICE)],             # ProDesk 400 G5 SFF
    159: [('device-type', ['اداری/دانشجویی', 'وب گردی'])],                 # iMac 2015
    1060: [('device-type', ['اداری/دانشجویی', 'وب گردی'])],                # iMac 27 A1312
    1063: [('device-type', ['اداری/دانشجویی', 'وب گردی'])],                # iMac 21.5 A1311
    1065: [('device-type', ['اداری/دانشجویی', 'وب گردی'])],                # iMac 20 A1224
    523: [('device-type', ['اداری/دانشجویی', 'طراحی گرافیک'])],            # iMac 4K 2019, i7-8700 + Radeon Pro 555X
    208: [('device-type', ['اداری/دانشجویی', 'طراحی گرافیک'])],            # iMac 5K 2020, i5-10th + Radeon Pro 5300
}


def items():
    out = []
    for m in build_ecg.PRODUCTS:
        attrs = build_ecg.spec_attrs(m)
        if attrs:
            out.append({'mode': 'attrs', 'match': {'sku': 'SS-' + m['key'].upper()}, 'name': m['name'],
                        'attributes': [{'slug': sl, 'values': v} for sl, v in attrs]})
    for pid, attrs in BY_ID.items():
        out.append({'mode': 'attrs', 'match': {'id': pid}, 'attributes': [{'slug': sl, 'values': v} for sl, v in attrs]})
    return out


def build(out_dir):
    os.makedirs(out_dir, exist_ok=True)
    data = {'version': 1, 'products': items()}
    zp = os.path.join(out_dir, 'stocksystem-products.zip')
    with zipfile.ZipFile(zp, 'w', zipfile.ZIP_DEFLATED) as z:
        z.writestr('products.json', json.dumps(data, ensure_ascii=False, indent=1))
    print(len(data['products']), 'products')
    return zp


if __name__ == '__main__':
    print(build(sys.argv[1] if len(sys.argv) > 1 else os.path.join(HERE, 'out', 'bundle-specfix')))
