<?php
// ajax_handler.php - COMPLETE FIXED VERSION
header('Content-Type: application/json');

// Start session
session_start();

// Turn off error display, log errors instead
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once 'config.php';

// Get action from POST
$action = $_POST['action'] ?? '';

// Actions that don't require login (none for now)
$allowed_actions_without_login = [];

// Check login for protected actions
if (!in_array($action, $allowed_actions_without_login) && !isLoggedIn()) {
    echo json_encode(['success' => false, 'error' => 'Not logged in']);
    exit();
}

$user_id = $_SESSION['user_id'] ?? 0;

// Handle the action
try {
    switch ($action) {
        case 'send_message':
            handleSendMessage($pdo, $user_id);
            break;
        case 'create_task':
            handleCreateTask($pdo, $user_id);
            break;
        case 'complete_task':
            handleCompleteTask($pdo, $user_id);
            break;
        case 'get_new_messages':
            handleGetNewMessages($pdo, $user_id);
            break;
        case 'search_users':
            handleSearchUsers($pdo, $user_id);
            break;
        case 'add_member':
            handleAddMember($pdo, $user_id);
            break;
        case 'update_project_status':
            handleUpdateProjectStatus($pdo, $user_id);
            break;
        case 'delete_task':
            handleDeleteTask($pdo, $user_id);
            break;
        default:
            echo json_encode(['success' => false, 'error' => 'Invalid action: ' . $action]);
            exit();
    }
} catch (Exception $e) {
    error_log("Error in ajax_handler: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'An error occurred']);
    exit();
}

// ==================== FUNCTION DEFINITIONS ====================

function handleSendMessage($pdo, $user_id) {
    $proj_id = $_POST['proj_id'] ?? 0;
    $message = trim($_POST['message'] ?? '');
    
    if (!$proj_id) {
        echo json_encode(['success' => false, 'error' => 'Project ID required']);
        return;
    }
    
    // Check if user is member (including leader)
    $stmt = $pdo->prepare("
        SELECT * FROM (
            SELECT user_id, proj_id FROM proj_members WHERE proj_id = ? AND user_id = ?
            UNION
            SELECT project_lead as user_id, project_id as proj_id 
            FROM tblprojects WHERE project_id = ? AND project_lead = ?
        ) as temp
    ");
    $stmt->execute([$proj_id, $user_id, $proj_id, $user_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'error' => 'Not a member']);
        return;
    }
    
    // Handle file upload
    if (!empty($_FILES['file']['name']) && $_FILES['file']['error'] == UPLOAD_ERR_OK) {
        $file = $_FILES['file'];
        
        // Validate file size (10MB max)
        $maxSize = 10 * 1024 * 1024;
        if ($file['size'] > $maxSize) {
            echo json_encode(['success' => false, 'error' => 'File too large (max 10MB)']);
            return;
        }
        
        // Validate file type
        $allowedTypes = ['pdf', 'doc', 'docx', 'txt', 'jpg', 'jpeg', 'png', 'zip', 'rar'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        if (!in_array($ext, $allowedTypes)) {
            echo json_encode(['success' => false, 'error' => 'File type not allowed']);
            return;
        }
        
        // Create upload directory if needed
        $uploadDir = 'uploads/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }
        
        $filename = uniqid() . '_' . basename($file['name']);
        $filepath = $uploadDir . $filename;
        
        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            $stmt = $pdo->prepare("
                INSERT INTO tblmessages 
                (sender_id, proj_id, message, content_type, fileorigname, filesize, filepath) 
                VALUES (?, ?, ?, 'file', ?, ?, ?)
            ");
            $stmt->execute([
                $user_id, 
                $proj_id, 
                $message, // Optional message with file
                $file['name'],
                $file['size'],
                $filepath
            ]);
            
            $message_id = $pdo->lastInsertId();
            echo json_encode([
                'success' => true, 
                'message' => [
                    'content_id' => $message_id,
                    'content_type' => 'file',
                    'fileorigname' => $file['name'],
                    'filesize' => $file['size'],
                    'message' => $message,
                    'sender_id' => $user_id
                ]
            ]);
            return;
        } else {
            echo json_encode(['success' => false, 'error' => 'File upload failed']);
            return;
        }
    } 
    // Handle text-only message
    elseif (!empty($message)) {
        $stmt = $pdo->prepare("
            INSERT INTO tblmessages (sender_id, proj_id, message, content_type) 
            VALUES (?, ?, ?, 'text')
        ");
        $stmt->execute([$user_id, $proj_id, $message]);
        
        $message_id = $pdo->lastInsertId();
        echo json_encode([
            'success' => true, 
            'message' => [
                'content_id' => $message_id,
                'content_type' => 'text',
                'message' => $message,
                'sender_id' => $user_id
            ]
        ]);
        return;
    }
    
    // If we get here, neither file nor text was provided
    echo json_encode(['success' => false, 'error' => 'No message or file provided']);
}

function handleCreateTask($pdo, $user_id) {
    $proj_id = $_POST['project_id'] ?? 0;
    
    // Check if user is leader
    $stmt = $pdo->prepare("SELECT * FROM tblprojects WHERE project_id = ? AND project_lead = ?");
    $stmt->execute([$proj_id, $user_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'error' => 'Not authorized']);
        return;
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO tbltasks (project_id, assigned_to, task_name, description, starttime, deadline)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $proj_id,
        $_POST['assigned_to'] ?: null,
        $_POST['task_name'],
        $_POST['description'],
        $_POST['starttime'],
        $_POST['deadline']
    ]);
    
    echo json_encode(['success' => true]);
}

function handleCompleteTask($pdo, $user_id) {
    $task_id = $_POST['task_id'] ?? 0;
    
    // Check if task is assigned to user
    $stmt = $pdo->prepare("SELECT * FROM tbltasks WHERE task_id = ? AND assigned_to = ?");
    $stmt->execute([$task_id, $user_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'error' => 'Not authorized']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE tbltasks SET status = 'completed', completed_at = NOW() WHERE task_id = ?");
    $stmt->execute([$task_id]);
    
    echo json_encode(['success' => true]);
}

function handleGetNewMessages($pdo, $user_id) {
    $proj_id = $_POST['proj_id'] ?? 0;
    $last_message_id = $_POST['last_message_id'] ?? 0;
    
    if (!$proj_id) {
        echo json_encode(['success' => false, 'error' => 'Project ID required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("
            SELECT m.*, u.fullname 
            FROM tblmessages m
            JOIN thusers u ON m.sender_id = u.user_id
            WHERE m.proj_id = ? AND m.content_id > ?
            ORDER BY m.timesent ASC
        ");
        $stmt->execute([$proj_id, $last_message_id]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true, 
            'messages' => $messages,
            'count' => count($messages)
        ]);
        
    } catch(PDOException $e) {
        error_log("Database error in handleGetNewMessages: " . $e->getMessage());
        echo json_encode([
            'success' => false, 
            'error' => 'Failed to fetch messages'
        ]);
    }
}

function handleSearchUsers($pdo, $user_id) {
    $query = $_POST['query'] ?? '';
    $proj_id = $_POST['proj_id'] ?? 0;
    
    if (strlen($query) < 2) {
        echo json_encode([]);
        return;
    }
    
    $searchTerm = "%$query%";
    $stmt = $pdo->prepare("
        SELECT user_id, username, email, fullname 
        FROM thusers 
        WHERE (username LIKE ? OR email LIKE ? OR fullname LIKE ?)
        AND user_id != ?
        AND user_id NOT IN (
            SELECT user_id FROM proj_members WHERE proj_id = ?
            UNION
            SELECT project_lead FROM tblprojects WHERE project_id = ?
        )
        LIMIT 10
    ");
    $stmt->execute([$searchTerm, $searchTerm, $searchTerm, $user_id, $proj_id, $proj_id]);
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode($users);
}

function handleAddMember($pdo, $user_id) {
    $proj_id = $_POST['proj_id'] ?? 0;
    $member_id = $_POST['user_id'] ?? 0;
    
    // Check if user is leader
    $stmt = $pdo->prepare("SELECT * FROM tblprojects WHERE project_id = ? AND project_lead = ?");
    $stmt->execute([$proj_id, $user_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'error' => 'Not authorized']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("INSERT INTO proj_members (user_id, proj_id) VALUES (?, ?)");
        $stmt->execute([$member_id, $proj_id]);
        echo json_encode(['success' => true]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'error' => 'User already in project']);
    }
}

function handleUpdateProjectStatus($pdo, $user_id) {
    $project_id = $_POST['project_id'] ?? 0;
    $status = $_POST['status'] ?? '';
    
    // Check if user is leader
    $stmt = $pdo->prepare("SELECT * FROM tblprojects WHERE project_id = ? AND project_lead = ?");
    $stmt->execute([$project_id, $user_id]);
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'error' => 'Not authorized']);
        return;
    }
    
    $stmt = $pdo->prepare("UPDATE tblprojects SET project_status = ? WHERE project_id = ?");
    $stmt->execute([$status, $project_id]);
    
    echo json_encode(['success' => true]);
}

function handleDeleteTask($pdo, $user_id) {
    $task_id = $_POST['task_id'] ?? 0;
    
    // Check if user is leader or task owner
    $stmt = $pdo->prepare("
        SELECT t.*, p.project_lead 
        FROM tbltasks t
        JOIN tblprojects p ON t.project_id = p.project_id
        WHERE t.task_id = ?
    ");
    $stmt->execute([$task_id]);
    $task = $stmt->fetch();
    
    if (!$task) {
        echo json_encode(['success' => false, 'error' => 'Task not found']);
        return;
    }
    
    if ($task['project_lead'] != $user_id && $task['assigned_to'] != $user_id) {
        echo json_encode(['success' => false, 'error' => 'Not authorized']);
        return;
    }
    
    $stmt = $pdo->prepare("DELETE FROM tbltasks WHERE task_id = ?");
    $stmt->execute([$task_id]);
    
    echo json_encode(['success' => true]);
}

// Make sure nothing is output after JSON
exit();
?>