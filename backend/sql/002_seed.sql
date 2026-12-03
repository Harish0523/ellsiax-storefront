-- Ellsiax Technologies (Pvt) Ltd — Production Seed Data
-- Categories, Price Groups, Admin Roles, Store Settings, Banners, and Starter Catalog

INSERT INTO admin_roles (slug, name, permissions_json) VALUES
('super_admin', 'Super Admin', JSON_ARRAY('*')),
('operations_manager', 'Operations Manager', JSON_ARRAY('orders.manage','stock.manage','business.manage','enquiries.manage','pricing.view')),
('catalog_editor', 'Catalog Editor', JSON_ARRAY('products.manage','categories.manage','pricing.manage','content.manage'))
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO price_groups (code, name, is_public, description) VALUES
('retail', 'Retail', 1, 'Public storefront retail prices in CHF'),
('wholesale', 'Wholesale', 0, 'Standard approved wholesale pricing in CHF'),
('china_business', 'China Business', 0, 'China Business account tier pricing in CHF'),
('hong_kong_business', 'Hong Kong Business', 0, 'Hong Kong Business account tier pricing in CHF')
ON DUPLICATE KEY UPDATE name = VALUES(name), is_public = VALUES(is_public);

INSERT INTO categories (slug, name, description, image_path, sort_order, is_active) VALUES
('fresh-vegetables', 'Fresh Vegetables', 'Seasonal organic vegetables packed in breathable trade crates.', '/assets/img/fresh-produce-crate.jpg', 1, 1),
('fresh-fruits', 'Fresh Fruits', 'Hand-sorted citrus, figs, and seasonal orchard harvests.', '/assets/img/fresh-produce-crate.jpg', 2, 1),
('rice-grains', 'Rice & Grains', 'Aged Himalayan basmati, quinoa, and dry specialty grains.', '/assets/img/basmati-rice-grains.jpg', 3, 1),
('spices-seasonings', 'Spices & Seasonings', 'Single-origin Ceylon cinnamon, green cardamom, pepper, and saffron.', '/assets/img/spices-saffron-jars.jpg', 4, 1),
('grocery-products', 'Grocery Products', 'Essential dry pantry staples and pulses for retail and foodservice.', '/assets/img/category-pantry.jpg', 5, 1),
('frozen-foods', 'Frozen Foods', 'Individually quick-frozen seafood and temperature-controlled provisions.', '/assets/img/import-export-logistics.jpg', 6, 1),
('packaged-foods', 'Packaged Foods', 'Bronze-die artisan pasta and Mediterranean antipasti jars.', '/assets/img/packaged-gourmet-foods.jpg', 7, 1),
('beverages', 'Beverages', 'High-grown Ceylon loose-leaf tea tins and botanical infusions.', '/assets/img/specialty-beverages-tea.jpg', 8, 1),
('imported-products', 'Imported Products', 'Cold-pressed Sicilian extra virgin olive oil and imported specialty lines.', '/assets/img/product-sample.jpg', 9, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description), image_path = VALUES(image_path), sort_order = VALUES(sort_order);

INSERT INTO site_settings (setting_key, setting_value) VALUES
('company_name', 'Ellsiax Technologies (Pvt) Ltd'),
('delivery_flat_chf', '12.00'),
('free_delivery_threshold_chf', '150.00'),
('tax_rate_percent', '2.60'),
('tax_mode', 'inclusive'),
('require_business_document', '0'),
('about_content', 'Headquartered in Zurich, Ellsiax Technologies (Pvt) Ltd combines Swiss quality governance with direct grower and mill partnerships to supply traceable pantry staples, fresh produce, spices, and specialty provisions.'),
('import_export_content', 'Operating through Zurich, Basel Rhine Port, and Geneva air cargo corridors, our logistics team coordinates customs clearance, phytosanitary checks, and multi-temperature container consolidation.'),
('contact_address', 'Hardturmstrasse 161, 8005 Zurich, Switzerland'),
('contact_email', 'trade@ellsiax-provisions.ch'),
('contact_phone', '+41 44 580 42 10'),
('footer_summary', 'Swiss and international food and grocery sourcing, ambient and cold-chain import/export, and CHF retail and wholesale supply.')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO banners (placement, title, subtitle, cta_label, cta_href, sort_order, is_active)
SELECT 'promo', 'Seasonal Harvest & Pantry Arrivals', 'Direct Swiss dispatch across all 26 cantons with complimentary delivery over CHF 150.00.', 'Browse Catalogue', '/pages/products.html', 1, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title = 'Seasonal Harvest & Pantry Arrivals');

