<?php
// test_upload.php
require_once 'config.php';

echo "<h2>File Upload Test</h2>";

// Test 1: Check if uploads directory exists
echo "1. Uploads path: " . UPLOADS_PATH . "<br>";
echo "   Directory exists: " . (file_exists(UPLOADS_PATH) ? "✅ Yes" : "❌ No") . "<br>";
echo "   Is writable: " . (is_writable(UPLOADS_PATH) ? "✅ Yes" : "❌ No") . "<br>";

// Test 2: Check project subdirectory
$project_id = 1;
$project_path = getProjectUploadPath($project_id);
echo "<br>2. Project upload path: " . $project_path . "<br>";
echo "   Directory exists: " . (file_exists($project_path) ? "✅ Yes" : "❌ No") . "<br>";
echo "   Is writable: " . (is_writable($project_path) ? "✅ Yes" : "❌ No") . "<br>";

// Test 3: Check PHP upload settings
echo "<br>3. PHP Upload Settings:<br>";
echo "   upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "   post_max_size: " . ini_get('post_max_size') . "<br>";
echo "   max_file_uploads: " . ini_get('max_file_uploads') . "<br>";

// Test 4: Check permissions
echo "<br>4. Permissions:<br>";
echo "   uploads/ permissions: " . substr(sprintf('%o', fileperms(UPLOADS_PATH)), -4) . "<br>";

// Test form
?>
<hr>
<h3>Test File Upload Form</h3>
<form action="ajax_handler.php" method="POST" enctype="multipart/form-data">
    <input type="hidden" name="action" value="send_message">
    <input type="hidden" name="proj_id" value="1">
    
    <div class="mb-3">
        <label>Select file:</label>
        <input type="file" name="file" class="form-control">
    </div>
    
    <div class="mb-3">
        <label>Message (optional):</label>
        <input type="text" name="message" class="form-control" placeholder="Test message">
    </div>
    
    <button type="submit" class="btn btn-primary">Test Upload</button>
</form>