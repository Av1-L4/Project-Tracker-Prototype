<?php
// delete_project.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id = $_POST['project_id'];
    $confirm_name = $_POST['confirm_name'];
    
    // Get project details
    $stmt = $pdo->prepare("SELECT * FROM tblprojects WHERE project_id = ?");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();
    
    // Verify user is leader
    if (!$project || $project['project_lead'] != $_SESSION['user_id']) {
        $_SESSION['error'] = "You are not authorized to delete this project.";
        header("Location: dashboard.php");
        exit();
    }
    
    // Verify confirmation
    if ($confirm_name !== $project['project_name']) {
        $_SESSION['error'] = "Project name confirmation failed.";
        header("Location: project.php?id=" . $project_id);
        exit();
    }
    
    try {
        $pdo->beginTransaction();
        
        // Delete tasks
        $stmt = $pdo->prepare("DELETE FROM tbltasks WHERE project_id = ?");
        $stmt->execute([$project_id]);
        
        // Delete messages
        $stmt = $pdo->prepare("DELETE FROM tblmessages WHERE proj_id = ?");
        $stmt->execute([$project_id]);
        
        // Delete members
        $stmt = $pdo->prepare("DELETE FROM proj_members WHERE proj_id = ?");
        $stmt->execute([$project_id]);
        
        // Delete project
        $stmt = $pdo->prepare("DELETE FROM tblprojects WHERE project_id = ?");
        $stmt->execute([$project_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "Project deleted successfully.";
        header("Location: dashboard.php");
        exit();
        
    } catch(PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error deleting project: " . $e->getMessage();
        header("Location: project.php?id=" . $project_id);
        exit();
    }
} else {
    header("Location: dashboard.php");
    exit();
}
?>