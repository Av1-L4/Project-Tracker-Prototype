<?php
// projects.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
    }

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all'; // all, active, completed, archived, my_projects

// Queries based on filter
$query = "";
$params = [];

if ($filter === 'my_projects') {
    $query = "
        SELECT p.*, 
               u.username as leader_name,
               (SELECT COUNT(*) FROM proj_members WHERE proj_id = p.project_id) as member_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id) as task_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id AND status = 'completed') as completed_tasks
        FROM tblprojects p
        LEFT JOIN thusers u ON p.project_lead = u.user_id
        WHERE p.project_lead = ?
        ORDER BY p.created_at DESC
    ";
    $params = [$user_id];
    }elseif ($filter === 'member'){
    $query = "
        SELECT p.*, 
               u.username as leader_name,
               (SELECT COUNT(*) FROM proj_members WHERE proj_id = p.project_id) as member_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id) as task_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id AND status = 'completed') as completed_tasks
        FROM tblprojects p
        LEFT JOIN thusers u ON p.project_lead = u.user_id
        INNER JOIN proj_members pm ON p.project_id = pm.proj_id
        WHERE pm.user_id = ? AND p.project_lead != ?
        ORDER BY p.created_at DESC
    ";
    $params = [$user_id, $user_id];
    }else{
    $where_clause = "";
    if ($filter !== 'all') {
        $where_clause = "WHERE p.project_status = ?";
        $params = [$filter];
    }
    $query = "
        SELECT p.*, 
               u.username as leader_name,
               (SELECT COUNT(*) FROM proj_members WHERE proj_id = p.project_id) as member_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id) as task_count,
               (SELECT COUNT(*) FROM tbltasks WHERE project_id = p.project_id AND status = 'completed') as completed_tasks
        FROM tblprojects p
        LEFT JOIN thusers u ON p.project_lead = u.user_id
        $where_clause
        ORDER BY p.created_at DESC
    ";
    }

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll();

// Count projects by status
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN project_status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN project_status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN project_status = 'archived' THEN 1 ELSE 0 END) as archived
    FROM tblprojects");
$stmt->execute();
$project_counts = $stmt->fetch();

// Count projects where user is leader
$stmt = $pdo->prepare("SELECT COUNT(*) as my_projects FROM tblprojects WHERE project_lead = ?");
$stmt->execute([$user_id]);
$my_projects_count = $stmt->fetch()['my_projects'];

