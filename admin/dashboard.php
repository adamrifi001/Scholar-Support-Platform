<?php
require_once '../includes/config.php';

$auth->requireRole('admin');

$totalStudents = $db->selectOne("SELECT COUNT(*) as count FROM students");
$totalTeachers = $db->selectOne("SELECT COUNT(*) as count FROM teachers");
$pendingTeachers = $db->selectOne("SELECT COUNT(*) as count FROM teachers WHERE verification_status = 'pending'");
$totalContent = $db->selectOne("SELECT COUNT(*) as count FROM posts");

$recentTeachers = $db->select(
    "SELECT t.*, u.username, u.email, u.created_at 
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     ORDER BY u.created_at DESC
     LIMIT 5"
);

$recentStudents = $db->select(
    "SELECT s.*, u.username, u.email, u.created_at 
     FROM students s
     JOIN users u ON s.user_id = u.id
     ORDER BY u.created_at DESC
     LIMIT 5"
);

$pageTitle = "Admin Dashboard - Scholar Support";
include '../components/header.php';
?>

<div class="admin-dashboard">
    <div class="container">
        <div class="admin-header">
            <h1>Admin Dashboard</h1>
            <div class="admin-actions">
                <a href="<?= BASE_PATH ?>admin/manage-teachers.php" class="btn btn-primary">
                    <i class="fas fa-chalkboard-teacher"></i> Manage Teachers
                </a>
                <a href="<?= BASE_PATH ?>admin/manage-students.php" class="btn btn-outline">
                    <i class="fas fa-user-graduate"></i> Manage Students
                </a>
            </div>
        </div>
        
        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-user-graduate"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalStudents['count'] ?? 0 ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="fas fa-chalkboard-teacher"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalTeachers['count'] ?? 0 ?></h3>
                    <p>Total Teachers</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #ffc107;">
                    <i class="fas fa-user-clock"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $pendingTeachers['count'] ?? 0 ?></h3>
                    <p>Pending Verifications</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background-color: #17a2b8;">
                    <i class="fas fa-file-alt"></i>
                </div>
                <div class="stat-info">
                    <h3><?= $totalContent['count'] ?? 0 ?></h3>
                    <p>Educational Content</p>
                </div>
            </div>
        </div>
        
        <div class="dashboard-content">
            <div class="row">
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Recent Teacher Registrations</h2>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentTeachers)): ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Teacher</th>
                                                <th>Subject</th>
                                                <th>Status</th>
                                                <th>Registered</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentTeachers as $teacher): ?>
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
                                                    <td>
                                                        <a href="<?= BASE_PATH ?>admin/manage-teachers.php" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <p>No recent teacher registrations.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col">
                    <div class="card">
                        <div class="card-header">
                            <h2>Recent Student Registrations</h2>
                        </div>
                        <div class="card-body">
                            <?php if (!empty($recentStudents)): ?>
                                <div class="table-responsive">
                                    <table>
                                        <thead>
                                            <tr>
                                                <th>Student</th>
                                                <th>Level</th>
                                                <th>Registered</th>
                                                <th>Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($recentStudents as $student): ?>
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
                                                    <td><?= formatDate($student['created_at'] ?? date('Y-m-d H:i:s')) ?></td>
                                                    <td>
                                                        <a href="<?= BASE_PATH ?>admin/manage-students.php" class="btn btn-sm btn-primary">
                                                            <i class="fas fa-eye"></i> View
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php else: ?>
                                <div class="empty-state">
                                    <p>No recent student registrations.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .admin-dashboard {
        padding: 2rem 0;
    }
    
    .admin-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 2rem;
    }
    
    .admin-actions {
        display: flex;
        gap: 1rem;
    }
    
    .stat-card {
        display: flex;
        align-items: center;
        background-color: white;
        padding: 1.5rem;
        border-radius: 0.25rem;
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    }
    
    .stat-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 4rem;
        height: 4rem;
        background-color: #4a6bdf;
        color: white;
        font-size: 1.5rem;
        border-radius: 50%;
        margin-right: 1rem;
    }
    
    .stat-info h3 {
        font-size: 1.75rem;
        margin-bottom: 0.25rem;
    }
    
    .stat-info p {
        margin: 0;
        color: #6c757d;
    }
    
    .row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
        gap: 1.5rem;
        margin-top: 2rem;
    }
    
    .user-info {
        display: flex;
        align-items: center;
    }
    
    .user-info img {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        margin-right: 0.75rem;
    }
    
    .user-info h4 {
        margin: 0;
        font-size: 0.9rem;
    }
    
    .user-info p {
        margin: 0;
        font-size: 0.8rem;
        color: #6c757d;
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
    
    @media (max-width: 768px) {
        .row {
            grid-template-columns: 1fr;
        }
        
        .admin-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
    }
</style>

<?php include '../components/footer.php'; ?>