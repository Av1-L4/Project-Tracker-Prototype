<?php
// create_project.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_name = $_POST['project_name'];
    $projdescription = $_POST['projdescription'];
    $user_id = $_SESSION['user_id'];
    
    try {
        $pdo->beginTransaction();
        
        // Create project
        $stmt = $pdo->prepare("
            INSERT INTO tblprojects (project_name, projdescription, project_lead) 
            VALUES (?, ?, ?)
        ");
        $stmt->execute([$project_name, $projdescription, $user_id]);
        $project_id = $pdo->lastInsertId();
        
        // Add creator as member (though they're already leader)
        $stmt = $pdo->prepare("INSERT INTO proj_members (user_id, proj_id, role) VALUES (?, ?, 'leader')");
        $stmt->execute([$user_id, $project_id]);
        
        $pdo->commit();
        
        $_SESSION['success'] = "Project created successfully!";
        header("Location: project.php?id=" . $project_id);
        exit();
    } catch(PDOException $e) {
        $pdo->rollBack();
        $_SESSION['error'] = "Error creating project: " . $e->getMessage();
        header("Location: dashboard.php");
        exit();
    }
}
?>