<?php
// config.php
session_start();

$host = 'localhost';
$dbname = 'project_trackerdb';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isProjectLeader($project_id, $user_id, $pdo) {
    $stmt = $pdo->prepare("SELECT * FROM tblprojects WHERE project_id = ? AND project_lead = ?");
    $stmt->execute([$project_id, $user_id]);
    return $stmt->rowCount() > 0;
}

define('BASE_PATH', __DIR__);
define('UPLOADS_PATH', BASE_PATH . '/uploads/');

// 1. Create uploads directory FIRST
if (!file_exists(UPLOADS_PATH)) {
    mkdir(UPLOADS_PATH, 0777, true);
}

// 2. Define .htaccess content SECOND
$htaccessContent = "# Prevent direct access to uploaded files\n";
$htaccessContent .= "Deny from all\n\n";
$htaccessContent .= "# Allow access only through PHP scripts\n";
$htaccessContent .= "<FilesMatch \"\\.(jpg|jpeg|png|gif|pdf|doc|docx|txt|zip|rar)$\">\n";
$htaccessContent .= "    Order Allow,Deny\n";
$htaccessContent .= "    Deny from all\n";
$htaccessContent .= "</FilesMatch>";

// 3. Create .htaccess file THIRD
$htaccessFile = UPLOADS_PATH . '.htaccess';
if (!file_exists($htaccessFile)) {
    file_put_contents($htaccessFile, $htaccessContent);
}



// Helper function for file uploads
function getProjectUploadPath($project_id) {
    $path = UPLOADS_PATH . $project_id . '/';
    if (!file_exists($path)) {
        mkdir($path, 0777, true);
    }
    return $path;
}

// Helper function to get file download URL
function getFileDownloadUrl($message_id, $sender_id) {
    $salt = 'secret_salt_change_this_in_production';
    $token = md5($message_id . $sender_id . $salt);
    return "download.php?id=" . $message_id . "&token=" . $token;
}

?>