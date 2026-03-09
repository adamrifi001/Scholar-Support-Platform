<?php
require_once '../includes/config.php';

// Ensure user is logged in and is a student
$auth->requireRole('student');

// Get current user
$user = $auth->getCurrentUser();

// Get the student info
$student = $db->selectOne(
    "SELECT * FROM students WHERE user_id = :user_id",
    ['user_id' => $user['id']]
);

if (!$student) {
    setFlashMessage('danger', 'Student profile not found.');
    redirect('index.php');
}

// Filter parameters
$status = isset($_GET['status']) ? $_GET['status'] : '';
$teacherId = isset($_GET['teacher_id']) ? (int)$_GET['teacher_id'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 15;

// Build the WHERE clause
$whereConditions = ["sp.student_id = :student_id"];
$params = ['student_id' => $student['id']];

if (!empty($status) && in_array($status, ['not_started', 'in_progress', 'completed'])) {
    $whereConditions[] = "sp.progress = :status";
    $params['status'] = $status;
}

if ($teacherId > 0) {
    $whereConditions[] = "t.id = :teacher_id";
    $params['teacher_id'] = $teacherId;
}

if (!empty($search)) {
    $whereConditions[] = "(p.title LIKE :search OR p.description LIKE :search OR u.username LIKE :search)";
    $params['search'] = "%$search%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get the total count for pagination
$totalItems = $db->selectOne(
    "SELECT COUNT(*) as count 
     FROM student_progress sp
     JOIN posts p ON sp.post_id = p.id
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE $whereClause",
    $params
);

// Calculate pagination
$totalPages = ceil(($totalItems['count'] ?? 0) / $perPage);
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $perPage;

// Get progress items with pagination
$progressItems = $db->select(
    "SELECT sp.*, p.title, p.description, p.content_type, p.file_size, p.download_count, p.created_at,
            t.id as teacher_id, t.subject, u.username as teacher_name
     FROM student_progress sp
     JOIN posts p ON sp.post_id = p.id
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE $whereClause
     ORDER BY sp.last_accessed DESC
     LIMIT :offset, :limit",
    array_merge($params, ['offset' => $offset, 'limit' => $perPage])
);

// Get subscribed teachers for filter
$subscribedTeachers = $db->select(
    "SELECT t.id, t.subject, u.username
     FROM subscriptions s
     JOIN teachers t ON s.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE s.student_id = :student_id
     ORDER BY u.username",
    ['student_id' => $student['id']]
);

$pageTitle = "My Learning Progress - Scholar Support";
include '../components/header.php';
?>

<div class="progress-page">
    <div class="container">
        <div class="page-header">
            <h1>My Learning Progress</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>student/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        
        <!-- Progress Stats -->
        <div class="progress-stats">
            <?php
            // Calculate progress stats
            $notStartedCount = $db->selectOne(
                "SELECT COUNT(*) as count FROM student_progress WHERE student_id = :student_id AND progress = 'not_started'",
                ['student_id' => $student['id']]
            );
            
            $inProgressCount = $db->selectOne(
                "SELECT COUNT(*) as count FROM student_progress WHERE student_id = :student_id AND progress = 'in_progress'",
                ['student_id' => $student['id']]
            );
            
            $completedCount = $db->selectOne(
                "SELECT COUNT(*) as count FROM student_progress WHERE student_id = :student_id AND progress = 'completed'",
                ['student_id' => $student['id']]
            );
            
            $totalCount = ($notStartedCount['count'] ?? 0) + ($inProgressCount['count'] ?? 0) + ($completedCount['count'] ?? 0);
            $completionRate = $totalCount > 0 ? round(($completedCount['count'] ?? 0) / $totalCount * 100) : 0;
            ?>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #dc3545;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $notStartedCount['count'] ?? 0 ?></h3>
                    <p>Not Started</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ffc107;">
                    <i class="fas fa-spinner"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $inProgressCount['count'] ?? 0 ?></h3>
                    <p>In Progress</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #28a745;">
                    <i class="fas fa-check"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $completedCount['count'] ?? 0 ?></h3>
                    <p>Completed</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chart-pie"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $completionRate ?>%</h3>
                    <p>Completion Rate</p>
                </div>
            </div>
        </div>
        
        <!-- Filter Form -->
        <div class="filter-container">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Search by title or description" value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="form-group">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="form-select">
                        <option value="">All Status</option>
                        <option value="not_started" <?= $status === 'not_started' ? 'selected' : '' ?>>Not Started</option>
                        <option value="in_progress" <?= $status === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="completed" <?= $status === 'completed' ? 'selected' : '' ?>>Completed</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="teacher_id">Teacher</label>
                    <select id="teacher_id" name="teacher_id" class="form-select">
                        <option value="">All Teachers</option>
                        <?php foreach ($subscribedTeachers as $teacher): ?>
                            <option value="<?= $teacher['id'] ?>" <?= $teacherId === $teacher['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($teacher['username']) ?> (<?= htmlspecialchars($teacher['subject']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="<?= BASE_PATH ?>student/progress.php" class="btn btn-outline">
                        <i class="fas fa-sync"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Progress List -->
        <?php if (!empty($progressItems)): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Teacher</th>
                            <th>Type</th>
                            <th>Status</th>
                            <th>Last Accessed</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($progressItems as $item): ?>
                            <tr>
                                <td>
                                    <div class="content-info">
                                        <h4><?= htmlspecialchars($item['title']) ?></h4>
                                        <p class="content-description"><?= htmlspecialchars(truncateText($item['description'], 80)) ?></p>
                                    </div>
                                </td>
                                <td>
                                    <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $item['teacher_id'] ?>">
                                        <?= htmlspecialchars($item['teacher_name']) ?>
                                    </a>
                                    <div class="subject"><?= htmlspecialchars($item['subject']) ?></div>
                                </td>
                                <td>
                                    <?php if ($item['content_type'] === 'pdf'): ?>
                                        <span class="content-type pdf">
                                            <i class="fas fa-file-pdf"></i> PDF
                                        </span>
                                    <?php elseif ($item['content_type'] === 'video'): ?>
                                        <span class="content-type video">
                                            <i class="fas fa-file-video"></i> Video
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item['progress'] === 'not_started'): ?>
                                        <span class="status-badge not-started">Not Started</span>
                                    <?php elseif ($item['progress'] === 'in_progress'): ?>
                                        <span class="status-badge in-progress">In Progress</span>
                                    <?php else: ?>
                                        <span class="status-badge completed">Completed</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $item['last_accessed'] ? formatDateTime($item['last_accessed']) : 'Never' ?>
                                </td>
                                <td>
                                    <div class="table-actions">
                                        <a href="<?= BASE_PATH ?>content.php?id=<?= $item['post_id'] ?>" class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        <a href="<?= BASE_PATH ?>download.php?id=<?= $item['post_id'] ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-download"></i> Download
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <?php
                $baseUrl = BASE_PATH . 'student/progress.php?';
                $queryParams = $_GET;
                unset($queryParams['page']);
                $queryString = http_build_query($queryParams);
                if ($queryString) {
                    $baseUrl .= $queryString . '&page=';
                } else {
                    $baseUrl .= 'page=';
                }
                
                // Setup pagination component
                $currentPage = $page;
            
                include '../components/pagination.php';
                ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-chart-line"></i>
                </div>
                <h2>No Progress Data Found</h2>
                <p>You haven't accessed any educational content yet. Start exploring content from your subscribed teachers!</p>
                <a href="<?= BASE_PATH ?>student/subscriptions.php" class="btn btn-primary">
                    <i class="fas fa-graduation-cap"></i> Start Learning
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    .progress-page {
        padding: 2rem 0;
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .page-actions {
        display: flex;
        gap: 1rem;
    }
    
    .content-info h4 {
        margin: 0 0 0.25rem;
        font-size: 1rem;
    }
    
    .content-description {
        margin: 0;
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .subject {
        font-size: 0.85rem;
        color: #6c757d;
    }
    
    .content-type {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.85rem;
    }
    
    .content-type.pdf {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .content-type.video {
        background-color: #d4edda;
        color: #155724;
    }
    
    .status-badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.85rem;
    }
    
    .status-badge.not-started {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .status-badge.in-progress {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .status-badge.completed {
        background-color: #d4edda;
        color: #155724;
    }
    
    .table-actions {
        display: flex;
        gap: 0.5rem;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
        
        .table-actions {
            flex-direction: column;
            gap: 0.5rem;
        }
    }
</style>

<?php include '../components/footer.php'; ?>