INSERT INTO banners (placement, title, subtitle, cta_label, cta_href, sort_order, is_active)
SELECT 'promo', 'Verified Trade & Wholesale Portal', 'Apply for an approved B2B trade account to unlock case pricing and custom SKU contracts.', 'Register Business', '/pages/business-register.html', 2, 1
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM banners WHERE title = 'Verified Trade & Wholesale Portal');

-- Curated Starter Products (zero duplicate inserts via IGNORE)
INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-OIL-01', 'sicilian-extra-virgin-olive-oil-750ml', 'Sicilian Cold-Pressed Extra Virgin Olive Oil',
       'Single-estate cold-extracted olive oil harvested in western Sicily with peppery finish.',
       'First cold-pressed extra virgin olive oil from Nocellara del Belice groves, bottled in UV-protected dark glass for Swiss households and specialty kitchens.',
       '750 ml', 48, 10, 1, 1, 0, 1, 1
FROM categories WHERE slug = 'imported-products';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-RIC-02', 'aged-himalayan-basmati-rice-5kg', 'Aged Himalayan Extra-Long Basmati Rice',
       'Two-year aged aromatic extra-long grain basmati selected for fluffy separation.',
       'Single-origin Himalayan foothills basmati aged for 24 months prior to milling to preserve natural fragrance and grain elongation.',
       '5 kg', 120, 15, 1, 1, 1, 1, 1
FROM categories WHERE slug = 'rice-grains';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-SPC-03', 'ceylon-cinnamon-cardamom-spice-trio', 'Ceylon Alba Cinnamon & Green Cardamom Trio',
       'Whole Ceylon cinnamon quills, green cardamom pods, and Tellicherry black pepper.',
       'Hand-graded Alba grade Ceylon cinnamon sourced directly from Matara growers paired with aromatic green cardamom pods and black peppercorns.',
       '300 g', 6, 10, 1, 1, 1, 1, 1
FROM categories WHERE slug = 'spices-seasonings';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-VEG-04', 'ticino-vine-tomato-artichoke-crate-4kg', 'Vine-Ripened Tomato & Violet Artichoke Crate',
       'Harvest-morning chilled vegetable crate packed for Swiss delivery within 24 hours.',
       'Crisp vine tomatoes, violet artichokes, and fine green beans packed in breathable birch trade crates under temperature-controlled transport.',
       '4 kg crate', 34, 10, 1, 1, 1, 0, 1
FROM categories WHERE slug = 'fresh-vegetables';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-BEV-05', 'high-grown-ceylon-black-tea-250g', 'High-Grown Ceylon Loose-Leaf Black Tea Tin',
       'Single-estate Nuwara Eliya Pekoe loose tea packed in brushed steel aroma tins.',
       'Bright copper-liquoring orthodox Ceylon black tea picked above 1,800 meters and vacuum-sealed within 48 hours of rolling.',
       '250 g tin', 65, 12, 1, 0, 1, 1, 1
FROM categories WHERE slug = 'beverages';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-PKG-06', 'pugliese-bronze-die-pasta-antipasti-set', 'Bronze-Die Pugliese Pasta & Sun-Dried Antipasti Set',
       'Slow-dried durum wheat orecchiette, paccheri rigati, and sun-dried tomatoes in olive oil.',
       'Traditional bronze-extruded durum semolina pasta paired with roasted Mediterranean olives and sun-dried tomatoes in extra virgin olive oil.',
       '1.5 kg bundle', 42, 10, 1, 1, 0, 1, 1
