<?php
// download.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("HTTP/1.0 403 Forbidden");
    exit('Access denied');
}

$file_id = $_GET['id'] ?? 0;
$token = $_GET['token'] ?? '';

// Get file info from database
$stmt = $pdo->prepare("
    SELECT m.*, p.project_id 
    FROM tblmessages m
    JOIN tblprojects p ON m.proj_id = p.project_id
    WHERE m.content_id = ? AND m.content_type = 'file'
");
$stmt->execute([$file_id]);
$file = $stmt->fetch();

if (!$file) {
    header("HTTP/1.0 404 Not Found");
    exit('File not found');
}

// Check if user has access to the project
$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("
    SELECT 1 FROM proj_members WHERE proj_id = ? AND user_id = ?
    UNION
    SELECT 1 FROM tblprojects WHERE project_id = ? AND project_lead = ?
");
$stmt->execute([$file['project_id'], $user_id, $file['project_id'], $user_id]);

if ($stmt->rowCount() == 0) {
    header("HTTP/1.0 403 Forbidden");
    exit('Access denied');
}

// Verify token (simple security measure)
$expected_token = md5($file['content_id'] . $file['sender_id'] . 'secret_salt');
if ($token !== $expected_token) {
    header("HTTP/1.0 403 Forbidden");
    exit('Invalid download token');
}

// Serve the file
if (file_exists($file['filepath'])) {
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $file['mimetype']);
    header('Content-Disposition: attachment; filename="' . basename($file['fileorigname']) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($file['filepath']));
    
    // Clear output buffer
    flush();
    readfile($file['filepath']);
    exit;
} else {
    header("HTTP/1.0 404 Not Found");
    exit('File not found on server');
}
?>