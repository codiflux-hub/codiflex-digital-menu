<?php
session_start();
require_once __DIR__ . '/sql_configration.php';

/* Language Selection */
if (isset($_GET['lang'])) {
    $_SESSION['lang'] = $_GET['lang'];
}

$lang = $_SESSION['lang'] ?? 'en';

/* Language Text */
$text = [

    'en' => [
        'title'    => 'Codeflex Digital Menu',
        'sub'      => 'Choose a Shop',
        'language' => 'Language',
        'back'     => 'Back',
        'empty'    => 'No shops available.',
    ],

    'ta' => [
        'title'    => 'கோடிஃப்ளக்ஸ் டிஜிட்டல் மெனு',
        'sub'      => 'ஒரு கடையைத் தேர்ந்தெடுக்கவும்',
        'language' => 'மொழி',
        'back'     => 'பின் செல்',
        'empty'    => 'கடைகள் எதுவும் இல்லை.',
    ],

    'hi' => [
        'title'    => 'कोडफ्लेक्स डिजिटल मेनु',
        'sub'      => 'एक दुकान चुनें',
        'language' => 'भाषा',
        'back'     => 'वापस जाएँ',
        'empty'    => 'कोई दुकान उपलब्ध नहीं है।',
    ]

];

/* Get Shops */
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$sql = "SELECT
        shop_id,
        shop_name,
        shop_description,
        shop_contact,
        address_line,
        area,
        city,
        state,
        country
    FROM shops
    WHERE status = 1
    ORDER BY shop_name";
$result = $conn->query($sql);
$shops = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $shops[] = $row;
    }
    $result->free();
}
$conn->close();

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($lang); ?>">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title><?= htmlspecialchars($text[$lang]['title']); ?></title>

<style>

body{
    font-family:'Segoe UI',sans-serif;
    background:#f4f7f6;
    margin:0;
    padding:20px;
    text-align:center;
}

.top-bar{
    max-width:900px;
    margin:0 auto 20px;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    flex-wrap:wrap;
}

.back-button{
    display:inline-flex;
    align-items:center;
    gap:6px;
    background:#3498db;
    color:white;
    text-decoration:none;
    padding:10px 16px;
    border-radius:10px;
    font-weight:600;
}

.back-button:hover{
    background:#2980b9;
}

.lang-bar{
    display:flex;
    align-items:center;
    justify-content:flex-end;
    flex-wrap:wrap;
    gap:8px;
    margin:0;
}

.lang-bar a{
    text-decoration:none;
    color:#3498db;
    font-weight:bold;
}

.hero{
    margin-bottom:30px;
}

.hero h1{
    color:#2c3e50;
}

.hero p{
    color:#666;
}

.shop-grid{

    max-width:900px;

    margin:auto;

    display:grid;

    grid-template-columns:repeat(auto-fit,minmax(250px,1fr));

    gap:20px;
}

.shop-card{

    display:block;

    text-decoration:none;

    background:white;

    color:#2c3e50;

    border-radius:15px;

    padding:20px;

    box-shadow:0 5px 15px rgba(0,0,0,.1);

    transition:.3s;
}

.shop-card:hover{

    transform:translateY(-5px);

    background:#2ecc71;

    color:white;
}

.shop-card p{

    color:#777;
}

.shop-card:hover p{

    color:white;
}

.empty-state{

    background:white;

    padding:30px;

    border-radius:10px;

    max-width:500px;

    margin:auto;

    color:#777;
}

</style>

</head>

<body>

<div class="top-bar">
    <a class="back-button" href="master_dashboard.php?lang=<?= htmlspecialchars($lang); ?>">← <?= htmlspecialchars($text[$lang]['back']); ?></a>
    <div class="lang-bar">
        <strong><?= htmlspecialchars($text[$lang]['language']); ?>:</strong>
        <a href="?lang=en">English</a>
        <a href="?lang=ta">தமிழ்</a>
        <a href="?lang=hi">हिन्दी</a>
    </div>
</div>


<div class="hero">

<h1><?= htmlspecialchars($text[$lang]['title']); ?></h1>

<p><?= htmlspecialchars($text[$lang]['sub']); ?></p>

</div>

<?php if(count($shops) > 0): ?>

<div class="shop-grid">

<?php foreach($shops as $shop): ?>

<a class="shop-card"
           href="categories.php?shop_id=<?= $shop['shop_id']; ?>&lang=<?= $lang; ?>&source=edit_menu">
<h2><?= htmlspecialchars($shop['shop_name']); ?></h2>

<p><strong><?= htmlspecialchars($shop['shop_description']); ?></strong></p>
<p><?= htmlspecialchars($shop['area']); ?> • <?= htmlspecialchars($shop['city']); ?>, <?= htmlspecialchars($shop['state']); ?></p>
<p>Contact: <?= htmlspecialchars($shop['shop_contact']); ?></p>
<p><?= htmlspecialchars($shop['address_line']); ?>, <?= htmlspecialchars($shop['country']); ?></p>

</a>

<?php endforeach; ?>

</div>

<?php else: ?>

<div class="empty-state">

<?= htmlspecialchars($text[$lang]['empty']); ?>

</div>

<?php endif; ?>

</body>
</html>
```
