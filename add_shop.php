<?php
require_once __DIR__ . '/sql_configration.php';
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    // degrade gracefully — show form without brands
    $brands = [];
} else {
    $brands = [];
    $res = $conn->query("SELECT brand_id, brand_name FROM brands ORDER BY brand_name ASC");
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $brands[] = $r;
        }
        $res->free();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="ta">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Shop - Codeflex Digital Menu</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; background-color: #f4f7f6; padding: 20px; margin: 0; }
        .form-container { max-width: 650px; margin: 20px auto; background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        h2 { color: #2c3e50; margin-bottom: 20px; border-bottom: 2px solid #3498db; padding-bottom: 10px; font-size: 1.6rem; }
        h3 { color: #34495e; font-size: 1.1rem; margin-top: 20px; margin-bottom: 10px; border-left: 3px solid #3498db; padding-left: 8px; }
        .form-group { margin-bottom: 15px; text-align: left; }
        label { display: block; font-weight: 600; color: #2c3e50; margin-bottom: 6px; font-size: 0.95rem; }
        input[type="text"], input[type="tel"], input[type="time"], input[type="url"], input[type="file"], textarea, select { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; box-sizing: border-box; font-size: 1rem; background-color: #fafafa; }
        input:focus, textarea:focus, select:focus { border-color: #3498db; outline: none; background-color: #fff; }
        textarea { resize: vertical; height: 70px; }
        .row { display: flex; gap: 15px; }
        .row .form-group { flex: 1; }
        .btn-submit { background: #3498db; color: white; padding: 14px 20px; border: none; border-radius: 6px; font-size: 1.1rem; font-weight: bold; cursor: pointer; width: 100%; margin-top: 20px; transition: background 0.2s; }
        .btn-submit:hover { background: #2980b9; }
        .nav-link { display: block; text-align: center; margin-top: 15px; color: #7f8c8d; text-decoration: none; font-weight: 500; }
        .nav-link:hover { color: #3498db; }
    </style>
</head>
<body>

<div class="form-container">
    <h2>🏢 புதிய கடையை சேர்க்கவும் (Add Shop)</h2>
    
    <form action="save_shop.php" method="POST" enctype="multipart/form-data">
        
        <h3>1. அடிப்படை விவரங்கள் (Basic Info)</h3>
        <div class="form-group">
            <label>கடையின் பெயர் (Shop Name): *</label>
            <input type="text" name="shop_name" required placeholder="எ.கா: ABC ஜூஸ் கடை / கோபி கஃபே">
        </div>

        <div class="form-group">
            <label>கடை பற்றிய விவரம் (Description):</label>
            <textarea name="shop_description" placeholder="எ.கா: தரமான பிரெஷ் ஜூஸ் மற்றும் சுவையான ஸ்நாக்ஸ் கிடைக்கும் இடம்..."></textarea>
        </div>

        <div class="row">
            <div class="form-group">
                <label>தொடர்பு எண் (Contact Number): *</label>
                <input type="tel" name="shop_contact" required placeholder="98765XXXXX">
            </div>
            <div class="form-group">
                <label>மின்னஞ்சல் (Email):</label>
                <input type="email" name="shop_email" placeholder="shop@example.com">
            </div>
        </div>

        <div class="row">
            <div class="form-group">
                <label>FSSAI லைசென்ஸ் எண் (FSSAI License No):</label>
                <input type="text" name="shop_fssai" placeholder="14 இலக்க FSSAI எண்">
            </div>
        </div>

        <h3>2. கடையின் நேரங்கள் & லோகோ அப்லோட்</h3>
        <div class="row">
            <div class="form-group">
                <label>திறக்கும் நேரம் (Opening Time):</label>
                <input type="time" name="opening_time" value="09:00">
            </div>
            <div class="form-group">
                <label>மூடும் நேரம் (Closing Time):</label>
                <input type="time" name="closing_time" value="22:00">
            </div>
        </div>

        <div class="form-group">
            <label>கடையின் லோகோ / போட்டோ அப்லோட் (Upload Shop Logo/Image):</label>
            <input type="file" name="shop_image" accept="image/*">
            <small style="color: #7f8c8d;">* JPG, PNG, அல்லது WEBP ஃபார்மட் இமேஜ்களை மட்டும் அப்லோட் செய்யவும்.</small>
        </div>

        <h3>Extra Images (Gallery / Banner / Other)</h3>
        <div class="form-group">
            <label>அதிக எடுப்புகள் (Upload Additional Images):</label>
            <input type="file" name="shop_images[]" accept="image/*" multiple>
            <small style="color: #7f8c8d;">You can upload multiple images (gallery, banners, etc.).</small>
        </div>

        <div class="row">
            <div class="form-group">
                <label>Image Type for additional files:</label>
                <select name="shop_image_type">
                    <option value="gallery" selected>gallery</option>
                    <option value="banner">banner</option>
                    <option value="other">other</option>
                </select>
            </div>
            <div class="form-group">
                <label>Common Caption (optional):</label>
                <input type="text" name="shop_image_caption" placeholder="A caption applied to uploaded images">
            </div>
        </div>

        <h3>3. பிராண்ட் மற்றும் முகவரி (Brand & Address)</h3>
        <div class="form-group">
            <label>Brand (existing):</label>
            <select name="brand_id" id="brand_id">
                <option value="">-- None --</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?php echo htmlspecialchars($b['brand_id']); ?>"><?php echo htmlspecialchars($b['brand_name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Or create new Brand (optional):</label>
            <input type="text" name="brand_name_new" placeholder="Enter new brand name to create and map">
        </div>

        <h3>4. முகவரி விவரங்கள் (Address & Location)</h3>
        <div class="form-group">
            <label>முழு முகவரி (Full Address): *</label>
            <textarea name="shop_address" required placeholder="கதவு எண், தெ居 பெயர், மெயின் ரோடு..."></textarea>
        </div>

        <div class="row">
            <div class="form-group">
                <label>பகுதி (Area): *</label>
                <input type="text" name="shop_area" required placeholder="எ.கா: அடையாறு / வேளச்சேரி">
            </div>
            <div class="form-group">
                <label>நகரம்/மாவட்டம் (City/District): *</label>
                <input type="text" name="shop_city" required placeholder="எ.கா: சென்னை">
            </div>
        </div>

        <div class="row">
            <div class="form-group">
                <label>மாநிலம் (State): *</label>
                <input type="text" name="shop_state" required value="Tamil Nadu">
            </div>
            <div class="form-group">
                <label>நாடு (Country): *</label>
                <input type="text" name="shop_country" required value="India">
            </div>
        </div>

        <div class="form-group">
            <label>சூழல் மாவட்டம் / கவுண்டி (County):</label>
            <input type="text" name="shop_county" placeholder="எ.கா: Chennai, Coimbatore">
        </div>

        <h3>5. Shop Owner Credentials</h3>
        <div class="row">
            <div class="form-group">
                <label>Owner Username: *</label>
                <input type="text" name="owner_username" required placeholder="Enter owner username">
            </div>
            <div class="form-group">
                <label>Owner Password: *</label>
                <input type="password" name="owner_password" required placeholder="Enter owner password">
            </div>
            <div class="form-group">
                <label>Confirm Owner Password: *</label>
                <input type="password" name="confirm_owner_password" required placeholder="Confirm owner password">
            </div>
        </div>

        <div style="display:flex;gap:10px">
            <button type="button" id="fillSample" style="flex:0 0 180px;background:#2ecc71;color:#fff;border:none;padding:12px;border-radius:6px;cursor:pointer">Fill sample data</button>
            <button type="submit" class="btn-submit" style="flex:1">கடையைச் சேமிக்கவும்</button>
        </div>
    </form>
    <div id="result" style="margin-top:15px"></div>

    <script>
    (function(){
        const form = document.querySelector('form');
        const result = document.getElementById('result');
        const fill = document.getElementById('fillSample');

        fill.addEventListener('click', function(){
            // populate sample values (won't set file inputs)
            form.shop_name.value = 'Demo Cafe';
            form.shop_description.value = 'Fresh coffee and snacks - demo shop.';
            form.shop_contact.value = '9876543210';
            form.shop_email.value = 'demo@cafedemo.test';
            form.shop_fssai.value = '12345678901234';
            form.opening_time.value = '08:00';
            form.closing_time.value = '20:00';
            form.shop_address.value = '123 Demo Street, Demo Area';
            form.shop_area.value = 'Demo Area';
            form.shop_city.value = 'Demo City';
            form.shop_state.value = 'Demo State';
            form.shop_country.value = 'Demo Country';
            form.shop_image_caption.value = 'Demo image caption';
            form.owner_username.value = 'owner' + Date.now();
            form.owner_password.value = 'Password123!';
            form.confirm_owner_password.value = 'Password123!';
        });

        form.addEventListener('submit', function(e){
            e.preventDefault();
            result.innerText = 'Saving...';
            const fd = new FormData(form);
            fetch('save_shop.php', {
                method: 'POST',
                body: fd,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(r => r.text()).then(txt => {
                let data;
                try {
                    data = JSON.parse(txt);
                } catch (err) {
                    result.innerHTML = '<strong>Invalid JSON response</strong><pre>' + txt.replace(/</g,'&lt;') + '</pre>';
                    return;
                }
                if (data.success) {
                    result.innerHTML = '<strong>Saved.</strong> Shop ID: ' + (data.shop_id || 'N/A') + '<br><a href="add_shop.php">Add another</a>';
                    form.reset();
                } else {
                    result.innerHTML = '<strong>Error:</strong> ' + (data.error || data.details || 'Unknown error');
                    if (data.debug) result.innerHTML += '<pre>' + data.debug.replace(/</g,'&lt;') + '</pre>';
                }
            }).catch(err => {
                result.innerHTML = '<strong>Request failed:</strong> ' + err;
            });
        });
    })();
    </script>
    
    <a href="add_menu.php" class="nav-link">➡️ மெனு சேர்க்கும் பக்கத்திற்கு செல்ல (Go to Add Menu)</a>
</div>

</body>
</html>