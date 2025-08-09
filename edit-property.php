<?php
// --- SETUP: Placed at the very top ---
session_start();
include 'db.php';

// Generate a CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// --- BLOCK TO HANDLE ALL AJAX REQUESTS ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false, 'message' => 'An unknown error occurred.'];

    // Security check for session and CSRF token
    if (!isset($_SESSION['admin_id']) || !isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        $response['message'] = 'Authorization error. Please refresh and try again.';
        echo json_encode($response);
        exit();
    }
    
    $property_id = (int)($_POST['property_id'] ?? 0);
    $action = $_POST['action'];

    if ($action === 'update_details') {
        // Prepare fields to be updated
        // *** ADDED 'video_url' TO THIS ARRAY ***
        $fields = ['name', 'property_type', 'configuration', 'facing', 'status', 'listing_type', 'location', 'project_name', 'size', 'floor', 'parking', 'rent', 'deposit', 'move_in_date', 'description', 'video_url'];
        
        $sql_parts = []; 
        $params = []; 
        $types = '';

        foreach ($fields as $field) { 
            $sql_parts[] = "$field = ?"; 
            $params[] = $_POST[$field] ?? ''; 
            $types .= 's'; 
        }

        // Handle price separately as it's a calculated number
        $price_input = (float)($_POST['price'] ?? 0); 
        $price_unit = $_POST['price_unit'] ?? ''; 
        $absolute_price = $price_input; // Default
        if ($price_unit === 'Lakhs') { $absolute_price = $price_input * 100000; } 
        elseif ($price_unit === 'Crores') { $absolute_price = $price_input * 10000000; }
        
        $sql_parts[] = "price = ?"; 
        $params[] = $absolute_price; 
        $types .= 'd'; // 'd' for double/decimal

        $sql = "UPDATE properties SET " . implode(', ', $sql_parts) . " WHERE id = ?";
        $params[] = $property_id; 
        $types .= 'i';
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            $response = ['success' => true, 'message' => '✅ Details updated successfully!'];
        } else {
            $response = ['success' => false, 'message' => '❌ Database update failed.'];
        }
        $stmt->close();
    }
    // (Other actions like deleting/adding images would go here if needed)

    echo json_encode($response);
    exit();
}

// --- REGULAR PAGE LOAD LOGIC ---
$property_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$property_id) { 
    header("Location: manage-properties.php"); 
    exit(); 
}

$stmt_fetch = $conn->prepare("SELECT * FROM properties WHERE id = ?");
$stmt_fetch->bind_param("i", $property_id);
$stmt_fetch->execute();
$property = $stmt_fetch->get_result()->fetch_assoc();
$stmt_fetch->close();

if (!$property) { 
    echo "Property not found."; 
    exit(); 
}

