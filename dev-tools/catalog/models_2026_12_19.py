"""
2026-12-19: Dell Latitude 7320 re-import with the right photos. The first
import used the 7320 *Detachable* (tablet) pictures; these are the clamshell
13.3" ones (Icecat 92050493). Price/supplier follow the 12-15 Setaregan list.
"""
import models_2026_12_06 as _m

MODELS = []
for x in _m.MODELS:
    if x['key'] == 'dell-latitude-7320':
        MODELS.append(dict(x, price=87, supplier=72))
PRICE_UPDATES = []
SUPPLIER_NAME = _m.SUPPLIER_NAME
