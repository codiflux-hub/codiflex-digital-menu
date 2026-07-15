<?php
require_once __DIR__ . '/sql_configration.php';

$shopId = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
if ($shopId <= 0) {
    echo '<p style="color:#ef4444; font-weight:bold; text-align:center; margin-top:50px;">Shop ID is required in the URL.</p>';
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}

// Fetch shop reference details
$stmt = $conn->prepare("SELECT shop_id, shop_name, brand_id FROM shops WHERE shop_id = ? AND status = 1");
$stmt->bind_param('i', $shopId);
$stmt->execute();
$shop = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$shop) {
    $conn->close();
    echo '<p style="color:#ef4444; font-weight:bold; text-align:center; margin-top:50px;">Shop not found or inactive.</p>';
    exit;
}

// Fetch active categories for the dropdown selector logic
$categoriesList = [];
$catQuery = $conn->prepare("SELECT cat_id, category_name_en FROM menu_categories WHERE shop_id = ? ORDER BY category_name_en ASC");
$catQuery->bind_param('i', $shopId);
$catQuery->execute();
$resCat = $catQuery->get_result();
while ($r = $resCat->fetch_assoc()) {
    $categoriesList[] = $r;
}
$catQuery->close();
$conn->close();

$success = isset($_GET['success']) ? true : false;
$error = isset($_GET['error']) ? $_GET['error'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Menu | Codeflex Digital</title>
    <style>
        :root {
            --primary: #2563eb;
            --primary-hover: #1d4ed8;
            --secondary: #64748b;
            --secondary-hover: #475569;
            --success: #10b981;
            --danger: #ef4444;
            --bg: #f8fafc;
            --card-bg: #ffffff;
            --text: #0f172a;
            --border: #cbd5e1;
        }
        body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg); margin: 0; padding: 40px 20px; color: var(--text); }
        .container { max-width: 1300px; margin: auto; background: var(--card-bg); padding: 32px; border-radius: 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.05); }
        .header-area { border-bottom: 1px solid var(--border); padding-bottom: 20px; margin-bottom: 24px; }
        h1 { margin: 0; color: var(--text); font-size: 1.75rem; font-weight: 700; }
        .shop-badge { display: inline-block; background: #e2e8f0; padding: 6px 12px; border-radius: 20px; font-weight: 600; font-size: 0.875rem; margin-top: 8px; color: var(--secondary); }
        label { display: block; margin: 16px 0 6px; font-weight: 600; font-size: 0.9rem; }
        input[type="text"], input[type="number"], select { width: 100%; padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; font-size: 0.95rem; box-sizing: border-box; }
        input:focus, select:focus { outline: none; border-color: var(--primary); }
        .button-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 20px; }
        button, .btn { border: none; border-radius: 8px; cursor: pointer; padding: 10px 20px; font-size: 0.95rem; font-weight: 600; transition: all 0.2s; display: inline-flex; align-items: center; justify-content: center; text-decoration: none; }
        button.primary { background: var(--primary); color: white; }
        button.primary:hover { background: var(--primary-hover); }
        button.secondary, .btn.secondary { background: var(--secondary); color: white; }
        button.secondary:hover, .btn.secondary:hover { background: var(--secondary-hover); }
        .translate-button { background: var(--success); color: white; margin-top: 8px; }
        .item-table-header { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.5fr 1.5fr 0.8fr 1.2fr 0.8fr 0.8fr 0.8fr 0.8fr 0.8fr auto; gap: 10px; margin-bottom: 10px; font-weight: 600; font-size: 0.85rem; color: var(--secondary); padding: 0 10px; }
        .item-row { display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.5fr 1.5fr 0.8fr 1.2fr 0.8fr 0.8fr 0.8fr 0.8fr 0.8fr auto; gap: 10px; margin-bottom: 12px; align-items: center; background: #f8fafc; padding: 12px; border-radius: 8px; border: 1px solid #edf2f7; }
        .item-row button.remove-btn { background: var(--danger); color: white; width: 36px; height: 36px; border-radius: 8px; font-size: 1.1rem; }
        .message { margin: 20px 0; padding: 14px 18px; border-radius: 8px; font-weight: 500; }
        .message.success { background: #ecfdf5; color: #065f46; border-left: 4px solid var(--success); }
        .message.error { background: #fef2f2; color: #991b1b; border-left: 4px solid var(--danger); }
        
        /* Category card structures */
        .cat-card { background: #f1f5f9; padding: 20px; border-radius: 12px; margin-bottom: 24px; border: 1px solid var(--border); }
        .radio-group { display: flex; gap: 24px; margin-bottom: 20px; border-bottom: 1px solid var(--border); padding-bottom: 15px; }
        .radio-label { display: inline-flex; align-items: center; cursor: pointer; font-size: 0.95rem; font-weight: 600; color: var(--text); }
        .radio-label input[type="radio"] { margin-right: 8px; width: 18px; height: 18px; cursor: pointer; }
    </style>
</head>
<body>

<div class="container">
    <div class="header-area">
        <h1>Create or Append Menu Items</h1>
        <div class="shop-badge">Shop: <?= htmlspecialchars($shop['shop_name']); ?></div>
    </div>

    <?php if ($success): ?>
        <div class="message success">New menu catalog saved successfully.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form id="menuForm" action="save_menu.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="shop_id" value="<?= $shop['shop_id'] ?>">
        <input type="hidden" name="brand_id" value="<?= htmlspecialchars($shop['brand_id']); ?>">
        <input type="hidden" name="edit_cat_id" value="0">
        <input type="hidden" name="source" value="add_menu">

        <div class="cat-card">
            <!-- Mode switch toggle selection -->
            <div class="radio-group">
                <label class="radio-label">
                    <input type="radio" name="category_mode" value="new" checked> Create Brand New Category
                </label>
                <label class="radio-label">
                    <input type="radio" name="category_mode" value="existing"> Choose Existing Category
                </label>
            </div>

            <!-- Panel 1: Create New Category Form Block -->
            <div id="new_cat_block">
                <h3 style="margin-top:0; margin-bottom:15px; color:var(--primary);">New Category Information</h3>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px;">
                    <div>
                        <label>Main Category (English) *</label>
                        <input type="text" name="category_name_en" id="category_name_en" required placeholder="e.g. Starters">
                        <button type="button" class="translate-button" id="translateCategoryBtn">AI Translate Category</button>
                    </div>
                    <div>
                        <label>Main Category (Tamil)</label>
                        <input type="text" name="category_name_ta" id="category_name_ta" placeholder="தமிழ் பெயர்">
                    </div>
                    <div>
                        <label>Main Category (Hindi)</label>
                        <input type="text" name="category_name_hi" id="category_name_hi" placeholder="हिंदी नाम">
                    </div>
                    <div>
                        <label>Category Status</label>
                        <select name="category_status" id="category_status">
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Panel 2: Dropdown Selector List for Existing Category -->
            <div id="existing_cat_block" style="display: none;">
                <h3 style="margin-top:0; margin-bottom:15px; color:var(--primary);">Select Existing Category</h3>
                <div style="max-width: 500px;">
                    <label>Select Target Category *</label>
                    <select name="selected_cat_id" id="selected_cat_id">
                        <option value="0">-- Select Category --</option>
                        <?php foreach($categoriesList as $c): ?>
                            <option value="<?= $c['cat_id'] ?>"><?= htmlspecialchars($c['category_name_en']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <h3 style="color: var(--secondary); margin-bottom: 10px;">Menu Items Setup</h3>
        <div class="item-table-header">
            <div>Name (EN) *</div>
            <div>Name (TA)</div>
            <div>Name (HI)</div>
            <div>Description</div>
            <div>Image File</div>
            <div>Price *</div>
            <div>Portion</div>
            <div>P.Value</div>
            <div>P.Unit</div>
            <div>Sort</div>
            <div>Type</div>
            <div>Status</div>
            <div></div>
        </div>
        
        <div id="itemList"></div>
        
        <div class="button-row">
            <button type="button" class="secondary" id="addItem">+ Add Row</button>
            <button type="button" class="secondary" id="clearItems" style="background:#e2e8f0; color:var(--text);">Clear Rows</button>
            <button type="button" class="translate-button" id="translateItemsBtn" style="margin-top:0;">AI Translate Rows</button>
        </div>

        <div class="button-row" style="margin-top:32px; border-top:1px solid var(--border); padding-top:20px;">
            <button type="submit" class="primary" style="padding:12px 30px;">Save Menu Records</button>
            <a href="categories.php?shop_id=<?= $shop['shop_id']; ?>" class="btn secondary">View Shop Categories</a>
        </div>
    </form>
</div>

<script>
(function(){
    const itemList = document.getElementById('itemList');
    const addItemButton = document.getElementById('addItem');
    const clearItemsButton = document.getElementById('clearItems');
    const menuForm = document.getElementById('menuForm');

    // Toggle Category Modes Display and Validation
    const categoryModeRadios = document.querySelectorAll('input[name="category_mode"]');
    const newCatBlock = document.getElementById('new_cat_block');
    const existingCatBlock = document.getElementById('existing_cat_block');
    const categoryNameEnInput = document.getElementById('category_name_en');
    const selectedCatIdDropdown = document.getElementById('selected_cat_id');

    categoryModeRadios.forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (e.target.value === 'new') {
                newCatBlock.style.display = 'block';
                existingCatBlock.style.display = 'none';
                categoryNameEnInput.setAttribute('required', 'required');
                selectedCatIdDropdown.removeAttribute('required');
            } else {
                newCatBlock.style.display = 'none';
                existingCatBlock.style.display = 'block';
                categoryNameEnInput.removeAttribute('required');
                selectedCatIdDropdown.setAttribute('required', 'required');
            }
        });
    });

    // Handle Form Submission Validation
    menuForm.addEventListener('submit', function(e) {
        const mode = document.querySelector('input[name="category_mode"]:checked').value;
        if (mode === 'existing' && selectedCatIdDropdown.value === "0") {
            e.preventDefault();
            alert('Please select a valid existing category from the list.');
        }
    });

    function addItemRow() {
        const row = document.createElement('div');
        row.className = 'item-row';

        row.innerHTML = `
            <input type="hidden" name="item_ids[]" value="">
            <input type="text" name="item_names_en[]" placeholder="Item name (EN)" required>
            <input type="text" name="item_names_ta[]" placeholder="Name (TA)">
            <input type="text" name="item_names_hi[]" placeholder="Name (HI)">
            <input type="text" name="item_descriptions[]" placeholder="Description">
            <input type="file" name="item_images_files[]" accept="image/*">
            <input type="hidden" name="item_existing_images[]" value="">
            <input type="number" name="item_prices[]" placeholder="0.00" step="0.01" min="0" required>
            <select name="item_portion_names[]">
                <option value="Full">Full</option>
                <option value="Half (1/2)">Half (1/2)</option>
                <option value="KG">KG</option>
                <option value="Grams">Grams</option>
                <option value="250g">250g</option>
                <option value="500g">500g</option>
            </select>
            <input type="number" name="item_portion_values[]" placeholder="Value" step="0.01">
            <input type="text" name="item_portion_units[]" placeholder="Unit">
            <input type="number" name="item_sort_orders[]" value="0">
            <select name="item_is_vegs[]"><option value="1">Veg</option><option value="0">Non-Veg</option></select>
            <select name="item_statuses[]"><option value="1">Active</option><option value="0">Inactive</option></select>
            <button type="button" class="remove-btn">✕</button>
        `;

        row.querySelector('.remove-btn').addEventListener('click', () => {
            if(itemList.children.length > 1) row.remove();
        });

        const inputEn = row.querySelector('input[name="item_names_en[]"]');
        const inputTa = row.querySelector('input[name="item_names_ta[]"]');
        const inputHi = row.querySelector('input[name="item_names_hi[]"]');
        inputEn.addEventListener('input', () => {
            inputTa.value = inputEn.value;
            inputHi.value = inputEn.value;
        });

        itemList.appendChild(row);
    }

    addItemButton.addEventListener('click', addItemRow);
    clearItemsButton.addEventListener('click', () => { itemList.innerHTML = ''; addItemRow(); });
    
    addItemRow(); // Init first row

    // Translation Utility Accessors
    async function callAiTranslate(text) {
        try {
            const r = await fetch('translate_menu.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ text }) });
            return await r.json();
        } catch(e) { return null; }
    }

    document.getElementById('translateCategoryBtn').addEventListener('click', async () => {
        const text = document.getElementById('category_name_en').value.trim();
        if (!text) return;
        const res = await callAiTranslate(text);
        if (res) {
            document.getElementById('category_name_ta').value = res.tamil || '';
            document.getElementById('category_name_hi').value = res.hindi || '';
        }
    });

    document.getElementById('translateItemsBtn').addEventListener('click', async () => {
        const rows = Array.from(itemList.querySelectorAll('.item-row'));
        const texts = rows.map(r => r.querySelector('input[name="item_names_en[]"]').value.trim()).filter(Boolean);
        if (!texts.length) return;
        const res = await callAiTranslate(texts.join('\n'));
        if (res && res.items) {
            res.items.forEach((item, idx) => {
                if (rows[idx]) {
                    rows[idx].querySelector('input[name="item_names_ta[]"]').value = item.tamil || '';
                    rows[idx].querySelector('input[name="item_names_hi[]"]').value = item.hindi || '';
                }
            });
        }
    });
})();
</script>
</body>
</html>