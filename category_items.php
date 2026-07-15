<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';

$text = [
    'en' => [
        'title' => 'Shop Categories',
        'back' => 'Back to shops',
        'categories' => 'Categories',
        'shop_details' => 'Shop Details',
        'language' => 'Language',
        'empty' => 'Shop not found.',
    ],
    'ta' => [
        'title' => 'கடை பிரிவுகள்',
        'back' => 'கடைகளுக்குத் திரும்புங்கள்',
        'categories' => 'வகைகள்',
        'shop_details' => 'கடை விவரங்கள்',
        'empty' => 'கடை கிடைக்கவில்லை.',
    ],
    'hi' => [
        'title' => 'दुकान श्रेणियाँ',
        'back' => 'दुकानों पर वापस जाएँ',
        'categories' => 'श्रेणियाँ',
        'shop_details' => 'दुकान विवरण',
        'language' => 'भाषा',
        'empty' => 'दुकान नहीं मिली।',
    ],
];

$shopId = isset($_GET['shop_id']) ? intval($_GET['shop_id']) : 0;
$shop = null;

$categories = [];

if ($shopId > 0) {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if (!$conn->connect_error) {
        $stmt = $conn->prepare("SELECT shop_id, shop_name, shop_description, shop_contact, contact_email, address_line, area, city, state, country, logo_path, instagram_url, facebook_url FROM shops WHERE shop_id = ? AND status = 1");
        if ($stmt) {
            $stmt->bind_param('i', $shopId);
            $stmt->execute();
            $result = $stmt->get_result();
            $shop = $result ? $result->fetch_assoc() : null;
            $stmt->close();
        }

        if ($shop) {
            $stmt = $conn->prepare("SELECT cat_id, category_name_en, category_name_ta, category_name_hi, status FROM menu_categories WHERE shop_id = ? AND status = 1 ORDER BY category_name_en");
            if ($stmt) {
                $stmt->bind_param('i', $shopId);
                $stmt->execute();
                $result = $stmt->get_result();
                if ($result) {
                    while ($row = $result->fetch_assoc()) {
                        $row['items'] = [];
                        $categories[$row['cat_id']] = $row;
                    }
                    $result->free();
                }
                $stmt->close();
            }

            if (!empty($categories)) {
                $stmt = $conn->prepare("SELECT DISTINCT m.cat_id, m.item_name_en, m.item_name_ta, m.item_name_hi, COALESCE(p.price, m.price) AS price, m.status FROM menu_items m LEFT JOIN (SELECT item_id, cat_id, MAX(price) AS price FROM menu_item_prices GROUP BY item_id, cat_id) p ON p.item_id = m.item_id AND p.cat_id = m.cat_id WHERE m.shop_id = ? AND m.status = 1 AND EXISTS (SELECT 1 FROM menu_categories c WHERE c.cat_id = m.cat_id AND c.shop_id = ? AND c.status = 1) ORDER BY m.cat_id, m.item_name_en");
                if ($stmt) {
                    $stmt->bind_param('ii', $shopId, $shopId);
                    $stmt->execute();
                    $result = $stmt->get_result();
                    if ($result) {
                        while ($itemRow = $result->fetch_assoc()) {
                            $catId = $itemRow['cat_id'];
                            if (isset($categories[$catId])) {
                                $categories[$catId]['items'][] = $itemRow;
                            }
                        }
                        $result->free();
                    }
                    $stmt->close();
                }
            }

            $categories = array_values($categories);
        }
        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($shop ? $shop['shop_name'] : $text[$lang]['title']); ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; margin-bottom: 20px; }
        .top-bar a { color: #3498db; text-decoration: none; font-weight: bold; }
        .shop-card { background: white; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,.08); padding: 25px; margin-bottom: 30px; }
        .shop-card h1 { margin-top: 0; margin-bottom: 10px; color: #2c3e50; }
        .shop-card p { color: #555; line-height: 1.6; margin: 10px 0; }
        .categories { margin-top: 20px; }
        .category-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(260px,1fr)); gap: 18px; }
        .category-card { background: white; border-radius: 14px; box-shadow: 0 4px 10px rgba(0,0,0,.08); overflow: hidden; }
        .category-toggle { width: 100%; text-align: left; border: none; background: #f8fbfa; padding: 18px; font-size: 1.05rem; font-weight: 700; color: #2c3e50; cursor: pointer; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .category-toggle:hover { background: #eef7f6; }
        .category-toggle:after { content: '\25BC'; transition: transform .2s ease; }
        .category-card.open .category-toggle:after { transform: rotate(180deg); }
        .item-list { list-style: none; margin: 0; padding: 0 18px 18px; display: none; }
        .category-card.open .item-list { display: block; }
        .item-list li { padding: 12px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .item-list li:last-child { border-bottom: none; }
        .item-count { color: #777; font-size: .95rem; }
        .item-price { font-weight: 700; color: #2c3e50; }
        .empty-note { color: #777; margin: 0; padding-top: 8px; }
        .lang-bar { text-align: right; margin-bottom: 18px; }
        .lang-bar a { text-decoration: none; margin-left: 10px; color: #3498db; font-weight: bold; }
        .empty-state { background: white; padding: 30px; border-radius: 12px; text-align: center; color: #777; }
    </style>
</head>
<body>
<div class="container">
    <div class="lang-bar">
        <strong><?= htmlspecialchars($text[$lang]['language']); ?>:</strong>
        <a href="categories.php?shop_id=<?= $shopId; ?>&lang=en">English</a>
        <a href="categories.php?shop_id=<?= $shopId; ?>&lang=ta">தமிழ்</a>
        <a href="categories.php?shop_id=<?= $shopId; ?>&lang=hi">हिन्दी</a>
    </div>

    <div class="top-bar">
        <h1><?= htmlspecialchars($shop ? $shop['shop_name'] : $text[$lang]['title']); ?></h1>
        <a href="view_shops.php?lang=<?= htmlspecialchars($lang); ?>"><?= htmlspecialchars($text[$lang]['back']); ?></a>
    </div>

    <?php if (!$shop): ?>
        <div class="empty-state"><?= htmlspecialchars($text[$lang]['empty']); ?></div>
    <?php else: ?>
        <div class="categories">
            <?php if (count($categories)): ?>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card">
                            <button type="button" class="category-toggle"><?= htmlspecialchars($category['category_name_en']); ?> <span class="item-count"><?= count($category['items']); ?> items</span></button>
                            <ul class="item-list">
                                <?php if (!empty($category['items'])): ?>
                                    <?php foreach ($category['items'] as $item): ?>
                                        <li>
                                            <?= htmlspecialchars($item['item_name_en']); ?>
                                            <span class="item-price">₹<?= htmlspecialchars(number_format($item['price'], 2)); ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <li class="empty-note">No items yet in this category.</li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">No categories have been added for this shop yet.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        document.querySelectorAll('.category-toggle').forEach(function(button) {
            button.addEventListener('click', function() {
                const card = this.closest('.category-card');
                card.classList.toggle('open');
            });
        });
    });
</script>
</body>
</html>
