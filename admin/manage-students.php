<?php
require_once '../includes/config.php';

// Ensure user is logged in and is an admin
$auth->requireRole('admin');

// Handle student actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $studentId = $_POST['student_id'] ?? 0;
    
    if ($action === 'delete' && $studentId) {
        // Get the user ID associated with this student
        $student = $db->selectOne(
            "SELECT * FROM students WHERE id = :id",
            ['id' => $studentId]
        );
        
        if ($student) {
            // Delete the student record first (will cascade delete subscriptions)
            $db->delete('students', 'id = :id', ['id' => $studentId]);
            
            // Delete the user account
            $db->delete('users', 'id = :id', ['id' => $student['user_id']]);
            
            setFlashMessage('success', 'Student account has been deleted successfully.');
        } else {
            setFlashMessage('danger', 'Student not found.');
        }
        
        // No redirect - just continue to the page
    }
}

// Rest of your code remains the same...
// Get all students with filter options
$search = $_GET['search'] ?? '';
$level = $_GET['level'] ?? '';

$params = [];
$whereConditions = [];

if ($search) {
    $whereConditions[] = "(u.username LIKE :search OR u.email LIKE :search)";
    $params['search'] = "%$search%";
}

if ($level) {
    $whereConditions[] = "s.scholar_level = :level";
    $params['level'] = $level;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(' AND ', $whereConditions) : "";

$students = $db->select(
    "SELECT s.*, u.username, u.email, u.created_at,
            (SELECT COUNT(*) FROM subscriptions sub WHERE sub.student_id = s.id) as subscription_count
     FROM students s
     JOIN users u ON s.user_id = u.id
     $whereClause
     ORDER BY u.created_at DESC",
    $params
);

$pageTitle = "Manage Students - Admin Dashboard";
include '../components/header.php';
?>

<div class="admin-page">
    <div class="container">
        <div class="page-header">
            <h1>Manage Students</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>admin/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        
        <!-- Filter & Search Form -->
        <div class="filter-container">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <input 
                        type="text" 
                        name="search" 
                        placeholder="Search by username or email" 
                        value="<?= sanitize($search) ?>"
                        class="form-control"
                    >
                </div>
                
                <div class="form-group">
                    <select name="level" class="form-select">
                        <option value="">All Education Levels</option>
                        <option value="elementary" <?= $level === 'elementary' ? 'selected' : '' ?>>Elementary</option>
                        <option value="middle" <?= $level === 'middle' ? 'selected' : '' ?>>Middle School</option>
                        <option value="high" <?= $level === 'high' ? 'selected' : '' ?>>High School</option>
                        <option value="university" <?= $level === 'university' ? 'selected' : '' ?>>University</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                
                <a href="<?= BASE_PATH ?>admin/manage-students.php" class="btn btn-outline">
                    <i class="fas fa-sync"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Students Stats -->
        <div class="admin-stats">
            <?php
            // Calculate stats
            $totalStudents = count($students);
            $elementaryCount = 0;
            $middleCount = 0;
            $highCount = 0;
            $universityCount = 0;
            
            foreach ($students as $student) {
                if (($student['scholar_level'] ?? '') === 'elementary') {
                    $elementaryCount++;
                } elseif (($student['scholar_level'] ?? '') === 'middle') {
                    $middleCount++;
                } elseif (($student['scholar_level'] ?? '') === 'high') {
                    $highCount++;
                } elseif (($student['scholar_level'] ?? '') === 'university') {
                    $universityCount++;
                }
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalStudents ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #17a2b8;">
                    <i class="fas fa-child"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $elementaryCount ?></h3>
                    <p>Elementary</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #28a745;">
                    <i class="fas fa-school"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $middleCount + $highCount ?></h3>
                    <p>Middle/High School</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #6f42c1;">
                    <i class="fas fa-university"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $universityCount ?></h3>
                    <p>University</p>
                </div>
            </div>
        </div>
        
        <!-- Students List -->
        <?php if (count($students) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Education Level</th>
                            <th>Subscriptions</th>
                            <th>Registered</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= $student['username'] ?? 'Student' ?>">
                                        <div>
                                            <h4><?= $student['username'] ?? 'Unknown' ?></h4>
                                            <p><?= $student['email'] ?? 'No email' ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?= ucfirst($student['scholar_level'] ?? 'Not specified') ?></td>
                                <td><?= $student['subscription_count'] ?? 0 ?></td>
                                <td><?= formatDate($student['created_at'] ?? date('Y-m-d H:i:s')) ?></td>
                                <td>
                                    <div class="action-buttons">
                                                
                                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this student? This will remove all their subscriptions.');">
                                            <input type="hidden" name="student_id" value="<?= $student['id'] ?? 0 ?>">
                                            <input type="hidden" name="action" value="delete">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <h2>No Students Found</h2>
                <p>There are no students matching your filter criteria.</p>
                <div class="mt-4">
                    <a href="<?= BASE_PATH ?>admin/manage-students.php" class="btn btn-primary">Reset Filters</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
    /* Same styles as manage-teachers.php */
    .admin-page {
        padding: 2rem 0;
    }
    
    .page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .filter-container {
        background-color: white;
        padding: 1.5rem;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        margin-bottom: 2rem;
    }
    
    .filter-form {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: flex-end;
    }
    
    .filter-form .form-group {
        flex: 1;
        min-width: 200px;
        margin-bottom: 0;
    }
    
    .admin-stats {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1rem;
        margin-bottom: 2rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .inline-form {
        display: inline;
    }
    
    .mt-4 {
        margin-top: 1.5rem;
    }
    
    @media (max-width: 768px) {
        .filter-form {
            flex-direction: column;
            align-items: stretch;
        }
        
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
    }
</style>

<?php include '../components/footer.php'; ?>