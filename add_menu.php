<?php
require_once __DIR__ . '/sql_configration.php';

$shopId = isset($_GET['shop_id']) ? (int)$_GET['shop_id'] : 0;
if ($shopId <= 0) {
    echo '<p style="color:red;">Shop ID is required in the URL (example: add_menu.php?shop_id=1).</p>';
    exit;
}

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die('Database connection failed: ' . $conn->connect_error);
}
$stmt = $conn->prepare("SELECT shop_id, shop_name, brand_id FROM shops WHERE shop_id = ? AND status = 1");
$stmt->bind_param('i', $shopId);
$stmt->execute();
$result = $stmt->get_result();
$shop = $result ? $result->fetch_assoc() : null;
$stmt->close();

$categoriesList = [];
$editedCategory = null;
$editedItems = [];
$editCategoryId = isset($_GET['edit_category']) ? (int)$_GET['edit_category'] : 0;

if ($shop) {
    $stmt = $conn->prepare("SELECT cat_id, category_name_en, status FROM menu_categories WHERE shop_id = ? ORDER BY category_name_en");
    $stmt->bind_param('i', $shopId);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $categoriesList[] = $row;
        }
        $result->free();
    }
    $stmt->close();

    if ($editCategoryId > 0) {
        $stmt = $conn->prepare("SELECT cat_id, category_name_en, category_name_ta, category_name_hi, status FROM menu_categories WHERE cat_id = ? AND shop_id = ? LIMIT 1");
        $stmt->bind_param('ii', $editCategoryId, $shopId);
        $stmt->execute();
        $result = $stmt->get_result();
        $editedCategory = $result ? $result->fetch_assoc() : null;
        $stmt->close();
        if ($editedCategory) {
            $stmt = $conn->prepare("SELECT item_name_en, item_name_ta, item_name_hi, price, status FROM menu_items WHERE cat_id = ? ORDER BY item_id");
            $stmt->bind_param('i', $editCategoryId);
            $stmt->execute();
            $res2 = $stmt->get_result();
            if ($res2) {
                while ($itemRow = $res2->fetch_assoc()) {
                    $editedItems[] = [
                        'name' => $itemRow['item_name_en'],
                        'name_ta' => $itemRow['item_name_ta'],
                        'name_hi' => $itemRow['item_name_hi'],
                        'price' => $itemRow['price'],
                        'status' => (int)$itemRow['status'],
                    ];
                }
                $res2->free();
            }
            $stmt->close();
        }
    }
}

$conn->close();

if (!$shop) {
    echo '<p style="color:red;">Shop not found or inactive.</p>';
    exit;
}

