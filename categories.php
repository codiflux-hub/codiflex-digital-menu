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
        'empty' => 'दुकान नहीं मिली।',
    ],
];

$shopId = isset($_GET['shop_id']) ? intval($_GET['shop_id']) : 0;
$source = $_GET['source'] ?? '';

if ($source === 'add_menu') {
    $_SESSION['add_menu_return'] = 'add_menu.php?shop_id=' . $shopId;
    unset($_SESSION['edit_menu_return']);
} elseif ($source === 'edit_menu') {
    $_SESSION['edit_menu_return'] = 'edit_menu.php?shop_id=' . $shopId . '&lang=' . urlencode($lang);
    unset($_SESSION['add_menu_return']);
}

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
            $stmt = $conn->prepare("SELECT cat_id, category_name_en, status FROM menu_categories WHERE shop_id = ? AND status = 1 ORDER BY category_name_en");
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
                $stmt = $conn->prepare("SELECT DISTINCT m.cat_id, m.item_name_en, COALESCE(p.price, m.price) AS price, m.status FROM menu_items m LEFT JOIN (SELECT item_id, cat_id, MAX(price) AS price FROM menu_item_prices GROUP BY item_id, cat_id) p ON p.item_id = m.item_id AND p.cat_id = m.cat_id WHERE m.shop_id = ? AND m.status = 1 AND EXISTS (SELECT 1 FROM menu_categories c WHERE c.cat_id = m.cat_id AND c.shop_id = ? AND c.status = 1) ORDER BY m.cat_id, m.item_name_en");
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
        .detail-list { list-style: none; margin: 0; padding: 0; }
        .detail-list li { padding: 12px 0; border-bottom: 1px solid #eee; }
        .detail-list li strong { display: inline-block; width: 130px; color: #333; }
        .categories { margin-top: 20px; }
        .categories h2 { margin-bottom: 15px; color: #2c3e50; }
        .category-grid { display: grid; grid-template-columns: repeat(auto-fit,minmax(240px,1fr)); gap: 18px; }
        .category-card { background: white; border-radius: 14px; box-shadow: 0 4px 10px rgba(0,0,0,.08); padding: 18px; color: #2c3e50; transition: transform .2s ease, box-shadow .2s ease; }
        .category-card:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,.12); }
        .category-card h3 { margin: 0 0 10px; font-size: 1.1rem; }
        .category-card p { margin: 0; color: #666; }
        .categories-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
        .add-category { display: inline-block; background: #3498db; color: white; padding: 10px 16px; border-radius: 10px; text-decoration: none; }
        .category-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 14px; }
        .edit-link { display: inline-block; background: #7f8c8d; color: white; padding: 8px 12px; border-radius: 10px; text-decoration: none; }
        .item-list { list-style: none; margin: 0; padding: 0; }
        .item-list li { padding: 8px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; }
        .item-status { font-size: .9rem; color: #555; background: #ecf0f1; padding: 3px 8px; border-radius: 8px; }
        .empty-note { color: #777; margin: 0; padding-top: 8px; }
        .empty-state { background: white; padding: 30px; border-radius: 12px; text-align: center; color: #777; }
    </style>
</head>
<body>
<div class="container">
    <div class="top-bar">
        <h1><?= htmlspecialchars($text[$lang]['title']); ?></h1>
        <?php if ($source === 'add_menu'): ?>
            <a href="add_menu.php?shop_id=<?= $shopId; ?>"><?= htmlspecialchars($text[$lang]['back']); ?></a>
        <?php elseif ($source === 'edit_menu'): ?>
            <a href="edit_menu.php?shop_id=<?= $shopId; ?>&lang=<?= htmlspecialchars($lang); ?>"><?= htmlspecialchars($text[$lang]['back']); ?></a>
        <?php else: ?>
            <a href="edit_menu.php?lang=<?= htmlspecialchars($lang); ?>"><?= htmlspecialchars($text[$lang]['back']); ?></a>
        <?php endif; ?>
    </div>

    <?php if (!$shop): ?>
        <div class="empty-state"><?= htmlspecialchars($text[$lang]['empty']); ?></div>
    <?php else: ?>
        <div class="shop-card">
            <h1><?= htmlspecialchars($shop['shop_name']); ?></h1>
            <p><?= nl2br(htmlspecialchars($shop['shop_description'])); ?></p>
            <ul class="detail-list">
                <li><strong><?= htmlspecialchars($text[$lang]['shop_details']); ?>:</strong></li>
                <li><strong>Area:</strong> <?= htmlspecialchars($shop['area']); ?></li>
                <li><strong>City:</strong> <?= htmlspecialchars($shop['city']); ?></li>
                <li><strong>State:</strong> <?= htmlspecialchars($shop['state']); ?></li>
                <li><strong>Country:</strong> <?= htmlspecialchars($shop['country']); ?></li>
                <li><strong>Address:</strong> <?= htmlspecialchars($shop['address_line']); ?></li>
                <li><strong>Contact:</strong> <?= htmlspecialchars($shop['shop_contact']); ?></li>
                <li><strong>Email:</strong> <?= htmlspecialchars($shop['contact_email']); ?></li>
            </ul>
        </div>

        <div class="categories">
            <div class="categories-header">
                <h2><?= htmlspecialchars($text[$lang]['categories']); ?></h2>
                <a class="add-category" href="add_menu.php?shop_id=<?= $shop['shop_id']; ?><?= $source === 'edit_menu' ? '&source=edit_menu' : '&source=add_menu'; ?>">Add new category</a>
            </div>
            <?php if (count($categories)): ?>
                <div class="category-grid">
                    <?php foreach ($categories as $category): ?>
                        <div class="category-card">
                            <div class="category-top">
                                <div>
                                    <h3><?= htmlspecialchars($category['category_name_en']); ?></h3>
                                    <p>Status: <?= $category['status'] == 1 ? 'Active' : 'Inactive'; ?></p>
                                </div>
                                <a class="edit-link" href="edit_menu_back.php?shop_id=<?= $shop['shop_id']; ?>&edit_category=<?= $category['cat_id']; ?><?= $source === 'edit_menu' ? '&source=edit_menu' : '&source=add_menu'; ?>">Edit</a>
                            </div>
                            <?php if (!empty($category['items'])): ?>
                                <ul class="item-list">
                                    <?php foreach ($category['items'] as $item): ?>
                                        <li>
                                            <?= htmlspecialchars($item['item_name_en']); ?>
                                            <span><?= number_format((float)$item['price'], 2); ?></span>
                                            <span class="item-status"><?= $item['status'] == 1 ? 'Active' : 'Inactive'; ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="empty-note">No items yet for this category.</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">No categories have been added for this shop yet.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
