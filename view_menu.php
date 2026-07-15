<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

$shopId = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
$lang = $_SESSION['lang'] ?? 'en';

$text = [
    'en' => [
        'title' => 'Digital Menu',
        'back' => 'Back',
        'unavailable' => 'This menu is temporarily unavailable!',
        'empty' => 'No categories or items are available for this shop yet.',
        'language' => 'Language',
    ],
    'ta' => [
        'title' => 'டிஜிட்டൽ மெனு',
        'back' => 'பின் செல்',
        'unavailable' => 'இந்த மெனு தற்காலிகமாக கிடைக்கவில்லை!',
        'empty' => 'இந்த கடைக்கு இன்னும் வகைகள் அல்லது உருப்படிகள் எதுவும் சேர்க்கப்படவில்லை.',
        'language' => 'மொழி',
    ],
    'hi' => [
        'title' => 'डिजिटल मेनू',
        'back' => 'वापस जाएँ',
        'unavailable' => 'यह मेनू अस्थायी रूप से उपलब्ध नहीं है!',
        'empty' => 'इस दुकान के लिए अभी तक कोई श्रेणियाँ या आइटम उपलब्ध नहीं हैं।',
        'language' => 'भाषा',
    ],
];

$shop = null;
$categories = [];

if ($shopId > 0) {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if (!$conn->connect_error) {
        $shopStmt = $conn->prepare('SELECT shop_id, shop_name, shop_description, shop_contact, address_line, area, city, state, country, status FROM shops WHERE shop_id = ? LIMIT 1');
        if ($shopStmt) {
            $shopStmt->bind_param('i', $shopId);
            $shopStmt->execute();
            $shopResult = $shopStmt->get_result();
            $shop = $shopResult ? $shopResult->fetch_assoc() : null;
            $shopStmt->close();
        }

        $shopStatus = $shop['status'] ?? null;
        if ($shop && !in_array($shopStatus, [1, '1', 'active', 'ACTIVE'], true)) {
            $conn->close();
            http_response_code(200);
            echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title>Unavailable</title><style>body{font-family:Segoe UI,sans-serif;background:#f8f9fa;padding:40px;text-align:center} .box{max-width:500px;margin:0 auto;background:#fff;padding:30px;border-radius:12px;box-shadow:0 6px 20px rgba(0,0,0,.08)} h2{color:#c0392b}</style></head><body><div class="box"><h2>' . htmlspecialchars($text[$lang]['unavailable']) . '</h2></div></body></html>';
            exit;
        }

        if ($shop) {
            $catStmt = $conn->prepare('SELECT cat_id, category_name_en, category_name_ta, category_name_hi, status FROM menu_categories WHERE shop_id = ? AND status = 1 ORDER BY category_name_en');
            if ($catStmt) {
                $catStmt->bind_param('i', $shopId);
                $catStmt->execute();
                $catResult = $catStmt->get_result();
                while ($row = $catResult->fetch_assoc()) {
                    $row['items'] = [];
                    $categories[$row['cat_id']] = $row;
                }
                $catStmt->close();
            }

            if (!empty($categories)) {
                $itemStmt = $conn->prepare('SELECT cat_id, item_name_en, item_name_ta, item_name_hi, description, price, status, image_path, is_veg, available, portion_name, portion_value, portion_unit FROM menu_items WHERE shop_id = ? AND status = 1 ORDER BY cat_id, item_name_en');
                if ($itemStmt) {
                    $itemStmt->bind_param('i', $shopId);
                    $itemStmt->execute();
                    $itemResult = $itemStmt->get_result();
                    while ($itemRow = $itemResult->fetch_assoc()) {
                        $catId = (int)$itemRow['cat_id'];
                        if (isset($categories[$catId])) {
                            $categories[$catId]['items'][] = $itemRow;
                        }
                    }
                    $itemStmt->close();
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
    <title><?= htmlspecialchars($shop['shop_name'] ?? $text[$lang]['title']); ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 900px; margin: auto; }
        .lang-bar { text-align: right; margin-bottom: 16px; }
        .lang-bar a { text-decoration: none; color: #3498db; font-weight: bold; margin-left: 8px; }
        .shop-card { background: white; border-radius: 16px; padding: 24px; box-shadow: 0 5px 15px rgba(0,0,0,.08); margin-bottom: 20px; }
        .shop-card h1 { margin-top: 0; color: #2c3e50; }
        .category-card { background: white; border-radius: 14px; box-shadow: 0 4px 10px rgba(0,0,0,.08); margin-bottom: 14px; overflow: hidden; }
        .category-toggle { width: 100%; text-align: left; border: none; background: #f7fbfa; padding: 16px 18px; font-size: 1rem; font-weight: 700; color: #2c3e50; cursor: pointer; display: flex; justify-content: space-between; align-items: center; }
        .category-toggle:after { content: '⌄'; font-size: 1.1rem; }
        .category-card.open .category-toggle:after { transform: rotate(180deg); }
        .item-list { list-style: none; margin: 0; padding: 0 18px 16px; display: none; }
        .category-card.open .item-list { display: block; }
        .item-list li { padding: 11px 0; border-bottom: 1px solid #eee; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .item-list li:last-child { border-bottom: none; }
        .item-desc { color: #666; font-size: 0.95rem; margin-top: 6px; }
        .item-price { font-weight: 700; color: #2c3e50; }
        .empty-state { background: white; padding: 24px; border-radius: 12px; text-align: center; color: #777; }
    </style>
</head>
<body>
<div class="container">
    <div class="lang-bar">
        <strong><?= htmlspecialchars($text[$lang]['language']); ?>:</strong>
        <a href="view_menu.php?shop_id=<?= $shopId; ?>&lang=en">English</a>
        <a href="view_menu.php?shop_id=<?= $shopId; ?>&lang=ta">தமிழ்</a>
        <a href="view_menu.php?shop_id=<?= $shopId; ?>&lang=hi">हिन्दी</a>
    </div>

    <?php if ($shop): ?>
        <div class="shop-card">
            <h1><?= htmlspecialchars($shop['shop_name']); ?></h1>
            <p><?= htmlspecialchars($shop['shop_description'] ?? ''); ?></p>
            <p><?= htmlspecialchars($shop['area'] ?? ''); ?> • <?= htmlspecialchars($shop['city'] ?? ''); ?>, <?= htmlspecialchars($shop['state'] ?? ''); ?></p>
            <p>Contact: <?= htmlspecialchars($shop['shop_contact'] ?? ''); ?></p>
        </div>

        <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $category): ?>
                <div class="category-card">
                    <button class="category-toggle" type="button">
                        <?= htmlspecialchars($category['category_name_' . $lang] ?? $category['category_name_en']); ?>
                    </button>
                    <ul class="item-list">
                        <?php if (!empty($category['items'])): ?>
                            <?php foreach ($category['items'] as $item): ?>
                                <li>
                                    <div>
                                                <strong><?= htmlspecialchars($item['item_name_' . $lang] ?? $item['item_name_en']); ?></strong>
                                                <?php if (!empty($item['description'])): ?>
                                                    <div class="item-desc"><?= htmlspecialchars($item['description']); ?></div>
                                                <?php endif; ?>
                                                <?php if (!empty($item['portion_name']) || !empty($item['portion_value']) || !empty($item['portion_unit'])): ?>
                                                    <div class="item-desc">Portion: <?= htmlspecialchars($item['portion_name'] ?? ''); ?> <?= $item['portion_value'] ? '(' . htmlspecialchars($item['portion_value']) . ' ' . htmlspecialchars($item['portion_unit'] ?? '') . ')' : ''; ?></div>
                                                <?php endif; ?>
                                    </div>
                                    <span class="item-price">₹<?= htmlspecialchars(number_format((float)$item['price'], 2)); ?></span>
                                    <?php if (!empty($item['image_path'])): ?>
                                        <img src="<?= htmlspecialchars($item['image_path']); ?>" alt="item" style="width:56px;height:56px;object-fit:cover;border-radius:8px;margin-left:8px;">
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <li><?= htmlspecialchars($text[$lang]['empty']); ?></li>
                        <?php endif; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state"><?= htmlspecialchars($text[$lang]['empty']); ?></div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty-state">Shop not found.</div>
    <?php endif; ?>
</div>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.category-toggle').forEach(function (button) {
            button.addEventListener('click', function () {
                this.closest('.category-card').classList.toggle('open');
            });
        });
    });
</script>
</body>
</html>
