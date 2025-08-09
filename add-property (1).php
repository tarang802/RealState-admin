<?php
session_start();

// This top block handles the asynchronous form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['csrf_token'])) {
    header('Content-Type: application/json');
    
    // Security and Session Checks
    if (!isset($_SESSION['admin_id'])) {
        echo json_encode(['success' => false, 'message' => '❌ Unauthorized action. Please log in again.']);
        exit();
    }
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        echo json_encode(['success' => false, 'message' => '❌ Invalid request. Please refresh the page and try again.']);
        exit();
    }

    include 'db.php';
    $conn->begin_transaction();

    try {
        // --- VIDEO HANDLING LOGIC ---
        $video_path_to_db = $_POST['video_url'] ?? ''; // Default to YouTube URL

        if (isset($_FILES['video_upload']) && $_FILES['video_upload']['error'] === UPLOAD_ERR_OK) {
            $upload_dir_videos = 'uploads/videos/';
            if (!is_dir($upload_dir_videos)) mkdir($upload_dir_videos, 0755, true);
            $video_filename = time() . '_' . uniqid() . '_' . basename($_FILES['video_upload']['name']);
            $target_path = $upload_dir_videos . $video_filename;
            if (move_uploaded_file($_FILES['video_upload']['tmp_name'], $target_path)) {
                $video_path_to_db = $target_path;
            }
        }

        // --- PRICE HANDLING LOGIC (from Price + Unit) ---
        $price_input = (float)($_POST['price'] ?? 0);
        $price_unit = $_POST['price_unit'] ?? '';
        $absolute_price = $price_input; // Default
        if ($price_unit === 'Lakhs') { $absolute_price = $price_input * 100000; }
        elseif ($price_unit === 'Crores') { $absolute_price = $price_input * 10000000; }
        elseif ($price_unit === 'Thousands') { $absolute_price = $price_input * 1000; }

        $property_code = 'DG-' . time();
        
        $sql = "INSERT INTO properties (property_code, name, property_type, configuration, facing, status, listing_type, location, project_name, size, floor, parking, price, price_unit, rent, deposit, move_in_date, description, video_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssssssssssdsssss", $property_code, $_POST['name'], $_POST['property_type'], $_POST['configuration'], $_POST['facing'], $_POST['status'], $_POST['listing_type'], $_POST['location'], $_POST['project_name'], $_POST['size'], $_POST['floor'], $_POST['parking'], $absolute_price, $price_unit, $_POST['rent'], $_POST['deposit'], $_POST['move_in_date'], $_POST['description'], $video_path_to_db);
        
        $stmt->execute();
        $property_id = $conn->insert_id;
        $stmt->close();

        // --- NEW IMAGE UPLOAD LOGIC (NO CROPPING) ---
        if ($property_id && isset($_FILES['images'])) {
            $upload_dir = 'uploads/';
            if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
            $img_stmt = $conn->prepare("INSERT INTO property_images (property_id, original_filename, thumbnail_filename, display_order) VALUES (?, ?, ?, ?)");
            foreach ($_FILES['images']['tmp_name'] as $key => $tmp_name) {
                if ($_FILES['images']['error'][$key] === UPLOAD_ERR_OK) {
                    $image_filename = $property_id . '_' . time() . '_' . uniqid() . '_' . basename($_FILES['images']['name'][$key]);
                    $target_file = $upload_dir . $image_filename;
                    if (move_uploaded_file($tmp_name, $target_file)) {
                        $img_stmt->bind_param("issi", $property_id, $image_filename, $image_filename, $key);
                        $img_stmt->execute();
                    }
                }
            }
            $img_stmt->close();
        }

        $conn->commit();
        echo json_encode(['success' => true, 'message' => '✅ New property added successfully!']);

    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => '❌ An error occurred: ' . $e->getMessage()]);
    }
    exit();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Add New Property - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* YOUR ORIGINAL CSS IS PRESERVED */
        body { margin: 0; font-family: 'Segoe UI', sans-serif; background: linear-gradient(135deg, #e8f0ff, #fde7f9); transition: background 0.3s ease; }
        body.dark-mode { background: linear-gradient(135deg, #0f0f0f, #2e1a2b); }
        main { padding: 1rem; box-sizing: border-box; min-height: 100vh; }
        .admin-form-container { max-width: 800px; margin: auto; padding: 2.5rem; border-radius: 16px; background: rgba(255, 255, 255, 0.2); backdrop-filter: blur(15px); -webkit-backdrop-filter: blur(15px); box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15); border: 1px solid rgba(255, 255, 255, 0.2); color: #1e1e2f; }
        body.dark-mode .admin-form-container { background: rgba(30, 30, 30, 0.5); border-color: rgba(255, 255, 255, 0.1); color: #f0f0f0; }
        .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem; }
        h2 { margin: 0; font-size: 1.8rem; }
        .btn { background: #1e1e2f; color: white; padding: 0.6rem 1.2rem; border-radius: 6px; text-decoration: none; font-weight: bold; border: none; cursor: pointer; transition: background-color 0.3s; }
        .btn:hover { background: #333; }
        body.dark-mode .btn { background: #f0f0f0; color: #1e1e2f; }
        body.dark-mode .btn:hover { background: #ddd; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-group.full-width { grid-column: 1 / -1; }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        .form-group { position: relative; }
        .ai-button { position: absolute; right: 0; top: 0; padding: 4px 8px; font-size: 10px; background: #6c5ce7; color: white; border-radius: 4px; cursor: pointer; user-select: none; border: none; }
        body.dark-mode .ai-button { background: #a29bfe; color: black; }
        .ai-warning { text-align: center; padding: 0.8rem; border-radius: 6px; margin-bottom: 1.5rem; font-weight: 600; background-color: #ffebe6; color: #c0392b; border: 1px solid #e74c3c; }
        input, select, textarea { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; background-color: rgba(255, 255, 255, 0.5); box-sizing: border-box; }
        textarea { resize: vertical; min-height: 120px; }
        body.dark-mode input, body.dark-mode select, body.dark-mode textarea { background-color: rgba(43, 43, 43, 0.5); color: white; border: 1px solid #444; }
        .price-input-group { display: flex; gap: 10px; }
        .price-in-words { font-size: 0.9rem; color: #555; margin-top: 0.5rem; height: 1em; }
        body.dark-mode .price-in-words { color: #ccc; }
        .submit-btn { width: 100%; padding: 1rem; font-size: 1.1rem; font-weight: bold; background-color: #3498db; color: white; }
        .message { text-align: center; padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; font-weight: bold; }
        .message.success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background-color: #f8d7da; color: #721c24; border-color: #f5c6cb; }
        @media (max-width: 700px) { .admin-form-container { background: #ffffff; backdrop-filter: none; -webkit-backdrop-filter: none; padding: 1.5rem; } body.dark-mode .admin-form-container { background: #1e1e2f; } .form-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body class="admin-page">
  <main>
    <div class="admin-form-container">
      <div class="form-header">
        <h2>➕ Add New Property</h2>
        <div style="display: flex; gap: 10px;">
          <a href="dashboard.php" class="btn">⬅ Back</a>
          <button type="button" class="btn" onclick="toggleDarkMode()">🌓 Mode</button>
        </div>
      </div>
      <div id="form-message-container"></div>
      <p class="ai-warning">🚨 AI can make mistakes, so please double-check the generated content.</p>
      
      <form id="add-property-form" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        <div class="form-grid">
            <div class="form-group"><label for="listing_type">Listing Type</label><input type="text" name="listing_type" placeholder="e.g., For Sale, New Project" required></div>
            <div class="form-group"><label for="property_type">Property Type</label><select name="property_type" required><option value="">-- Select --</option><option value="Apartment">Apartment</option><option value="Villa/Row House">Villa/Row House</option><option value="Plot/Land">Plot/Land</option><option value="Independent Building">Independent Building</option><option value="Commercial Property">Commercial Property</option></select></div>
            <div class="form-group"><label for="configuration">Configuration</label><input type="text" name="configuration" placeholder="e.g., 2 BHK, 3 BHK + Study"></div>
            <div class="form-group"><label for="facing">Facing</label><select name="facing"><option value="">-- Select --</option><option value="North">North</option><option value="South">South</option><option value="East">East</option><option value="West">West</option></select></div>
            <div class="form-group"><label for="status">Status</label><select name="status"><option value="">-- Select --</option><option value="Ready to move-in">Ready to move-in</option><option value="Under Construction">Under Construction</option></select></div>
            <div class="form-group"><label for="location">Location</label><input type="text" name="location" placeholder="e.g., Koramangala, Bangalore" required></div>
            <div class="form-group full-width"><label for="price">Price</label><div class="price-input-group"><input type="number" name="price" id="price" step="0.01" placeholder="e.g., 75.5"><select name="price_unit" id="price_unit"><option value="">-- Select Unit --</option><option value="Thousands">Thousands</option><option value="Lakhs">Lakhs</option><option value="Crores">Crores</option></select></div><div class="price-in-words" id="priceInWords"></div></div>
            <div class="form-group"><label for="project_name">Project Name</label><input type="text" name="project_name"></div>
            <div class="form-group"><label for="name">Property Title *</label><input type="text" name="name" required></div>
            <div class="form-group"><label for="size">Size (e.g., 1200 sqft)</label><input type="text" name="size"></div>
            <div class="form-group"><label for="floor">Floor</label><input type="text" name="floor"></div>
            <div class="form-group"><label for="parking">Parking</label><input type="text" name="parking"></div>
            <div class="form-group"><label for="rent">Expected Rent</label><input type="text" name="rent"></div>
            <div class="form-group"><label for="deposit">Deposit</label><input type="text" name="deposit"></div>
            <div class="form-group"><label for="move_in_date">Move-in Date</label><input type="text" name="move_in_date" placeholder="e.g., Immediate or Jan 2026"></div>
            <div class="form-group full-width"><label for="description">Description</label><span class="ai-button" id="generate-description-btn">✨ Generate with AI</span><textarea name="description" id="description" rows="5"></textarea></div>
            <div class="form-group full-width"><label>🎥 Video</label><button type="button" class="btn" onclick="document.getElementById('videoOptions').style.display = 'block'; this.style.display='none';">Add Video Option</button><div id="videoOptions" style="display: none; margin-top: 1rem; border:1px dashed #ccc; padding:1rem; border-radius:6px;"><label for="video_upload">Upload Video File</label><input type="file" name="video_upload" accept="video/*"><p style="text-align: center; font-weight: bold; margin: 1rem 0;">OR</p><label for="video_url">Paste YouTube Link</label><input type="text" name="video_url" placeholder="Paste the full YouTube URL here"></div></div>
            
            <div class="form-group full-width">
                <label for="images">Property Images (Select multiple files)</label>
                <input type="file" id="images" name="images[]" multiple accept="image/*">
            </div>
            
            <div class="form-group full-width"><button type="submit" class="btn submit-btn">Add Property</button></div>
        </div>
      </form>
    </div>
  </main>
  
  <script>
    // All of your original JS functions are PRESERVED
    function toggleDarkMode() { document.body.classList.toggle('dark-mode'); localStorage.setItem('theme', document.body.classList.contains('dark-mode') ? 'dark' : 'light'); }
    window.onload = () => { if (localStorage.getItem('theme') === 'dark') { document.body.classList.add('dark-mode'); } };

    // Price-in-words script is RESTORED
    const priceInput = document.getElementById("price"); 
    const priceUnitSelect = document.getElementById("price_unit"); 
    const priceInWordsDiv = document.getElementById("priceInWords");
    function convertPriceToWords() { const num = parseFloat(priceInput.value); const unit = priceUnitSelect.value; if(priceInWordsDiv){ priceInWordsDiv.innerText = isNaN(num) || !unit ? "" : "Equivalent to: " + numberToWords(num, unit) + " Rupees"; } }
    function numberToWords(num, unit) { let val = 0; if (unit === 'Lakhs') val = num * 100000; else if (unit === 'Crores') val = num * 10000000; else if(unit === 'Thousands') val = num * 1000; else return ""; if(isNaN(val)) return ""; const a = ["", "one ", "two ", "three ", "four ", "five ", "six ", "seven ", "eight ", "nine ", "ten ", "eleven ", "twelve ", "thirteen ", "fourteen ", "fifteen ", "sixteen ", "seventeen ", "eighteen ", "nineteen "]; const b = ["", "", "twenty ", "thirty ", "forty ", "fifty ", "sixty ", "seventy ", "eighty ", "ninety "]; function inWords(n) { let str = ''; if (n > 99) { str += a[Math.floor(n/100)] + "hundred "; n %= 100; } if (n > 19) { str += b[Math.floor(n/10)] + a[n%10]; } else { str += a[n]; } return str; } let output = ""; output += (val > 9999999) ? inWords(Math.floor(val/10000000)) + "crore " : ""; val %= 10000000; output += (val > 99999) ? inWords(Math.floor(val/100000)) + "lakh " : ""; val %= 100000; output += (val > 999) ? inWords(Math.floor(val/1000)) + "thousand " : ""; val %= 1000; output += inWords(val); return output.trim().split(' ').map(s => s.charAt(0).toUpperCase() + s.substring(1)).join(' '); }
    priceInput.addEventListener("input", convertPriceToWords); 
    priceUnitSelect.addEventListener("change", convertPriceToWords);

    // AI Generator script with disclaimer is RESTORED
    document.getElementById('generate-description-btn').addEventListener('click', function() {
        const button = this; const descriptionBox = document.getElementById('description'); const type = document.querySelector('[name=property_type]').value; const location = document.querySelector('[name=location]').value;
        if (!type || !location) { alert('Please enter a "Property Type" and "Location" first to get a more accurate AI description!'); return; }
        const propertyDetails = { type: type, location: location, config: document.querySelector('[name=configuration]').value, size: document.querySelector('[name=size]').value, status: document.querySelector('[name=status]').value, project_name: document.querySelector('[name=project_name]').value };
        button.textContent = 'Generating...'; button.disabled = true; descriptionBox.value = 'Please wait, contacting the AI...';
        fetch('generate-ai-description.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(propertyDetails) })
        .then(response => { if (!response.ok) { return response.text().then(text => { throw new Error(text) }); } return response.text(); })
        .then(data => { descriptionBox.value = data; button.textContent = '✨ Generate with AI'; button.disabled = false; })
        .catch(error => { descriptionBox.value = 'Sorry, an error occurred. ' + error.message; button.textContent = '✨ Generate with AI'; button.disabled = false; });
    });

    // New, simplified form submission script
    document.getElementById('add-property-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        const messageContainer = document.getElementById('form-message-container');
        const formData = new FormData(form);
        
        submitBtn.disabled = true;
        submitBtn.textContent = 'Uploading...';
        messageContainer.innerHTML = '';

        try {
            const response = await fetch('add-property.php', { method: 'POST', body: formData });
            const result = await response.json();
            
            const messageEl = document.createElement('p');
            messageEl.className = `message ${result.success ? 'success' : 'error'}`;
            messageEl.textContent = result.message;
            messageContainer.innerHTML = '';
            messageContainer.appendChild(messageEl);

            if (result.success) {
                form.reset();
            }
        } catch (error) {
            messageContainer.innerHTML = `<p class="message error">An unexpected error occurred. Please check the console.</p>`;
            console.error('Submission Error:', error);
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Add Property';
        }
    });
  </script>
</body>
</html>