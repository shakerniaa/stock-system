"""
Cooperation price list «LAPTAP SETAREGAN» (Downloads/4.pdf, 2026-12-06).
Prices are the supplier's, in million toman; None = the supplier left the
price blank (those rows are not imported). Row numbers are the PDF's.

Each row: (row, brand, family, model, cpu, ram_gb, ssd_gb, display, gpu, price)
"""
ROWS = [
    # --------------------------------------------------------------- Dell
    (1,  'Dell', 'Vostro', '3500', 'i5 11', 8, 256, '15.6', 'Intel', 80),
    (2,  'Dell', 'Latitude', '7520', 'i5 11', 16, 256, '15.6', 'Intel', 95),
    (3,  'Dell', 'Latitude', 'E5550', 'i7 5', 8, 256, '15.6', 'Intel', None),
    (4,  'Dell', 'Latitude', '5501', 'i7-H 9', 8, 256, '15.6 touch', '2GB', None),
    (5,  'Dell', 'Latitude', '5540', 'i5 13', 8, 256, '15.6', 'Intel', 105),
    (6,  'Dell', 'Latitude', '5510', 'i7 10', 8, 256, '15.6', 'Intel', None),
    (7,  'Dell', 'Latitude', '5530', 'i5 12', 8, 256, '15.6', 'Intel', 95),
    (8,  'Dell', 'Latitude', '5510', 'i5 10', 8, 256, '15.6', 'Intel', None),
    (9,  'Dell', 'Latitude', '5520', 'i5 11', 8, 256, '15.6', 'Intel', 85),
    (10, 'Dell', 'Latitude', '5520', 'i7 11', 8, 256, '15.6', 'Intel', 95),
    (11, 'Dell', 'Inspiron', '3511', 'i5 11', 8, 256, '15.6', 'Intel', 70),
    (12, 'Dell', 'Latitude', '5420', 'i7 11', 8, 256, '14', 'Intel', 80),
    (13, 'Dell', 'Latitude', '5420', 'i5 11', 8, 256, '14', 'Intel', 70),
    (14, 'Dell', 'Latitude', '5420', 'i3 11', 8, 256, '14', 'Intel', 60),
    (15, 'Dell', 'Latitude', '5410', 'i5 10', 8, 256, '14', 'Intel', 65),
    (16, 'Dell', 'Latitude', '5411', 'i7 10', 8, 256, '14', 'Intel', 70),
    (17, 'Dell', 'Latitude', '7420', 'i5 11', 16, 256, '14', 'Intel', 80),
    (18, 'Dell', 'Latitude', '7320', 'i5 11', 16, 256, '13', 'Intel', 75),
    (19, 'Dell', 'Latitude', '5430', 'i7 12', 8, 256, '14', 'Intel', 88),
    (20, 'Dell', 'XPS', '15 9500', 'i7 10', 16, 512, '15.6', 'GTX 1650 Ti 4GB', 180),
    (21, 'Dell', 'XPS', '15 9510', 'i7 11', 16, 512, '15.6', 'RTX 3050 Ti 4GB', 200),
    (22, 'Dell', 'XPS', '15 7590', 'i7 9', 16, 512, '15.6', 'GTX 1650 Ti 4GB', 160),
    (23, 'Dell', 'XPS', '13 9360', 'i7 7', 16, 512, '13 touch', 'Intel', 105),
    (24, 'Dell', 'XPS', '13 9360', 'i5 7', 8, 256, '13 touch', 'Intel', 80),
    (25, 'Dell', 'XPS', '13 9380', 'i5 8', 16, 256, '13', 'Intel', 95),
    (26, 'Dell', 'XPS', '13 9305', 'i7 11', 8, 256, '13', 'Intel', 110),
    (27, 'Dell', 'XPS', '13 9305', 'i7 11', 16, 512, '13', 'Intel', 130),
    (28, 'Dell', 'Precision', '5520', 'i7 6820HQ', 16, 512, '15.6', 'M1200 4GB', None),
    (29, 'Dell', 'Precision', '5520', 'i7 7820HQ', 16, 512, '15.6', 'M1200 4GB', 110),
    (30, 'Dell', 'Precision', '5520', 'i7 6820HQ', 16, 512, '15.6', 'M1200 4GB', 100),
    (31, 'Dell', 'Precision', '5540', 'Xeon E-2276M', 16, 512, '15.6', 'T1000 4GB', 155),
    (32, 'Dell', 'Precision', '5550', 'Xeon W-10855M', 16, 512, '15.6 touch', 'T1000/T2000 4GB', 165),
    (33, 'Dell', 'Precision', '5550', 'i7 10850H', 16, 512, '15.6', 'T1000 4GB', 175),
    (34, 'Dell', 'Precision', '7560', 'i7 11850H', 16, 512, '15.6', 'RTX A4000 8GB', 220),
    (35, 'Dell', 'Precision', '7560', 'Xeon W-11955M', 16, 512, '15.6', 'RTX A5000 16GB', 250),
    (36, 'Dell', 'Precision', '5560', 'Xeon W-11955M', 16, 512, '15.6 touch 4K', 'RTX A2000 4GB', 200),
    (37, 'Dell', 'Precision', '5570', 'i7 12800H', 16, 512, '15.6 touch 4K', 'RTX A1000 4GB', 230),
    (38, 'Dell', 'Precision', '5570', 'i7 12800H', 16, 512, '15.6 touch 4K', 'RTX A2000 8GB', 250),
    (39, 'Dell', 'Precision', '5770', 'i7 12800H', 16, 512, '17', 'RTX A2000 8GB', 260),
    (40, 'Dell', 'Precision', '5680', 'i7 13800H', 32, 512, '16', 'RTX 2000 Ada 8GB', 390),
    (41, 'Dell', 'Precision', '5540', 'i7 9750H', 16, 512, '15.6', 'T1000 4GB', 150),
    (42, 'Dell', 'Precision', '5540', 'i9 9880H', 16, 512, '15.6', 'T2000 4GB', 165),
    # ------------------------------------------------------------ Lenovo
    (45, 'Lenovo', 'ThinkPad', 'L15 Gen 1', 'Ryzen 7 PRO 4750U', 8, 256, '15.6', 'Vega', 75),
    (46, 'Lenovo', 'ThinkPad', 'E15 Gen 1', 'i5 10', 8, 256, '15.6', 'Intel', 75),
    (47, 'Lenovo', 'ThinkPad', 'E15 Gen 2', 'i5 11', 8, 256, '15.6', 'Intel', 85),
    (48, 'Lenovo', 'ThinkPad', 'E15 Gen 2', 'i5 11', 8, 256, '15.6', 'Intel', 80),   # listed as plain "E15"
    (49, 'Lenovo', 'ThinkPad', 'E15 Gen 2', 'i7 11', 8, 256, '15.6', 'Intel', 85),   # listed as plain "E15"
    (50, 'Lenovo', '?', '15 G2', 'i7 11', 8, 256, '15.6', 'Intel', 99),              # ambiguous model name
    (51, 'Lenovo', 'ThinkPad', 'E480', 'i7 8', 8, 256, '14', '2GB', 68),
    (52, 'Lenovo', 'ThinkPad', 'E470', 'i7 7', 8, 256, '14', '2GB', 63),
    # ---------------------------------------------------------------- HP
    (55, 'HP', 'EliteBook', '850 G7', 'i7 10', 8, 256, '15.6', 'Intel', 103),
    (56, 'HP', 'ProBook', '450 G9', 'i5 12', 8, 256, '15.6', 'Intel', 105),
    (57, 'HP', 'ProBook', '450 G10', 'i5 13', 8, 256, '15.6', 'Intel', 113),
    (58, 'HP', 'ProBook', '455 G9', 'Ryzen 7', 8, 256, '15.6', 'Vega', 99),
    (59, 'HP', 'ProBook', '450 G7', 'i5 10', 8, 256, '15.6', 'Intel', 90),
    (60, 'HP', 'ProBook', '450 G7', 'i7 10', 8, 256, '15.6', '2GB', 99),
    (61, 'HP', 'Pavilion', '15-cs', 'i5 10', 8, 256, '15.6 touch', 'Intel', None),
    (62, 'HP', 'ProBook', '440 G7', 'i5 10', 8, 256, '14', 'Intel', 76),
    (63, 'HP', 'EliteBook', '830 G5', 'i7 8', 8, 256, '13.3', 'Intel', 76),
    (64, 'HP', 'EliteBook', '840 G8', 'i5 11', 8, 256, '14', 'Intel', 83),
    (65, 'HP', 'ZBook', 'Power G7', 'i7 10 H', 16, 512, '15.6', 'T2000 4GB', 165),
    (66, 'HP', 'ZBook', 'Power G9', 'i7 12 H', 16, 512, '15.6', 'RTX A1000 4GB', 215),
    (67, 'HP', 'ZBook', 'Firefly G7', 'i7 10 U', 16, 512, '15.6', 'P520 4GB', 165),
    (68, 'HP', 'ZBook', 'Firefly G8', 'i7 11 G', 16, 512, '15.6', 'T500 4GB', 175),
    (69, 'HP', 'ZBook', 'Fury G7', 'i7 10 H', 16, 512, '15.6', 'T2000 4GB', 170),
    (70, 'HP', 'ZBook', 'Fury G8', 'i7 11 H', 16, 512, '15.6', 'T1200 4GB', 180),
    (71, 'HP', 'ZBook', 'Fury G8', 'i7 11 H', 16, 512, '15.6', 'RTX A2000 4GB', 185),
]
