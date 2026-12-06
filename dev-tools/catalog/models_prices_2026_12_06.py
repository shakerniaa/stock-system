"""
2026-12-06: new prices for the older, hand-made products whose price had
not moved since October/November. Market data: Torob, 2026-12-03 (the
site blocked further lookups with a CAPTCHA after that).

  id   product                     was -> now (million toman)
  159  iMac 2015 A1418               60 -> 78   (owner's number)
  172  ProBook x360 11 G5            38 -> 42   (no comparable listing; +~10%)
  208  iMac 27in A2115 2019/2020    175 -> 225  (market starts at 228)
  114  ProBook 445R G6               54 -> 62   (market 57.7-59 for 8/256)
  138  ThinkPad T470 (i5, 8/256)     49 -> 52   (market 41.8-51.5; i7 62.5)
  191  ThinkPad W550s                54 -> 56   (older than T480 at 53.6)

Variable products (114, 138, 191) take the new number as their base, and
every RAM/SSD combination follows from the surcharges.
"""
MODELS = []
PRICE_UPDATES = []
M = 1_000_000
EXTRA = [
    {'mode': 'price', 'match': {'id': pid}, 'name': name, 'base_price': price * M}
    for pid, name, price in (
        (159, 'iMac 2015 A1418', 78),
        (172, 'ProBook x360 11 G5', 42),
        (208, 'iMac 27 A2115', 225),
        (114, 'ProBook 445R G6', 62),
        (138, 'ThinkPad T470', 52),
        (191, 'ThinkPad W550s', 56),
    )
]
