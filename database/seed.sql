-- ============================================================================
-- Astha Grocery - Sample Seed Data (Local Development / Academic Demo Only)
-- WARNING: Change or remove demo credentials before any public deployment.
-- ============================================================================
-- Demo Accounts (bcrypt hash below matches password: secret):
--   Admin:    admin@asthagrocery.local    / secret
--   Customer: customer@asthagrocery.local / secret
-- Tip: Replace hashes via PHP `password_hash('YourNewPass', PASSWORD_DEFAULT)`
--      before deploying outside your local machine.
-- ============================================================================

USE `astha_grocery`;

INSERT INTO `users` (`name`, `email`, `phone`, `password_hash`, `address`, `role`) VALUES
('Store Admin', 'admin@asthagrocery.local', '01700000001',
 '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
 'Talaimari, Rajshahi', 'admin'),
('Demo Shopper', 'customer@asthagrocery.local', '01700000002',
 '$2y$10$TKh8H1.PfQx37YgCzwiKb.KjNyWgaHb9cbcoQgdIVFlYg7B77UdFm',
 'Shaheb Bazar, Rajshahi', 'customer');

INSERT INTO `categories` (`name`, `slug`, `description`, `image_url`, `is_active`) VALUES
('Fresh Fruits',     'fresh-fruits',     'Seasonal and everyday fresh fruits',         NULL, 1),
('Vegetables',       'vegetables',       'Farm-fresh green and root vegetables',       NULL, 1),
('Dairy & Eggs',     'dairy-eggs',       'Milk, yogurt, butter, and farm eggs',        NULL, 1),
('Rice, Dal & Oil',  'rice-dal-oil',     'Staples for every Bangladeshi kitchen',      NULL, 1),
('Spices & Pantry',  'spices-pantry',    'Cooking spices, salt, sugar, and sauces',    NULL, 1),
('Snacks & Drinks',  'snacks-drinks',    'Biscuits, tea, juice, and quick snacks',     NULL, 1),
('Household Care',   'household-care',   'Cleaning essentials and daily home items',   NULL, 1),
('Meat & Fish',      'meat-fish',        'Fresh poultry, beef, and river fish',        NULL, 1);

INSERT INTO `products`
    (`category_id`, `name`, `slug`, `description`, `unit`, `price`, `discount_price`, `stock_qty`, `image_url`, `is_daily_deal`, `is_best_seller`, `is_active`)
VALUES
-- Fresh Fruits (category_id = 1)
(1, 'Rajshahi Himsagar Mango', 'rajshahi-himsagar-mango', 'Sweet, aromatic seasonal Himsagar mangoes sourced directly from Rajshahi orchards.', '1 kg', 180.00, 155.00, 45, NULL, 1, 1, 1),
(1, 'Sagor Banana',            'sagor-banana',            'Fresh ripe Sagor bananas rich in potassium and natural energy.',                    '12 pcs', 120.00, 105.00, 30, NULL, 0, 1, 1),
(1, 'Green Apple',             'green-apple',             'Crisp imported green apples packed fresh for daily snacking.',                       '1 kg', 340.00, NULL,   20, NULL, 0, 0, 1),

-- Vegetables (category_id = 2)
(2, 'Fresh Potato (Deshi)',    'fresh-potato-deshi',      'Clean, hand-picked local potatoes ideal for curries and fries.',                     '1 kg', 65.00,  55.00,  100, NULL, 1, 1, 1),
(2, 'Red Onion (Deshi)',       'red-onion-deshi',         'Flavorful local red onions for everyday Bangladeshi cooking.',                       '1 kg', 110.00, 95.00,  80,  NULL, 1, 1, 1),
(2, 'Ripe Tomato',             'ripe-tomato',             'Juicy red tomatoes great for salads, chutney, and curries.',                         '500 g', 45.00, NULL,   60,  NULL, 0, 0, 1),

-- Dairy & Eggs (category_id = 3)
(3, 'Fresh Liquid Milk',       'fresh-liquid-milk',       'Pasteurized full-cream fresh milk for tea, desserts, and family nutrition.',         '1 L',  95.00,  88.00,  40,  NULL, 1, 1, 1),
(3, 'Brown Farm Eggs',         'brown-farm-eggs',         'Clean, nutritious farm-fresh brown eggs packed carefully for safe delivery.',        '12 pcs', 165.00, 152.00, 50, NULL, 0, 1, 1),
(3, 'Sweet Curd (Mishti Doi)', 'sweet-curd-mishti-doi',   'Traditional creamy sweet yogurt prepared fresh daily.',                              '500 g', 150.00, NULL,   18,  NULL, 0, 0, 1),

-- Rice, Dal & Oil (category_id = 4)
(4, 'Miniket Rice Premium',    'miniket-rice-premium',    'Slender, polished Miniket rice that cooks fluffy and fragrant.',                     '5 kg', 390.00, 365.00, 35,  NULL, 1, 1, 1),
(4, 'Mosur Dal (Deshi)',       'mosur-dal-deshi',         'High-protein local red lentils cleaned and ready to cook.',                          '1 kg', 145.00, NULL,   55,  NULL, 0, 1, 1),
(4, 'Soybean Cooking Oil',     'soybean-cooking-oil',     'Refined, fortified soybean oil for everyday frying and cooking.',                    '2 L',  360.00, 345.00, 28,  NULL, 0, 1, 1),

-- Spices & Pantry (category_id = 5)
(5, 'Turmeric Powder (Pure)',  'turmeric-powder-pure',    'Bright, aromatic pure turmeric powder milled from selected roots.',                  '200 g', 95.00, NULL,   60,  NULL, 0, 0, 1),
(5, 'Refined White Sugar',     'refined-white-sugar',     'Fine crystal sugar suitable for tea, baking, and desserts.',                         '1 kg', 140.00, 130.00, 70,  NULL, 0, 0, 1),

-- Snacks & Drinks (category_id = 6)
(6, 'Black Leaf Tea',          'black-leaf-tea',          'Strong Sylhet black leaf tea for a refreshing morning or evening cup.',              '400 g', 230.00, 210.00, 42, NULL, 1, 0, 1),
(6, 'Butter Toast Biscuits',   'butter-toast-biscuits',   'Crunchy bakery-style butter toast biscuits loved by the whole family.',              '300 g', 85.00,  NULL,   4,  NULL, 0, 0, 1),

-- Household Care (category_id = 7)
(7, 'Liquid Dishwash Gel',     'liquid-dishwash-gel',     'Lemon-scented grease-cutting dishwashing liquid gentle on hands.',                   '500 ml', 135.00, 120.00, 32, NULL, 0, 0, 1),
(7, 'Laundry Detergent',       'laundry-detergent',       'Deep-clean washing powder for bright, fresh-smelling clothes.',                      '1 kg',   190.00, NULL,   3,  NULL, 0, 0, 1),

-- Meat & Fish (category_id = 8)
(8, 'Broiler Chicken (Dressed)','broiler-chicken-dressed','Cleaned and dressed fresh broiler chicken ready for cutting and cooking.',           '1 kg', 210.00, 195.00, 15,  NULL, 1, 1, 1),
(8, 'Fresh Rui Fish',          'fresh-rui-fish',          'Fresh river Rui fish rich in protein and omega fatty acids.',                          '1 kg', 380.00, NULL,   0,   NULL, 0, 0, 1);
