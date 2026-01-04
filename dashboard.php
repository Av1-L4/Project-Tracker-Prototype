<?php
// dashboard.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Fetch user's projects
$stmt = $pdo->prepare("
    SELECT p.*, 
           (SELECT COUNT(*) FROM proj_members WHERE proj_id = p.project_id) as member_count
    FROM tblprojects p
    WHERE p.project_lead = ?
    UNION
    SELECT p.*, 
           (SELECT COUNT(*) FROM proj_members WHERE proj_id = p.project_id) as member_count
    FROM tblprojects p
    INNER JOIN proj_members pm ON p.project_id = pm.proj_id
    WHERE pm.user_id = ?
    ORDER BY created_at DESC
");
$stmt->execute([$user_id, $user_id]);
$projects = $stmt->fetchAll();

// Fetch pending tasks
$stmt = $pdo->prepare("
    SELECT t.*, p.project_name, u.fullname as assigned_name
    FROM tbltasks t
    LEFT JOIN tblprojects p ON t.project_id = p.project_id
    LEFT JOIN thusers u ON t.assigned_to = u.user_id
    WHERE t.assigned_to = ? AND t.status != 'completed'
    ORDER BY t.deadline ASC
    LIMIT 5
");
$stmt->execute([$user_id]);
$pending_tasks = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
        }
        .main-content {
            background-color: #f8f9fa;
        }
        .project-card:hover {
            transform: translateY(-5px);
            transition: transform 0.3s;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .status-badge {
            font-size: 0.75em;
        }
        input:focus{
            border-color: #424242ff !important;
            box-shadow: 0 0 0 0.18rem rgba(78, 78, 78, 0.3) !important;
        }
        textarea:focus{
            border-color: #424242ff !important;
            box-shadow: 0 0 0 0.18rem rgba(78, 78, 78, 0.3) !important;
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

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4 main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Dashboard</h2>
                    <button class="btn btn-dark" data-bs-toggle="modal" data-bs-target="#createProjectModal">
                        <i class="bi bi-plus-lg"></i> New Project
                    </button>
                </div>

                <!-- Pending Tasks -->
                <div class="row mb-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-secondary text-dark">
                                <h5 class="mb-0 text-light">Pending Tasks</h5>
                            </div>
                            <div class="card-body">
                                <?php if(empty($pending_tasks)): ?>
                                    <p class="text-muted">No pending tasks</p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover">
                                            <thead>
                                                <tr>
                                                    <th>Task</th>
                                                    <th>Project</th>
                                                    <th>Deadline</th>
                                                    <th>Status</th>
                                                    <th>Action</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach($pending_tasks as $task): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                                                    <td><?php echo htmlspecialchars($task['project_name']); ?></td>
                                                    <td><?php echo date('M d, Y', strtotime($task['deadline'])); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php echo $task['status'] == 'completed' ? 'success' : 'warning'; ?>">
                                                            <?php echo ucfirst($task['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <a href="project.php?id=<?php echo $task['project_id']; ?>" class="btn btn-sm btn-outline-secondary">View</a>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- My Projects -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-secondary text-white">
                                <h5 class="mb-0"><i class="bi bi-folder me-2"></i>My Projects</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <?php if(empty($projects)): ?>
                                        <div class="col-12">
                                            <p class="text-muted">No projects yet. Create your first project!</p>
                                        </div>
                                    <?php else: ?>
                                        <?php foreach($projects as $project): ?>
                                        <div class="col-md-6 col-lg-4 mb-3">
                                            <div class="card project-card h-100">
                                                <div class="card-body">
                                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                                        <h5 class="card-title"><?php echo htmlspecialchars($project['project_name']); ?></h5>
                                                        <span class="badge bg-<?php echo $project['project_status'] == 'active' ? 'success' : 'secondary'; ?>">
                                                            <?php echo ucfirst($project['project_status']); ?>
                                                        </span>
                                                    </div>
                                                    <p class="card-text text-muted small">
                                                        <?php echo substr($project['projdescription'], 0, 100); ?>...
                                                    </p>
                                                    <div class="d-flex justify-content-between align-items-center">
                                                        <small class="text-muted">
                                                            <i class="bi bi-people me-1"></i>
                                                            <?php echo $project['member_count']; ?> members
                                                        </small>
                                                        <a href="project.php?id=<?php echo $project['project_id']; ?>" class="btn btn-sm btn-outline-secondary">Open</a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Create Project Modal -->
    <div class="modal fade" id="createProjectModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Project</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="create_project.php" method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Project Name</label>
                            <input type="text" class="form-control" name="project_name" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="projdescription" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-dark">Create Project</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>