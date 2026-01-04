<?php
// tasks.php
require_once 'config.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all'; // all, pending, in_progress, completed

// Build WHERE clause based on filter
$where_clauses = ["t.assigned_to = :user_id"];
$params = ['user_id' => $user_id];

if ($filter !== 'all') {
    $where_clauses[] = "t.status = :status";
    $params['status'] = $filter;
}

$where_sql = implode(' AND ', $where_clauses);

// Get user's tasks
$stmt = $pdo->prepare("
    SELECT t.*, p.project_name, p.project_id
    FROM tbltasks t
    JOIN tblprojects p ON t.project_id = p.project_id
    WHERE $where_sql
    ORDER BY 
        CASE 
            WHEN t.deadline IS NULL THEN 1
            ELSE 0 
        END,
        t.deadline ASC,
        t.time_sent DESC
");

$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Count tasks by status
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN deadline < NOW() AND status != 'completed' THEN 1 ELSE 0 END) as overdue
    FROM tbltasks 
    WHERE assigned_to = ?
");
$stmt->execute([$user_id]);
$task_counts = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Tasks - Project Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
        }
        .task-card {
            border-left: 4px solid;
            transition: transform 0.2s;
        }
        .task-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .task-card.pending { border-left-color: #6c757d; }
        .task-card.in_progress { border-left-color: #ffc107; }
        .task-card.completed { border-left-color: #28a745; opacity: 0.8; }
        .task-card.overdue { border-left-color: #dc3545; }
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
                        <h5>Welcome, <?php echo htmlspecialchars($_SESSION['fullname']); ?></h5>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white active" href="tasks.php">
                                <i class="bi bi-list-task me-2"></i>My Tasks
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="projects.php">
                                <i class="bi bi-folder me-2"></i>All Projects
                            </a>
                        </li>
                        <li class="nav-item mb-2">
                            <a class="nav-link text-white" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i>Logout
                            </a>
                        </li>
                    </ul>
                    
                    <div class="mt-2">
                        <h6 class="text-white-50">Task Filters</h6>
                        <div class="list-group list-group-flush">
                            <a href="tasks.php?filter=all" 
                               class="list-group-item list-group-item-action bg-transparent text-white border-0 <?php echo $filter == 'all' ? 'active' : ''; ?>">
                                <i class="bi bi-grid me-2"></i>All Tasks
                                <span class="badge bg-light text-dark float-end"><?php echo $task_counts['total'] ?? 0; ?></span>
                            </a>
                            <a href="tasks.php?filter=pending" 
                               class="list-group-item list-group-item-action bg-transparent text-white border-0 <?php echo $filter == 'pending' ? 'active' : ''; ?>">
                                <i class="bi bi-clock me-2"></i>Pending
                                <span class="badge bg-secondary float-end"><?php echo $task_counts['pending'] ?? 0; ?></span>
                            </a>
                            <a href="tasks.php?filter=in_progress" 
                               class="list-group-item list-group-item-action bg-transparent text-white border-0 <?php echo $filter == 'in_progress' ? 'active' : ''; ?>">
                                <i class="bi bi-arrow-clockwise me-2"></i>In Progress
                                <span class="badge bg-warning float-end"><?php echo $task_counts['in_progress'] ?? 0; ?></span>
                            </a>
                            <a href="tasks.php?filter=completed" 
                               class="list-group-item list-group-item-action bg-transparent text-white border-0 <?php echo $filter == 'completed' ? 'active' : ''; ?>">
                                <i class="bi bi-check-circle me-2"></i>Completed
                                <span class="badge bg-success float-end"><?php echo $task_counts['completed'] ?? 0; ?></span>
                            </a>
                            <a href="tasks.php?filter=overdue" 
                               class="list-group-item list-group-item-action bg-transparent text-white border-0 <?php echo $filter == 'overdue' ? 'active' : ''; ?>">
                                <i class="bi bi-exclamation-triangle me-2"></i>Overdue
                                <span class="badge bg-danger float-end"><?php echo $task_counts['overdue'] ?? 0; ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>My Tasks</h2>
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                            <i class="bi bi-filter me-1"></i> Filter: <?php echo ucfirst($filter); ?>
                        </button>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="tasks.php?filter=all">All Tasks</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="tasks.php?filter=pending">Pending</a></li>
                            <li><a class="dropdown-item" href="tasks.php?filter=in_progress">In Progress</a></li>
                            <li><a class="dropdown-item" href="tasks.php?filter=completed">Completed</a></li>
                            <li><a class="dropdown-item" href="tasks.php?filter=overdue">Overdue</a></li>
                        </ul>
                    </div>
                </div>

                <!-- Tasks List -->
                <div class="card">
                    <div class="card-header bg-dark text-white">
                        <h5 class="mb-0">
                            <i class="bi bi-list-task me-2"></i>
                            <?php echo ucfirst($filter); ?> Tasks
                            <small class="text-white-50">(<?php echo count($tasks); ?> tasks)</small>
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if(empty($tasks)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-inbox display-1 text-muted mb-3"></i>
                                <h4>No tasks found</h4>
                                <p class="text-muted">
                                    <?php if($filter == 'all'): ?>
                                        You don't have any tasks assigned yet.
                                    <?php else: ?>
                                        No <?php echo $filter; ?> tasks found.
                                    <?php endif; ?>
                                </p>
                                <a href="dashboard.php" class="btn btn-secondary">
                                    <i class="bi bi-plus-circle me-1"></i> Browse Projects
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Task</th>
                                            <th>Project</th>
                                            <th>Status</th>
                                            <th>Deadline</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($tasks as $task): 
                                            $is_overdue = strtotime($task['deadline']) < time() && $task['status'] != 'completed';
                                            $status_class = $task['status'];
                                            if ($is_overdue) $status_class = 'overdue';
                                        ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($task['task_name']); ?></strong>
                                                    <?php if(!empty($task['description'])): ?>
                                                        <small class="d-block text-muted">
                                                            <?php echo htmlspecialchars(substr($task['description'], 0, 100)); ?>
                                                            <?php if(strlen($task['description']) > 100): ?>...<?php endif; ?>
                                                        </small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="project.php?id=<?php echo $task['project_id']; ?>" class="text-decoration-none">
                                                        <i class="bi bi-folder me-1"></i>
                                                        <?php echo htmlspecialchars($task['project_name']); ?>
                                                    </a>
                                                </td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $task['status'] == 'completed' ? 'success' : 
                                                               ($task['status'] == 'in_progress' ? 'warning' : 'secondary');
                                                    ?>">
                                                        <?php echo ucfirst(str_replace('_', ' ', $task['status'])); ?>
                                                        <?php if($is_overdue): ?>
                                                            <span class="badge bg-danger ms-1">Overdue</span>
                                                        <?php endif; ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if($task['deadline']): ?>
                                                        <?php echo date('M d, Y', strtotime($task['deadline'])); ?>
                                                        <small class="d-block text-muted">
                                                            <?php 
                                                                $days_left = floor((strtotime($task['deadline']) - time()) / (60 * 60 * 24));
                                                                if ($days_left > 0) {
                                                                    echo "$days_left days left";
                                                                } elseif ($days_left == 0) {
                                                                    echo "Due today";
                                                                } else {
                                                                    echo abs($days_left) . " days overdue";
                                                                }
                                                            ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <span class="text-muted">No deadline</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <div class="btn-group btn-group-sm">
                                                        <a href="project.php?id=<?php echo $task['project_id']; ?>" 
                                                           class="btn btn-outline-primary" 
                                                           data-bs-toggle="tooltip" title="View Project">
                                                            <i class="bi bi-eye"></i>
                                                        </a>
                                                        <?php if($task['status'] != 'completed'): ?>
                                                            <button class="btn btn-outline-success complete-task" 
                                                                    data-task-id="<?php echo $task['task_id']; ?>"
                                                                    data-task-name="<?php echo htmlspecialchars($task['task_name']); ?>"
                                                                    data-bs-toggle="tooltip" title="Mark Complete">
                                                                <i class="bi bi-check-circle"></i>
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/main.js"></script>
</body>
</html>