// Count projects where user is member (not leader)
$stmt = $pdo->prepare("
    SELECT COUNT(*) as member_projects 
    FROM proj_members pm
    INNER JOIN tblprojects p ON pm.proj_id = p.project_id
    WHERE pm.user_id = ? AND p.project_lead != ?");
$stmt->execute([$user_id, $user_id]);
$member_projects_count = $stmt->fetch()['member_projects'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Projects - Project Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
        }
        .project-card {
            transition: transform 0.2s, box-shadow 0.2s;
            height: 100%;
        }
        .project-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .progress {
            height: 8px;
        }
        .stat-card {
            border-radius: 10px;
            transition: transform 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <div class="container-fluid">
    <div class="row">
    <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar text-white p-4">
                <div class="position-sticky">
                    <h3 class="">
                        Project Tracker
                    </h3>
                    <p>Prototype</p>
                    <div class="mb-4">
                        <h5>Welcome, <?php echo $_SESSION['fullname']; ?></h5>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white active" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="#" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                                <i class="bi bi-plus-circle me-2"></i>Create Project
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="projects.php">
                                <i class="bi bi-folder me-2"></i>All Projects
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="tasks.php">
                                <i class="bi bi-list-task me-2"></i>My Tasks
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>All Projects</h2>
                    <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                        <i class="bi bi-plus-lg me-1"></i> New Project
                    </button>
                </div>

                <div class="card">
                <div class="card-header bg-dark text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">
                        <i class="bi bi-grid me-2"></i>
                        <?php 
                            switch($filter) {
                                case 'my_projects': echo 'My Projects'; break;
                                case 'member': echo 'Projects I\'m Member Of'; break;
                                case 'active': echo 'Active Projects'; break;
                                case 'completed': echo 'Completed Projects'; break;
                                case 'archived': echo 'Archived Projects'; break;
                                default: echo 'All Projects';
                            }
                        ?>
                        <small class="text-white-50">(<?php echo count($projects); ?> projects)</small>
                    </h5>
                <div class="btn-group">
                    <button type="button" class="btn btn-outline-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-filter me-1"></i> Filter
                    </button>
                        <ul class="dropdown-menu">
                            <li><h6 class="dropdown-header">View</h6></li>
                            <li><a class="dropdown-item" href="projects.php?filter=all">All Projects</a></li>
                            <li><a class="dropdown-item" href="projects.php?filter=my_projects">My Projects</a></li>
                            <li><a class="dropdown-item" href="projects.php?filter=member">Member Of</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><h6 class="dropdown-header">Status</h6></li>
                            <li><a class="dropdown-item" href="projects.php?filter=active">Active</a></li>
                            <li><a class="dropdown-item" href="projects.php?filter=completed">Completed</a></li>
                            <li><a class="dropdown-item" href="projects.php?filter=archived">Archived</a></li>                            </ul>
                </div>
                </div>
                <div class="card-body">
                    <?php if(empty($projects)): ?>
                        <div class="text-center py-5">
                            <i class="bi bi-folder display-1 text-muted mb-3"></i>
                            <h4>No projects found</h4>
                            <p class="text-muted">
                                <?php if($filter == 'my_projects'): ?>
                                    You haven't created any projects yet.
                                <?php elseif($filter == 'member'): ?>
                                    You're not a member of any projects.
                                <?php else: ?>
                                    No <?php echo $filter; ?> projects found.
                                <?php endif; ?>
                            </p>
                            <?php if($filter != 'my_projects'): ?>
                                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                                    <i class="bi bi-plus-circle me-1"></i> Create Your First Project
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach($projects as $project): 
                                $progress = ($project['task_count'] > 0) 
                                    ? round(($project['completed_tasks'] / $project['task_count']) * 100) 
                                    : 0;
                            ?>
                                <div class="col-md-6 col-lg-4 mb-4">
                                <div class="card project-card h-100">
                                    <div class="card-body">
                                     <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                            <h5 class="card-title mb-1">
                                                <?php echo htmlspecialchars($project['project_name']); ?>
                                            </h5>
                                                <small class="text-muted">
                                                    <i class="bi bi-person me-1"></i>
                                                    <?php echo htmlspecialchars($project['leader_name']); ?>
                                                </small>
                                            </div>
                                                <span class="badge bg-<?php echo $project['project_status'] == 'active' ? 'success' : 
                                                    ($project['project_status'] == 'completed' ? 'secondary' : 'dark');
                                                    ?>">
                                                    <?php echo ucfirst($project['project_status']); ?>
                                                </span>
                                    </div>
                                                
                                            <?php if(!empty($project['projdescription'])): ?>
                                                <p class="card-text text-muted small mb-3">
                                                    <?php echo htmlspecialchars(substr($project['projdescription'], 0, 100)); ?>
                                                    <?php if(strlen($project['projdescription']) > 100): ?>...<?php endif; ?>
                                                </p>
                                            <?php endif; ?>    
                                    <!-- Progress Bar -->
                                    <div class="mb-3">
                                    <div class="d-flex justify-content-between mb-1">
                                        <small class="text-muted">Progress</small>
                                        <small class="text-muted"><?php echo $progress; ?>%</small>
                                    </div>
                                        <div class="progress">
                                        <div class="progress-bar bg-<?php echo $progress >= 80 ? 'success' :                                          
                                                ($progress >= 50 ? 'info' : 
                                                ($progress >= 20 ? 'warning' : 'danger'));
                                            ?>" 
                                                role="progressbar" 
                                                style="width: <?php echo $progress; ?>%">
                                        </div>
                                        </div>
                                        </div>
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                <small class="text-muted me-3">
                                                    <i class="bi bi-people me-1"></i>
                                                    <?php echo $project['member_count']; ?>
                                                </small>
                                                <small class="text-muted">
                                                    <i class="bi bi-list-task me-1"></i>
                                                    <?php echo $project['task_count']; ?>
                                                </small>
                                                </div>
                                                <a href="project.php?id=<?php echo $project['project_id']; ?>" 
                                                    class="btn btn-outline-secondary btn-sm">
                                                    Open
                                                </a>
                                                </div>
                                    </div>
                                        <div class="card-footer bg-transparent border-top-0">
                                            <small class="text-muted">
                                                Created: <?php echo date('M d, Y', strtotime($project['created_at'])); ?>
                                            </small>
                                        </div>
                                </div>
                                </div>
                                <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                </div>
                </div>
            </main>
        </div>
        </div>

    <!-- Create Project Modal -->
    <div class="modal fade" id="createProjectModal" tabindex="-1">
    <div class="modal-dialog">
    <div class="modal-content">
        <div class="modal-header bg-dark text-white">
            <h5 class="modal-title">Create New Project</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <form action="create_project.php" method="POST">
            <div class="modal-body">
            <div class="mb-3">
                <label class="form-label">Project Name *</label>
                    <input type="text" class="form-control" name="project_name" required 
                            placeholder="Enter project name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea class="form-control" name="projdescription" rows="3" 
                            placeholder="Describe your project..."></textarea>
                    </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i> Cancel
                </button>
                <button type="submit" class="btn btn-dark">
                    Create Project
                </button>
                </div>
            </form>
        </div>
        </div>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>