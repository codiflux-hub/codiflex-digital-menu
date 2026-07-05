-- =====================================================
-- SAMPLE DATA FOR CODEFLEX DIGITAL MENU
-- =====================================================

-- Step 1: Insert BRANDS (prerequisite for shops)
INSERT INTO `brands`(`brand_id`, `brand_name`, `created_at`) VALUES 
(1, 'ABC Cafe', NOW()),
(2, 'XYZ Juice Bar', NOW()),
(3, 'Pizza Palace', NOW()),
(4, 'Dosa King', NOW());


-- Step 2: Insert USERS (Shop Owners + Master Admin)
-- password: "admin123" hashed with PASSWORD_DEFAULT
-- password: "shop123" hashed with PASSWORD_DEFAULT
INSERT INTO `users`(`user_id`, `owner_id`, `username`, `password_hash`, `role`, `status`, `created_at`) VALUES 
-- Master Admin (no owner - manages all)
(1, NULL, 'master_admin', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'admin', 1, NOW()),

-- Shop Owners (owner_id = NULL, they own shops)
(2, NULL, 'abc_cafe_owner', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'shop_owner', 1, NOW()),
(3, NULL, 'xyz_juice_owner', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'shop_owner', 1, NOW()),
(4, NULL, 'pizza_palace_owner', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'shop_owner', 1, NOW()),
(5, NULL, 'dosa_king_owner', '$2y$10$7J5Q7Z3Q7Z3Q7Z3Q7Z3Q7.7Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q7Z3Q', 'shop_owner', 1, NOW());


-- Step 3: Insert SHOPS (linked to users via owner_id and brands via brand_id)
INSERT INTO `shops`(`shop_id`, `brand_id`, `owner_id`, `shop_name`, `shop_description`, `shop_contact`, `fssai_license`, `contact_email`, `address_line`, `area`, `city`, `state`, `country`, `logo_path`, `instagram_url`, `facebook_url`, `plan_level`, `subscription_end_date`, `status`, `created_at`, `updated_at`) VALUES 

-- Shop 1: ABC Cafe (owned by user_id=2)
(1, 1, 2, 'ABC Cafe', 'Fresh coffee and pastries in heart of the city', '9876543210', '11114XXX000001', 'abc_cafe@example.com', 'No. 45, Main Street, Coffee Lane', 'Adyar', 'Chennai', 'Tamil Nadu', 'India', 'image/1719878400_abc_cafe_logo.png', '@abccafe', 'ABC Cafe Chennai', 1, '2026-12-31', 1, NOW(), NOW()),

-- Shop 2: XYZ Juice Bar (owned by user_id=3)
(2, 2, 3, 'XYZ Juice Bar', 'Fresh squeezed juices and smoothies', '9876543211', '11114XXX000002', 'xyz_juice@example.com', 'No. 78, Juice Street, Commercial Area', 'Velachery', 'Chennai', 'Tamil Nadu', 'India', 'image/1719878401_xyz_juice_logo.png', '@xyzjuice', 'XYZ Juice Bar', 1, '2026-12-31', 1, NOW(), NOW()),

-- Shop 3: Pizza Palace (owned by user_id=4)
(3, 3, 4, 'Pizza Palace', 'Authentic Italian pizzas and pasta', '9876543212', '11114XXX000003', 'pizza_palace@example.com', 'No. 12, Pizza Ave, Food Court', 'Thiruvanmiyur', 'Chennai', 'Tamil Nadu', 'India', 'image/1719878402_pizza_palace_logo.png', '@pizzapalace', 'Pizza Palace Chennai', 1, '2026-12-31', 1, NOW(), NOW()),

-- Shop 4: Dosa King (owned by user_id=5)
(4, 4, 5, 'Dosa King', 'South Indian dosa varieties and sides', '9876543213', '11114XXX000004', 'dosa_king@example.com', 'No. 99, Dosa Lane, Temple Road', 'Mylapore', 'Chennai', 'Tamil Nadu', 'India', 'image/1719878403_dosa_king_logo.png', '@dosakingofficial', 'Dosa King', 1, '2026-12-31', 1, NOW(), NOW());


-- =====================================================
-- MATCHING REFERENCE:
-- =====================================================
-- User ID -> Shop Owner Mapping:
-- user_id=1 (master_admin) -> No shops (admin only)
-- user_id=2 (abc_cafe_owner) -> Shop ID=1 (ABC Cafe) where shops.owner_id=2
-- user_id=3 (xyz_juice_owner) -> Shop ID=2 (XYZ Juice) where shops.owner_id=3
-- user_id=4 (pizza_palace_owner) -> Shop ID=3 (Pizza Palace) where shops.owner_id=4
-- user_id=5 (dosa_king_owner) -> Shop ID=4 (Dosa King) where shops.owner_id=5
--
-- Brand -> Shop Mapping:
-- brand_id=1 (ABC Cafe) -> shop_id=1
-- brand_id=2 (XYZ Juice Bar) -> shop_id=2
-- brand_id=3 (Pizza Palace) -> shop_id=3
-- brand_id=4 (Dosa King) -> shop_id=4
-- =====================================================

-- TEST QUERY: Verify user-shop relationship
-- SELECT u.user_id, u.username, s.shop_id, s.shop_name, b.brand_name 
-- FROM users u 
-- LEFT JOIN shops s ON u.user_id = s.owner_id
-- LEFT JOIN brands b ON s.brand_id = b.brand_id
-- ORDER BY u.user_id;

