"""
2026-12-03 maintenance bundle for products that were on the site before
the catalog tool (hand-made by the owner):

* upgrade surcharges brought in line with today's RAM / SSD prices
  (see models.py), base prices untouched;
* the line about visiting the shop in Neyshabur removed — the owner wants
  the store presented as an online shop.
"""
from models import UP_1T, UP_512, UP_RAM16, UP_RAM16_DDR3L

MODELS = []
PRICE_UPDATES = []

DDR4_DELTAS = {
    'ram': {'۱۶ گیگابایت': UP_RAM16},
    'ذخیرهسازی': {'512GB SSD': UP_512, '1TB SSD': UP_1T},
}

NEYSHABUR = [
    ['<li>امکان مراجعه حضوری به فروشگاه در نیشابور</li>', ''],
    ['امکان مراجعه حضوری به فروشگاه در نیشابور', 'پشتیبانی و مشاوره پس از خرید'],
    [' در نیشابور', ''],
    [' نیشابور', ''],
]

EXTRA = (
    # Variable products: new surcharges, same base price.
    [{'mode': 'price', 'match': {'id': pid}, 'name': name, 'price_deltas': DDR4_DELTAS}
     for pid, name in ((38, 'HP EliteBook 845 G8'), (138, 'Lenovo ThinkPad T470'), (114, 'HP ProBook 445R G6'))]
    + [{'mode': 'price', 'match': {'id': 191}, 'name': 'Lenovo ThinkPad W550s (DDR3L)',
        'price_deltas': {'ram': {'۱۶ گیگابایت': UP_RAM16_DDR3L}, 'ذخیرهسازی': {'512GB SSD': UP_512}}}]
    # Text clean-up on every older product.
    + [{'mode': 'patch', 'match': {'id': pid}, 'name': f'#{pid}', 'replace': NEYSHABUR}
       for pid in (38, 114, 138, 159, 172, 191, 208)]
)