// (Image fetching logic can be added here if you want to manage images on this page)
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Edit Property - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <style>
        /* Basic styling for a clean edit form */
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; background-color: #f4f6f9; margin: 0; padding: 2rem; }
        .admin-form-container { max-width: 800px; margin: auto; background: #fff; padding: 2.5rem; border-radius: 12px; box-shadow: 0 5px 25px rgba(0,0,0,0.1); }
        .form-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem; border-bottom: 1px solid #e9eef2; padding-bottom: 1rem; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-group { margin-bottom: 1rem; }
        .full-width { grid-column: 1 / -1; }
        label { font-weight: 600; display: block; margin-bottom: 0.5rem; }
        input, select, textarea { width: 100%; padding: 0.8rem; border-radius: 6px; border: 1px solid #ccc; font-size: 1rem; box-sizing: border-box; }
        textarea { min-height: 120px; }
        .btn { background: #003366; color: white; padding: 0.8rem 1.5rem; border-radius: 6px; cursor: pointer; border:none; text-decoration:none; font-weight:bold; }
        .btn-save { background-color: #27ae60; }
        #form-message-container { margin-bottom: 1rem; text-align: center; font-weight: bold; }
    </style>
</head>
<body>
  <main>
    <div class="admin-form-container">
      <div class="form-header">
        <h2>✏️ Edit Property</h2>
        <div><a href="manage-properties.php" class="btn">⬅ Back to List</a></div>
      </div>
      <div id="form-message-container"></div>
      
      <form id="edit-property-form">
        <input type="hidden" name="action" value="update_details">
        <input type="hidden" name="property_id" value="<?= $property_id ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token']) ?>">
        
        <div class="form-grid">
            <div class="form-group"><label>Property Title *</label><input type="text" name="name" value="<?= htmlspecialchars($property['name']) ?>" required></div>
            <div class="form-group"><label>Location</label><input type="text" name="location" value="<?= htmlspecialchars($property['location']) ?>" required></div>
            
            <div class="form-group"><label for="listing_type">Listing Type</label><input type="text" name="listing_type" value="<?= htmlspecialchars($property['listing_type']) ?>"></div>
            <div class="form-group"><label for="property_type">Property Type</label><input type="text" name="property_type" value="<?= htmlspecialchars($property['property_type']) ?>"></div>
            <div class="form-group"><label for="configuration">Configuration</label><input type="text" name="configuration" value="<?= htmlspecialchars($property['configuration']) ?>"></div>
            <div class="form-group"><label for="facing">Facing</label><input type="text" name="facing" value="<?= htmlspecialchars($property['facing']) ?>"></div>
            <div class="form-group"><label for="status">Status</label><input type="text" name="status" value="<?= htmlspecialchars($property['status']) ?>"></div>
            <div class="form-group"><label for="project_name">Project Name</label><input type="text" name="project_name" value="<?= htmlspecialchars($property['project_name']) ?>"></div>
            <div class="form-group"><label for="size">Size (sqft)</label><input type="text" name="size" value="<?= htmlspecialchars($property['size']) ?>"></div>
            <div class="form-group"><label for="floor">Floor</label><input type="text" name="floor" value="<?= htmlspecialchars($property['floor']) ?>"></div>
            <div class="form-group"><label for="parking">Parking</label><input type="text" name="parking" value="<?= htmlspecialchars($property['parking']) ?>"></div>
            <div class="form-group"><label for="rent">Expected Rent</label><input type="text" name="rent" value="<?= htmlspecialchars($property['rent']) ?>"></div>
            <div class="form-group"><label for="deposit">Deposit</label><input type="text" name="deposit" value="<?= htmlspecialchars($property['deposit']) ?>"></div>
            <div class="form-group"><label for="move_in_date">Move-in Date</label><input type="text" name="move_in_date" value="<?= htmlspecialchars($property['move_in_date']) ?>"></div>
            
            <div class="form-group"><label>Price (Absolute Value)</label><input type="number" name="price" value="<?= htmlspecialchars($property['price']) ?>"></div>
            <div class="form-group"><label>Price Unit (Optional)</label><input type="text" name="price_unit" value="<?= htmlspecialchars($property['price_unit']) ?>"></div>


            <div class="form-group full-width"><label for="description">Description</label><textarea name="description" rows="5"><?= htmlspecialchars($property['description']) ?></textarea></div>
            
            <div class="form-group full-width">
                <label for="video_url">Video URL (YouTube Link)</label>
                <input type="text" name="video_url" id="video_url" value="<?= htmlspecialchars($property['video_url'] ?? '') ?>" placeholder="e.g., http://googleusercontent.com/youtube.com/3">
            </div>
        </div>
        <button type="submit" id="update-details-btn" class="btn btn-save">Save All Changes</button>
      </form>
    </div>
  </main>
  
  <script>
    document.getElementById('edit-property-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = e.target;
        const submitBtn = document.getElementById('update-details-btn');
        const messageContainer = document.getElementById('form-message-container');
        const formData = new FormData(form);
        
        submitBtn.textContent = 'Saving...';
        submitBtn.disabled = true;

        try {
            const response = await fetch('edit-property.php', { method: 'POST', body: formData });
            const result = await response.json();

            if (result.success) {
                messageContainer.innerHTML = `<p style="color: green;">${result.message}</p>`;
            } else {
                messageContainer.innerHTML = `<p style="color: red;">${result.message || 'An error occurred.'}</p>`;
            }
        } catch (error) {
            messageContainer.innerHTML = `<p style="color: red;">A network error occurred. Please try again.</p>`;
        } finally {
            submitBtn.textContent = 'Save All Changes';
            submitBtn.disabled = false;
        }
    });
  </script>
</body>
</html>