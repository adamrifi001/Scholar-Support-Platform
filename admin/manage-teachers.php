<?php
require_once '../includes/config.php';

// Ensure user is logged in and is an admin
$auth->requireRole('admin');

// Handle teacher verification actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $teacherId = $_POST['teacher_id'] ?? 0;
    
    if ($action === 'verify' && $teacherId) {
        $db->update('teachers', 
            ['verification_status' => 'verified'], 
            'id = :id', 
            ['id' => $teacherId]
        );
        
        setFlashMessage('success', 'Teacher has been verified successfully.');
        // No redirect - just continue to page
    } elseif ($action === 'reject' && $teacherId) {
        $db->update('teachers', 
            ['verification_status' => 'rejected'], 
            'id = :id', 
            ['id' => $teacherId]
        );
        
        setFlashMessage('success', 'Teacher verification has been rejected.');
        // No redirect - just continue to page
    } elseif ($action === 'delete' && $teacherId) {
        // Get the user ID associated with this teacher
        $teacher = $db->selectOne(
            "SELECT * FROM teachers WHERE id = :id",
            ['id' => $teacherId]
        );
        
        if ($teacher) {
            // Delete the teacher record first (will cascade delete posts and subscriptions)
            $db->delete('teachers', 'id = :id', ['id' => $teacherId]);
            
            // Delete the user account
            $db->delete('users', 'id = :id', ['id' => $teacher['user_id']]);
            
            setFlashMessage('success', 'Teacher account has been deleted successfully.');
        } else {
            setFlashMessage('danger', 'Teacher not found.');
        }
        // No redirect - just continue to page
    }
}

// Rest of your code (get teachers, etc.) remains the same...

// Get all teachers with filter options
$filter = $_GET['filter'] ?? '';
$search = $_GET['search'] ?? '';
$subject = $_GET['subject'] ?? '';
$verificationStatus = $_GET['verification_status'] ?? '';

$params = [];
$whereConditions = [];

if ($search) {
    $whereConditions[] = "(u.username LIKE :search OR u.email LIKE :search)";
    $params['search'] = "%$search%";
}

if ($subject) {
    $whereConditions[] = "t.subject LIKE :subject";
    $params['subject'] = "%$subject%";
}

if ($verificationStatus) {
    $whereConditions[] = "t.verification_status = :verification_status";
    $params['verification_status'] = $verificationStatus;
}

$whereClause = !empty($whereConditions) ? "WHERE " . implode(' AND ', $whereConditions) : "";

$teachers = $db->select(
    "SELECT t.*, u.username, u.email, u.created_at, 
            (SELECT COUNT(*) FROM subscriptions s WHERE s.teacher_id = t.id) as subscriber_count
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     $whereClause
     ORDER BY 
        CASE
            WHEN t.verification_status = 'pending' THEN 1
            WHEN t.verification_status = 'rejected' THEN 2
            ELSE 3
        END,
        u.created_at DESC",
    $params
);

$pageTitle = "Manage Teachers - Admin Dashboard";
include '../components/header.php';
?>