$success = isset($_GET['success']) ? true : false;
$error = isset($_GET['error']) ? $_GET['error'] : null;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Menu for <?= htmlspecialchars($shop['shop_name']); ?></title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background: #f4f7f6; margin: 0; padding: 20px; }
        .container { max-width: 820px; margin: auto; background: #fff; padding: 24px; border-radius: 16px; box-shadow: 0 14px 40px rgba(0,0,0,.08); }
        h1 { margin-top: 0; color: #2c3e50; }
        label { display: block; margin: 18px 0 6px; font-weight: 600; }
        input[type="text"], select { width: 100%; padding: 12px 14px; border: 1px solid #ccc; border-radius: 10px; font-size: 1rem; }
        .button-row { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 18px; }
        button { border: none; border-radius: 10px; cursor: pointer; padding: 12px 18px; font-size: 1rem; }
        button.primary { background: #3498db; color: white; }
        button.secondary { background: #7f8c8d; color: white; }
        .translate-button { background: #16a085; color: white; }
        .item-row { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto auto; gap: 12px; margin-bottom: 12px; align-items: center; }
        .item-row input, .item-row select { width: 100%; }
        .item-row button { background: #e74c3c; color: white; width: 42px; height: 42px; border-radius: 10px; }
        .status-row { display: grid; grid-template-columns: repeat(auto-fit,minmax(160px,1fr)); gap: 12px; }
        .message { margin: 18px 0; padding: 14px 18px; border-radius: 12px; }
        .message.success { background: #eafaf1; color: #1d7a3d; }
        .message.error { background: #fdecea; color: #a12f2f; }
    </style>
</head>

<body>

<div class="container">
    <h1>Add Menu for <?= htmlspecialchars($shop['shop_name']); ?></h1>
    <?php if ($success): ?>
        <div class="message success">Category and items saved successfully.</div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="message error"><?= htmlspecialchars($error); ?></div>
    <?php endif; ?>

<form id="menuForm" action="save_menu.php" method="POST">
    <input type="hidden" name="shop_id" value="<?= $shop['shop_id'] ?>">
    <input type="hidden" name="brand_id" value="<?= htmlspecialchars($shop['brand_id']); ?>">
    <input type="hidden" name="edit_cat_id" value="<?= $editedCategory ? $editedCategory['cat_id'] : 0; ?>">

    <p><?= htmlspecialchars($shop['shop_name']) ?></p>

    <?php if (count($categoriesList)): ?>
        <label>Edit Existing Category</label>
        <select id="editCategorySelect">
            <option value="0">Create new category</option>
            <?php foreach ($categoriesList as $categoryOption): ?>
                <option value="<?= $categoryOption['cat_id']; ?>" <?= $editedCategory && $editedCategory['cat_id'] === $categoryOption['cat_id'] ? 'selected' : ''; ?>>
                    <?= htmlspecialchars($categoryOption['category_name_en']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <label>Main Category (English)</label>
    <input type="text" name="category_name_en" id="category_name_en" required value="<?= htmlspecialchars($editedCategory['category_name_en'] ?? ''); ?>">
    <button type="button" class="translate-button" id="translateCategoryBtn">AI Translate Category</button>

    <label>Main Category (Tamil)</label>
    <input type="text" name="category_name_ta" id="category_name_ta" value="<?= htmlspecialchars($editedCategory['category_name_ta'] ?? ''); ?>">

    <label>Main Category (Hindi)</label>
    <input type="text" name="category_name_hi" id="category_name_hi" value="<?= htmlspecialchars($editedCategory['category_name_hi'] ?? ''); ?>">

    <label>Category Status</label>
    <select name="category_status" id="category_status">
        <option value="1" <?= !$editedCategory || $editedCategory['status'] == 1 ? 'selected' : ''; ?>>Active</option>
        <option value="0" <?= $editedCategory && $editedCategory['status'] == 0 ? 'selected' : ''; ?>>Inactive</option>
    </select>

    <label>Menu Items</label>
    <div id="itemList"></div>
    <div class="button-row">
        <button type="button" class="secondary" id="addItem">+ Add item</button>
        <button type="button" class="secondary" id="clearItems">Clear all</button>
        <button type="button" class="translate-button" id="translateItemsBtn">AI Translate Items</button>
    </div>

    <div class="button-row" style="margin-top:24px;">
        <button type="submit" class="primary">Save Category + Items</button>
        <a href="categories.php?shop_id=<?= $shop['shop_id']; ?>" style="text-decoration:none"><button type="button" class="secondary">View Shop Categories</button></a>
    </div>
</form>

<script>
(function(){
    const itemList = document.getElementById('itemList');
    const addItemButton = document.getElementById('addItem');
    const clearItemsButton = document.getElementById('clearItems');
    const menuForm = document.getElementById('menuForm');
    const editSelect = document.getElementById('editCategorySelect');

    function attachAutoTranslate(inputEn, inputTa, inputHi) {
        inputEn.addEventListener('input', function() {
            const value = inputEn.value;
            inputTa.value = value;
            inputHi.value = value;
        });
    }

    function addItemRow(valueEn = '', valueTa = '', valueHi = '', valuePrice = '', status = 1) {
        const row = document.createElement('div');
        row.className = 'item-row';

        const inputEn = document.createElement('input');
        inputEn.type = 'text';
        inputEn.name = 'item_names_en[]';
        inputEn.value = valueEn;
        inputEn.placeholder = 'Item name (EN)';
        inputEn.required = true;

        const inputTa = document.createElement('input');
        inputTa.type = 'text';
        inputTa.name = 'item_names_ta[]';
        inputTa.value = valueTa;
        inputTa.placeholder = 'Item name (TA)';

        const inputHi = document.createElement('input');
        inputHi.type = 'text';
        inputHi.name = 'item_names_hi[]';
        inputHi.value = valueHi;
        inputHi.placeholder = 'Item name (HI)';

        const inputPrice = document.createElement('input');
        inputPrice.type = 'number';
        inputPrice.name = 'item_prices[]';
        inputPrice.value = valuePrice;
        inputPrice.placeholder = 'Price';
        inputPrice.step = '0.01';
        inputPrice.min = '0';

        const select = document.createElement('select');
        select.name = 'item_statuses[]';
        select.innerHTML = '<option value="1">Active</option><option value="0">Inactive</option>';
        select.value = status.toString();

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.textContent = '✕';
        removeButton.addEventListener('click', function() {
            row.remove();
        });

        row.appendChild(inputEn);
        row.appendChild(inputTa);
        row.appendChild(inputHi);
        row.appendChild(inputPrice);
        row.appendChild(select);
        row.appendChild(removeButton);
        itemList.appendChild(row);

        attachAutoTranslate(inputEn, inputTa, inputHi);
    }

    addItemButton.addEventListener('click', function() {
        addItemRow('');
    });

    clearItemsButton.addEventListener('click', function() {
        itemList.innerHTML = '';
    });

    const editedItems = <?= json_encode($editedItems); ?>;
    if (editedItems.length > 0) {
        itemList.innerHTML = '';
        editedItems.forEach(function(item) { addItemRow(item.name, item.name_ta || '', item.name_hi || '', item.price || '', item.status); });
    } else {
        addItemRow('Espresso', '', '', '', 1);
        addItemRow('Cappuccino', '', '', '', 1);
    }

    const categoryNameEnInput = document.getElementById('category_name_en');
    const categoryNameTaInput = document.getElementById('category_name_ta');
    const categoryNameHiInput = document.getElementById('category_name_hi');
    const translateCategoryBtn = document.getElementById('translateCategoryBtn');
    const translateItemsBtn = document.getElementById('translateItemsBtn');

    if (categoryNameEnInput) {
        categoryNameEnInput.addEventListener('input', function() {
            const value = categoryNameEnInput.value;
            categoryNameTaInput.value = value;
            categoryNameHiInput.value = value;
        });
    }

    async function callAiTranslate(text) {
        try {
            const response = await fetch('translate_menu.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ text }),
            });
            const data = await response.json();
            return data;
        } catch (error) {
            console.error('Translation error', error);
            return null;
        }
    }

    if (translateCategoryBtn) {
        translateCategoryBtn.addEventListener('click', async function() {
            const text = categoryNameEnInput.value.trim();
            if (!text) return;
            const result = await callAiTranslate(text);
            if (result) {
                categoryNameTaInput.value = result.tamil;
                categoryNameHiInput.value = result.hindi;
            }
        });
    }

    if (translateItemsBtn) {
        translateItemsBtn.addEventListener('click', async function() {
            const rows = Array.from(itemList.querySelectorAll('.item-row'));
            const englishTexts = rows.map(row => row.querySelector('input[name="item_names_en[]"]').value.trim()).filter(Boolean);
            if (!englishTexts.length) return;
            const result = await callAiTranslate(englishTexts.join('\n'));
            if (result && result.items) {
                result.items.forEach((item, index) => {
                    const row = rows[index];
                    if (!row) return;
                    row.querySelector('input[name="item_names_ta[]"]').value = item.tamil;
                    row.querySelector('input[name="item_names_hi[]"]').value = item.hindi;
                });
            }
        });
    }

    if (editSelect) {
        editSelect.addEventListener('change', function() {
            const selected = this.value;
            const baseUrl = window.location.pathname + '?shop_id=<?= $shopId; ?>';
            window.location.href = selected && selected !== '0' ? baseUrl + '&edit_category=' + encodeURIComponent(selected) : baseUrl;
        });
    }

    menuForm.addEventListener('submit', function(event) {
        const values = Array.from(itemList.querySelectorAll('input[name="item_names_en[]"]'))
            .map(input => input.value.trim())
            .filter(Boolean);

        if (!values.length) {
            event.preventDefault();
            alert('Please add at least one menu item.');
            return;
        }
    });
})();
</script>

</body>
</html>