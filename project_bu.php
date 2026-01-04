<?php
// project.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$project_id = $_GET['id'] ?? 0;
$user_id = $_SESSION['user_id'];

// Get project details
$stmt = $pdo->prepare("
    SELECT p.*, u.username as leader_name, u.fullname as leader_fullname 
    FROM tblprojects p 
    LEFT JOIN thusers u ON p.project_lead = u.user_id 
    WHERE p.project_id = ?
");
$stmt->execute([$project_id]);
$project = $stmt->fetch();

if (!$project) {
    die("Project not found");
}

// Role Check (if user is member)
$stmt = $pdo->prepare("
    SELECT * FROM (
        SELECT user_id, proj_id, 'member' as role FROM proj_members 
        WHERE proj_id = ? AND user_id = ?
        UNION
        SELECT project_lead as user_id, project_id as proj_id, 'leader' as role 
        FROM tblprojects 
        WHERE project_id = ? AND project_lead = ?
    ) as temp
");
$stmt->execute([$project_id, $user_id, $project_id, $user_id]);
$is_member = $stmt->rowCount() > 0;

if (!$is_member) {
    die("Access denied. You are not a member of this project.");
}

$is_leader = ($project['project_lead'] == $user_id);

// Get project members
$stmt = $pdo->prepare("
    -- Get leader first
    SELECT u.user_id, u.username, u.fullname, u.email, 'leader' as role
    FROM tblprojects p
    JOIN thusers u ON p.project_lead = u.user_id
    WHERE p.project_id = ?
    
    UNION
    
    -- Get regular members (excluding the leader)
    SELECT u.user_id, u.username, u.fullname, u.email, pm.role
    FROM proj_members pm
    JOIN thusers u ON pm.user_id = u.user_id
    WHERE pm.proj_id = ? 
      AND pm.user_id != (SELECT project_lead FROM tblprojects WHERE project_id = ?)
    
    ORDER BY 
        CASE role 
            WHEN 'leader' THEN 1 
            ELSE 2 
        END,
        fullname
");
$stmt->execute([$project_id, $project_id, $project_id]);
$members = $stmt->fetchAll();
// Get tasks
$stmt = $pdo->prepare("
    SELECT t.*, u.fullname as assigned_name, u.username
    FROM tbltasks t
    LEFT JOIN thusers u ON t.assigned_to = u.user_id
    WHERE t.project_id = ?
    ORDER BY 
        CASE t.status 
            WHEN 'completed' THEN 3
            WHEN 'in_progress' THEN 2
            ELSE 1
        END,
        t.deadline ASC
");
$stmt->execute([$project_id]);
$tasks = $stmt->fetchAll();

// Get messages
$stmt = $pdo->prepare("
    SELECT m.*, u.username, u.fullname
    FROM tblmessages m
    JOIN thusers u ON m.sender_id = u.user_id
    WHERE m.proj_id = ?
    ORDER BY m.timesent ASC
");
$stmt->execute([$project_id]);
$messages = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($project['project_name']); ?> - Project Management</title>
    <link rel="stylesheet" href="css/style.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    
    <style>
        .chat-container {
            height: 400px;
            overflow-y: auto;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            background-color: #f8f9fa;
        }
        .message {
            margin-bottom: 10px;
            padding: 8px 12px;
            border-radius: 15px;
            max-width: 70%;
        }
        .message-sent {
            background-color: #007bff;
            color: white;
            margin-left: auto;
        }
        .message-received {
            background-color: #e9ecef;
            color: #212529;
        }
        .task-card {
            border-left: 4px solid #007bff;
            transition: all 0.3s ease;
        }
        .task-card.completed {
            border-left-color: #28a745;
            opacity: 0.8;
        }
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.75em;
            padding: 4px 8px;
        }
        .member-list {
            max-height: 300px;
            overflow-y: auto;
        }
    </style>
</head>
<body data-user-id="<?php echo $user_id; ?>">
    <nav class="navbar navbar-expand-lg navbar-dark sticky-top bg-dark shadow">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="bi bi-arrow-left-circle me-2"></i>
                <span class="fw-bold"><?php echo htmlspecialchars($project['project_name']); ?></span>
            </a>
            <div class="navbar-text text-white">
                <i class="bi bi-people-fill me-1"></i>
                <span class="badge bg-light text-dark"><?php echo count($members); ?> members</span>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <?php if(isset($_SESSION['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row">
    <!-- Chat Room-->
    <div class="col-lg-8">
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Project Chat</h5>
            <span class="badge bg-light text-dark">
                <i class="bi bi-person-fill"></i> <?php echo count($members); ?> online
            </span>
        </div>
        
        <div class="card-body">
        <!-- Chat Container -->
        <div class="chat-container mb-3" id="chatContainer">
            <?php if(empty($messages)): ?>
                <div class="text-center text-muted py-4">
                    <i class="bi bi-chat-square-text display-6 mb-3"></i>
                    <p>No messages yet. Start the conversation!</p>
                </div>
            <?php else: ?>
                <?php foreach($messages as $message): 
                // Generate secure download token for files
                if($message['content_type'] == 'file') {
                    $token = md5($message['content_id'] . $message['sender_id'] . 'secret_salt');
                    $download_url = "download.php?id=" . $message['content_id'] . "&token=" . $token;
                }
                ?>
                <div class="message <?php echo $message['sender_id'] == $user_id ? 'message-sent' : 'message-received'; ?>"
                    data-message-id="<?php echo $message['content_id']; ?>">
                    <small class="d-block fw-bold">
                    <?php echo htmlspecialchars($message['fullname']); ?>
                    <?php if($message['sender_id'] == $project['project_lead']): ?>
                        <span class="badge bg-primary bg-opacity-75 ms-1">Leader</span>
                    <?php endif; ?>
                    </small>
                            
                    <?php if($message['content_type'] == 'file'): ?>
                    <!-- File message-->
                        <p class="mb-1">
                            <i class="bi bi-file-earmark me-1"></i>
                                <a href="<?php echo $download_url; ?>" class="text-decoration-none" target="_blank">
                                    <?php echo htmlspecialchars($message['fileorigname']); ?>
                                </a>
                                <small class="d-block text-muted">
                                    (<?php echo round($message['filesize'] / 1024, 2); ?> KB)
                                </small>
                        </p>
                        <?php else: ?>
                            <!-- Text message -->
                            <p class="mb-1"><?php echo htmlspecialchars($message['message']); ?></p>
                        <?php endif; ?>
                            
                        <small class="text-muted">
                            <?php echo date('M d, H:i', strtotime($message['timesent'])); ?>
                        </small>
                        </div>
                    <?php endforeach; ?>
                    <?php endif; ?>
        </div>
            
        <!-- Message Form -->
<form id="messageForm" enctype="multipart/form-data">
    <input type="hidden" name="proj_id" value="<?php echo $project_id; ?>">
    
    <div class="input-group">
        <input type="text" class="form-control" name="message" 
               placeholder="Type your message..." id="messageInput">
        
        <!-- File upload button and hidden input -->
        <input type="file" class="form-control d-none" name="file" 
               id="fileInput" accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip,.rar">
        
        <button type="button" class="btn btn-outline-secondary" id="attachFileBtn">
            <i class="bi bi-paperclip"></i>
        </button>
        
        <button type="submit" class="btn btn-primary" >
            <i class="bi bi-send"></i> Send
        </button>
    </div>
    
    <div id="filePreview" class="mt-2 d-none">
        <div class="alert alert-info p-2 d-flex justify-content-between align-items-center">
            <div>
                <i class="bi bi-file-earmark me-2"></i>
                <span id="fileName"></span>
                <small class="d-block text-muted" id="fileSize"></small>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger" id="removeFileBtn">
                <i class="bi bi-x"></i>
            </button>
        </div>
    </div>
    
    <small class="d-block text-muted mt-1">Max file size: 10MB. Allowed: PDF, DOC, TXT, Images, ZIP</small>
</form>
    </div>
    </div>
    
        
            <!-- Tasks Section -->
            <div class="card shadow-sm">
                    <div class="card-header bg-secondary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="bi bi-list-task me-2"></i>Project Tasks</h5>
                        <div>
                            <?php if($is_leader): ?>
                                <button class="btn btn-light btn-sm me-2" data-bs-toggle="modal" data-bs-target="#createTaskModal">
                                    <i class="bi bi-plus-circle"></i> New Task
                                </button>
                            <?php endif; ?>
                            <select class="form-select form-select-sm d-inline-block w-auto" id="taskFilter">
                                <option value="all">All Tasks</option>
                                <option value="pending">Pending</option>
                                <option value="in_progress">In Progress</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if(empty($tasks)): ?>
                            <div class="text-center text-muted py-4">
                                <i class="bi bi-clipboard display-6 mb-3"></i>
                                <p>No tasks yet. <?php echo $is_leader ? 'Create your first task!' : 'Tasks will appear here.'; ?></p>
                            </div>
                        <?php else: ?>
                            <div class="row" id="tasksContainer">
                                <?php foreach($tasks as $task): 
                                    $is_overdue = strtotime($task['deadline']) < time() && $task['status'] != 'completed';
                                    $is_upcoming = strtotime($task['deadline']) < time() + 86400 && $task['status'] != 'completed';
                                ?>
                                    <div class="col-md-6 mb-3">
                                        <div class="card task-card <?php echo $task['status'] == 'completed' ? 'completed' : ''; ?>"
                                             data-status="<?php echo $task['status']; ?>"
                                             data-task-overdue="<?php echo $is_overdue ? 'true' : 'false'; ?>"
                                             data-task-upcoming="<?php echo $is_upcoming ? 'true' : 'false'; ?>">
                                            <div class="card-body">
                                                <div class="d-flex justify-content-between align-items-start mb-2">
                                                    <h6 class="card-title mb-0 flex-grow-1 me-2">
                                                        <?php echo htmlspecialchars($task['task_name']); ?>
                                                        <?php if($is_overdue): ?>
                                                            <span class="badge bg-danger ms-1">Overdue</span>
                                                        <?php elseif($is_upcoming): ?>
                                                            <span class="badge bg-warning text-dark ms-1">Due Soon</span>
                                                        <?php endif; ?>
                                                    </h6>
                                                    <span class="badge bg-<?php 
                                                        echo $task['status'] == 'completed' ? 'success' : 
                                                               ($task['status'] == 'in_progress' ? 'warning' : 'secondary'); 
                                                    ?> status-badge">
                                                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                                    </span>
                                                </div>
                                                
                                                <?php if(!empty($task['description'])): ?>
                                                    <p class="card-text small text-muted mb-2">
                                                        <?php echo htmlspecialchars(substr($task['description'], 0, 150)); ?>
                                                        <?php if(strlen($task['description']) > 150): ?>...<?php endif; ?>
                                                    </p>
                                                <?php endif; ?>
                                                
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <div>
                                                        <small class="text-muted">
                                                            <i class="bi bi-person me-1"></i>
                                                            <?php echo htmlspecialchars($task['assigned_name'] ?: 'Unassigned'); ?>
                                                        </small>
                                                    </div>
                                                    <div class="text-end">
                                                        <?php if($task['starttime']): ?>
                                                            <small class="text-muted d-block">
                                                                <i class="bi bi-play-circle me-1"></i>
                                                                <?php echo date('M d', strtotime($task['starttime'])); ?>
                                                            </small>
                                                        <?php endif; ?>
                                                        <small class="text-muted">
                                                            <i class="bi bi-clock me-1"></i>
                                                            <?php echo date('M d, Y', strtotime($task['deadline'])); ?>
                                                        </small>
                                                    </div>
                                                </div>
                                                
                                                <div class="mt-3 d-flex gap-2">
                                                    <?php if($task['assigned_to'] == $user_id || $is_leader): ?>
                                                        <?php if($task['status'] != 'completed'): ?>
                                                            <button class="btn btn-success btn-sm complete-task flex-grow-1" 
                                                                    data-task-id="<?php echo $task['task_id']; ?>"
                                                                    data-task-name="<?php echo htmlspecialchars($task['task_name']); ?>">
                                                                <i class="bi bi-check-circle"></i> Mark Complete
                                                            </button>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    
                                                    <?php if($is_leader): ?>
                                                        <button class="btn btn-outline-danger btn-sm delete-task" 
                                                                data-task-id="<?php echo $task['task_id']; ?>"
                                                                data-task-name="<?php echo htmlspecialchars($task['task_name']); ?>"
                                                                data-bs-toggle="tooltip" title="Delete Task">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Right Column: Project Info & Members -->
            <div class="col-lg-4">
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0"><i class="bi bi-info-circle me-2"></i>Project Information</h5>
                    </div>
                    <div class="card-body">
                        <h6 class="text-muted mb-3">Project Details</h6>
                        <div class="mb-3">
                            <label class="form-label"><strong>Description:</strong></label>
                            <p class="card-text"><?php echo htmlspecialchars($project['projdescription'] ?: 'No description provided.'); ?></p>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-6">
                                <label class="form-label"><strong>Leader:</strong></label>
                                <p class="card-text"><?php echo htmlspecialchars($project['leader_fullname'] ?: $project['leader_name']); ?></p>
                            </div>
                            <div class="col-6">
                                <label class="form-label"><strong>Status:</strong></label>
                                <p>
                                    <span class="badge bg-<?php echo $project['project_status'] == 'active' ? 'success' : 'secondary'; ?>">
                                        <?php echo ucfirst($project['project_status']); ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label"><strong>Created:</strong></label>
                            <p class="card-text"><?php echo date('F d, Y \a\t H:i', strtotime($project['created_at'])); ?></p>
                        </div>
                        
                        <?php if($is_leader): ?>
                            <hr>
                            <div class="d-grid gap-2">
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addMemberModal">
                                    <i class="bi bi-person-plus me-1"></i> Add Member
                                </button>
                                <button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteProjectModal">
                                    <i class="bi bi-trash me-1"></i> Delete Project
                                </button>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-info">
                                <i class="bi bi-info-circle me-2"></i>
                                You are a member of this project. Only the project leader can add members or delete the project.
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Members List -->
                <div class="card shadow-sm">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0"><i class="bi bi-people me-2"></i>Project Members</h5>
                    </div>
                    <div class="card-body member-list">
                        <div class="list-group list-group-flush">
                            <?php foreach($members as $member): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-3">
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center" 
                                                 style="width: 40px; height: 40px;">
                                                <?php echo strtoupper(substr($member['fullname'], 0, 1)); ?>
                                            </div>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($member['fullname']); ?></strong>
                                            <br>
                                            <small class="text-muted">@<?php echo htmlspecialchars($member['username']); ?></small>
                                        </div>
                                    </div>
                                    <span class="badge bg-<?php echo $member['role'] == 'leader' ? 'primary' : 'secondary'; ?>">
                                        <?php echo ucfirst($member['role']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Task Modal -->
    <?php if($is_leader): ?>
    <div class="modal fade" id="createTaskModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title"><i class="bi bi-plus-circle me-2"></i>Create New Task</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form id="createTaskForm" class="needs-validation" novalidate>
                    <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Task Name *</label>
                                <input type="text" class="form-control" name="task_name" required 
                                       placeholder="Enter task name">
                                <div class="invalid-feedback">Please enter a task name</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">Assign To</label>
                                <select class="form-select" name="assigned_to">
                                    <option value="">Select Member</option>
                                    <?php foreach($members as $member): ?>
                                        <option value="<?php echo $member['user_id']; ?>"
                                                <?php echo $member['user_id'] == $user_id ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($member['fullname']); ?> 
                                            (<?php echo $member['role']; ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="3" 
                                      placeholder="Describe the task details..."></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label class="form-label">Start Date *</label>
                                <input type="datetime-local" class="form-control" name="starttime" required>
                                <div class="invalid-feedback">Please select a start date</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Deadline *</label>
                                <input type="datetime-local" class="form-control" name="deadline" required>
                                <div class="invalid-feedback">Please select a deadline</div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Priority</label>
                            <select class="form-select" name="priority">
                                <option value="low">Low</option>
                                <option value="medium" selected>Medium</option>
                                <option value="high">High</option>
                                <option value="urgent">Urgent</option>
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i> Cancel
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-circle me-1"></i> Create Task
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Add Member Modal -->
    <?php if($is_leader): ?>
    <div class="modal fade" id="addMemberModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-dark">
                    <h5 class="modal-title"><i class="bi bi-person-plus me-2"></i>Add Member to Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addMemberForm">
                        <input type="hidden" name="proj_id" value="<?php echo $project_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Search Users by Username, Email, or Name</label>
                            <input type="text" class="form-control" id="userSearch" 
                                   placeholder="Start typing username, email, or name...">
                            <div class="form-text">Type at least 2 characters to search</div>
                        </div>
                        <div id="userResults" class="mt-2"></div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Close
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Delete Project Modal -->
    <?php if($is_leader): ?>
    <div class="modal fade" id="deleteProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Delete Project</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-danger">
                        <h6><i class="bi bi-exclamation-octagon me-2"></i>Warning!</h6>
                        <p class="mb-0">
                            You are about to delete the project <strong>"<?php echo htmlspecialchars($project['project_name']); ?>"</strong>.
                            This action cannot be undone and will permanently delete:
                        </p>
                        <ul class="mt-2 mb-0">
                            <li>All tasks and their data</li>
                            <li>All chat messages and files</li>
                            <li>All member assignments</li>
                        </ul>
                    </div>
                    <p>Are you absolutely sure you want to proceed?</p>
                    <form id="deleteProjectForm" action="delete_project.php" method="POST">
                        <input type="hidden" name="project_id" value="<?php echo $project_id; ?>">
                        <div class="mb-3">
                            <label class="form-label">Type the project name to confirm:</label>
                            <input type="text" class="form-control" name="confirm_name" 
                                   placeholder="Enter '<?php echo htmlspecialchars($project['project_name']); ?>'">
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i> Cancel
                    </button>
                    <button type="button" class="btn btn-danger" id="confirmDeleteProject">
                        <i class="bi bi-trash me-1"></i> Delete Project
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
    
    <script>
        // Project-specific JavaScript
        document.addEventListener('DOMContentLoaded', function() {
            // Set specific dates for task creation form
            const startTimeInput = document.querySelector('#createTaskModal input[name="starttime"]');
            const deadlineInput = document.querySelector('#createTaskModal input[name="deadline"]');
            
            if (startTimeInput && !startTimeInput.value) {
                const now = new Date();
                // Format: YYYY-MM-DDTHH:MM
                const year = now.getFullYear();
                const month = String(now.getMonth() + 1).padStart(2, '0');
                const day = String(now.getDate()).padStart(2, '0');
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                startTimeInput.value = `${year}-${month}-${day}T${hours}:${minutes}`;
            }
            
            if (deadlineInput && !deadlineInput.value) {
                const tomorrow = new Date();
                tomorrow.setDate(tomorrow.getDate() + 1);
                const year = tomorrow.getFullYear();
                const month = String(tomorrow.getMonth() + 1).padStart(2, '0');
                const day = String(tomorrow.getDate()).padStart(2, '0');
                const hours = String(tomorrow.getHours()).padStart(2, '0');
                const minutes = String(tomorrow.getMinutes()).padStart(2, '0');
                deadlineInput.value = `${year}-${month}-${day}T${hours}:${minutes}`;
            }
            
            // Confirm delete project (needs PHP variable)
            const confirmDeleteBtn = document.getElementById('confirmDeleteProject');
            if (confirmDeleteBtn) {
                confirmDeleteBtn.addEventListener('click', function() {
                    const confirmInput = document.querySelector('input[name="confirm_name"]');
                    const projectName = "<?php echo addslashes($project['project_name']); ?>";
                    
                    if (confirmInput.value !== projectName) {
                        alert('Please type the exact project name to confirm deletion.');
                        confirmInput.focus();
                        return;
                    }
                    
                    if (confirm('This is your final warning. Delete project "' + projectName + '"?')) {
                        document.getElementById('deleteProjectForm').submit();
                    }
                });
            }
        });
    </script>
</body>
</html>