<div class="admin-page">
    <div class="container">
        <div class="page-header">
            <h1>Manage Teachers</h1>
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
                    <input 
                        type="text" 
                        name="subject" 
                        placeholder="Filter by subject" 
                        value="<?= sanitize($subject) ?>"
                        class="form-control"
                    >
                </div>
                
                <div class="form-group">
                    <select name="verification_status" class="form-select">
                        <option value="">All Verification Status</option>
                        <option value="pending" <?= $verificationStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="verified" <?= $verificationStatus === 'verified' ? 'selected' : '' ?>>Verified</option>
                        <option value="rejected" <?= $verificationStatus === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                
                <a href="<?= BASE_PATH ?>admin/manage-teachers.php" class="btn btn-outline">
                    <i class="fas fa-sync"></i> Reset
                </a>
            </form>
        </div>
        
        <!-- Teachers Stats -->
        <div class="admin-stats">
            <?php
            // Calculate stats
            $totalTeachers = count($teachers);
            $pendingCount = 0;
            $verifiedCount = 0;
            $rejectedCount = 0;
            
            foreach ($teachers as $teacher) {
                if (($teacher['verification_status'] ?? '') === 'pending') {
                    $pendingCount++;
                } elseif (($teacher['verification_status'] ?? '') === 'verified') {
                    $verifiedCount++;
                } elseif (($teacher['verification_status'] ?? '') === 'rejected') {
                    $rejectedCount++;
                }
            }
            ?>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalTeachers ?></h3>
                    <p>Total Teachers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ffc107;">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $pendingCount ?></h3>
                    <p>Pending Verification</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #28a745;">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $verifiedCount ?></h3>
                    <p>Verified Teachers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #dc3545;">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $rejectedCount ?></h3>
                    <p>Rejected</p>
                </div>
            </div>
        </div>
        
        <!-- Teachers List -->
        <?php if (count($teachers) > 0): ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Teacher</th>
                            <th>Subject</th>
                            <th>Experience</th>
                            <th>Status</th>
                            <th>Registered</th>
                            <th>Subscribers</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($teachers as $teacher): ?>
                            <tr>
                                <td>
                                    <div class="user-info">
                                        <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= $teacher['username'] ?? 'Teacher' ?>">
                                        <div>
                                            <h4><?= $teacher['username'] ?? 'Unknown' ?></h4>
                                            <p><?= $teacher['email'] ?? 'No email' ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td><?= $teacher['subject'] ?? 'Not specified' ?></td>
                                <td><?= $teacher['experience'] ?? 0 ?> years</td>
                                <td>
                                    <?php if (($teacher['verification_status'] ?? '') === 'pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif (($teacher['verification_status'] ?? '') === 'verified'): ?>
                                        <span class="badge badge-success">Verified</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= formatDate($teacher['created_at'] ?? date('Y-m-d H:i:s')) ?></td>
                                <td><?= $teacher['subscriber_count'] ?? 0 ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $teacher['id'] ?? 0 ?>" class="btn btn-sm btn-outline">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                        
                                        <?php if (($teacher['verification_status'] ?? '') === 'pending'): ?>
                                            <form method="POST" action="" class="inline-form">
                                                <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?? 0 ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Verify
                                                </button>
                                            </form>
                                            
                                            <form method="POST" action="" class="inline-form">
                                                <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?? 0 ?>">
                                                <input type="hidden" name="action" value="reject">
                                                <button type="submit" class="btn btn-sm btn-danger">
                                                    <i class="fas fa-times"></i> Reject
                                                </button>
                                            </form>
                                        <?php elseif (($teacher['verification_status'] ?? '') === 'rejected'): ?>
                                            <form method="POST" action="" class="inline-form">
                                                <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?? 0 ?>">
                                                <input type="hidden" name="action" value="verify">
                                                <button type="submit" class="btn btn-sm btn-success">
                                                    <i class="fas fa-check"></i> Approve
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        
                                        <form method="POST" action="" class="inline-form" onsubmit="return confirm('Are you sure you want to delete this teacher? This will remove all their content and subscriptions.');">
                                            <input type="hidden" name="teacher_id" value="<?= $teacher['id'] ?? 0 ?>">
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
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <h2>No Teachers Found</h2>
                <p>There are no teachers matching your filter criteria.</p>
                <div class="mt-4">
                    <a href="<?= BASE_PATH ?>admin/manage-teachers.php" class="btn btn-primary">Reset Filters</a>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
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
    
    .badge {
        display: inline-block;
        padding: 0.25rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 0.75rem;
        font-weight: 700;
    }
    
    .badge-success {
        background-color: #d4edda;
        color: #155724;
    }
    
    .badge-warning {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .badge-danger {
        background-color: #f8d7da;
        color: #721c24;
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