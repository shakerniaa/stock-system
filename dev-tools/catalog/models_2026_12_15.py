"""
2026-12-15: new «LAPTAP SETAREGAN» list (Downloads/7.pdf, dated 2026-12-13)
against the 12-06 list. Every model in it is already on the site, so this
only re-prices. Owner's rule kept: supplier + 15M (the three rows that were
+20 stay +20). Rows whose supplier price did not move are not touched.
Each tuple: (sku, label, new supplier price, new site price) in million toman.
Variable CPU surcharges follow the new gap between the supplier's i5/i7 rows.
"""
MODELS = []
PRICE_UPDATES = []
SUPPLIER_NAME = 'LAPTAP SETAREGAN'
M = 1_000_000

ROWS = [
    ('SS-DELL-LATITUDE-5520', 'Dell Latitude 5520', 82, 97, {'cpu': {'Intel Core i5 نسل ۱۱': 0, 'Intel Core i7 نسل ۱۱': 9 * M}}),
    ('SS-DELL-INSPIRON-3511', 'Dell Inspiron 3511', 80, 95, None),
    ('SS-DELL-LATITUDE-5420', 'Dell Latitude 5420', 73, 88, {'cpu': {'Intel Core i5-1145G7': 0, 'Intel Core i7-1185G7': 7 * M}}),
    ('SS-DELL-LATITUDE-5410', 'Dell Latitude 5410', 67, 82, None),
    ('SS-DELL-LATITUDE-5411', 'Dell Latitude 5411', 75, 95, None),
    ('SS-DELL-LATITUDE-7420', 'Dell Latitude 7420', 75, 90, None),
    ('SS-DELL-LATITUDE-7320', 'Dell Latitude 7320', 72, 87, None),
    ('SS-DELL-XPS-15-9500', 'Dell XPS 15 9500', 175, 190, None),
    ('SS-DELL-XPS-15-9510', 'Dell XPS 15 9510', 199, 214, None),
    ('SS-DELL-XPS-15-7590', 'Dell XPS 15 7590', 145, 160, None),
    ('SS-DELL-XPS-13-9360-I5', 'Dell XPS 13 9360 i5', 70, 85, None),
    ('SS-DELL-XPS-13-9380', 'Dell XPS 13 9380', 85, 100, None),
    ('SS-DELL-XPS-13-9305-8-256', 'Dell XPS 13 9305 8/256', 99, 114, None),
    ('SS-DELL-XPS-13-9305-16-512', 'Dell XPS 13 9305 16/512', 120, 135, None),
    ('SS-DELL-PRECISION-5540', 'Dell Precision 5540', 150, 160, None),   # list now has only the Xeon row at 150 (was 155); i7-9750H row gone -> -5M on both
    ('SS-DELL-PRECISION-5550', 'Dell Precision 5550', 160, 175, None),   # Xeon 160 (was 165), i7 170 (was 175): both -5M, gap unchanged
    ('SS-DELL-PRECISION-5560', 'Dell Precision 5560', 190, 205, None),
    ('SS-DELL-PRECISION-5680', 'Dell Precision 5680', 365, 380, None),
    ('SS-LENOVO-THINKPAD-L15-GEN1', 'Lenovo ThinkPad L15 Gen 1', 70, 85, None),
    ('SS-LENOVO-THINKPAD-E480', 'Lenovo ThinkPad E480', 65, 80, None),
    ('SS-LENOVO-THINKPAD-E470', 'Lenovo ThinkPad E470', 60, 75, None),
    ('SS-HP-ELITEBOOK-830-G5', 'HP EliteBook 830 G5', 70, 85, None),
]
EXTRA = []
for sku, label, cost, price, deltas in ROWS:
    u = {'mode': 'price', 'match': {'sku': sku}, 'name': label, 'base_price': price * M,
         'supplier': {'name': SUPPLIER_NAME, 'price': cost * M}}
    if deltas:
        u['price_deltas'] = deltas
    EXTRA.append(u)