FROM categories WHERE slug = 'packaged-foods';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-GRC-07', 'organic-quinoa-red-lentils-duo-2kg', 'Swiss Organic Tri-Color Quinoa & Red Lentils Duo',
       'Pre-washed triple-color quinoa and split red lentils packed for daily pantry prep.',
       'High-protein pantry staple bundle combining organic tri-color quinoa and quick-cooking red lentils inspected to Swiss Bio standards.',
       '2 x 1 kg', 85, 15, 1, 0, 0, 1, 1
FROM categories WHERE slug = 'grocery-products';

INSERT IGNORE INTO products (category_id, sku, slug, name, short_description, description, unit_label, stock_qty, low_stock_threshold, min_order_qty, is_featured, is_new_arrival, is_popular, is_active)
SELECT id, 'ELX-FRZ-08', 'iqf-atlantic-cod-fillets-1kg', 'IQF Cold-Chain Atlantic Cod Fillets',
       'Individually quick-frozen skinless Atlantic cod loins packed for cold-chain dispatch.',
       'Line-caught North Atlantic cod loins Individually Quick Frozen at -35 C within four hours of landing.',
       '1 kg pack', 0, 10, 1, 0, 0, 0, 1
FROM categories WHERE slug = 'frozen-foods';

-- Primary Product Images
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/product-sample.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-OIL-01' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/basmati-rice-grains.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-RIC-02' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/spices-saffron-jars.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-SPC-03' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/fresh-produce-crate.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-VEG-04' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/specialty-beverages-tea.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-BEV-05' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/packaged-gourmet-foods.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-PKG-06' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/category-pantry.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-GRC-07' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);
INSERT IGNORE INTO product_images (product_id, image_path, alt_text, is_primary, sort_order)
SELECT id, '/assets/img/import-export-logistics.jpg', name, 1, 0 FROM products WHERE sku = 'ELX-FRZ-08' AND NOT EXISTS (SELECT 1 FROM product_images WHERE product_id = products.id);

-- 4-Tier CHF Prices (Retail, Wholesale, China Business, Hong Kong Business)
INSERT IGNORE INTO product_prices (product_id, price_group_id, min_qty, price_chf, currency)
SELECT p.id, pg.id, 1,
       CASE p.sku
         WHEN 'ELX-OIL-01' THEN CASE pg.code WHEN 'retail' THEN 18.50 WHEN 'wholesale' THEN 14.90 WHEN 'china_business' THEN 14.20 ELSE 13.80 END
         WHEN 'ELX-RIC-02' THEN CASE pg.code WHEN 'retail' THEN 24.90 WHEN 'wholesale' THEN 19.50 WHEN 'china_business' THEN 18.40 ELSE 17.90 END
         WHEN 'ELX-SPC-03' THEN CASE pg.code WHEN 'retail' THEN 16.40 WHEN 'wholesale' THEN 12.80 WHEN 'china_business' THEN 12.10 ELSE 11.80 END
         WHEN 'ELX-VEG-04' THEN CASE pg.code WHEN 'retail' THEN 22.00 WHEN 'wholesale' THEN 17.20 WHEN 'china_business' THEN 16.50 ELSE 16.00 END
         WHEN 'ELX-BEV-05' THEN CASE pg.code WHEN 'retail' THEN 14.90 WHEN 'wholesale' THEN 11.40 WHEN 'china_business' THEN 10.60 ELSE 10.20 END
         WHEN 'ELX-PKG-06' THEN CASE pg.code WHEN 'retail' THEN 19.80 WHEN 'wholesale' THEN 15.60 WHEN 'china_business' THEN 14.90 ELSE 14.40 END
         WHEN 'ELX-GRC-07' THEN CASE pg.code WHEN 'retail' THEN 13.50 WHEN 'wholesale' THEN 10.40 WHEN 'china_business' THEN 9.90 ELSE 9.60 END
         ELSE CASE pg.code WHEN 'retail' THEN 26.50 WHEN 'wholesale' THEN 21.00 WHEN 'china_business' THEN 19.80 ELSE 19.20 END
       END,
       'CHF'
FROM products p
CROSS JOIN price_groups pg;
