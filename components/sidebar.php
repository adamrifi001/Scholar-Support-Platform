<?php
$user = $auth->getCurrentUser();
$role = $user['role'] ?? '';
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h3>
            <?php if ($role === 'admin'): ?>
                Admin Panel
            <?php elseif ($role === 'teacher'): ?>
                Teacher Panel
            <?php elseif ($role === 'student'): ?>
                Student Panel
            <?php endif; ?>
        </h3>
    </div>
    
    <ul class="sidebar-menu">
        <?php if ($role === 'admin'): ?>
            <li><a href="<?= BASE_PATH ?>admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="<?= BASE_PATH ?>admin/manage-teachers.php"><i class="fas fa-chalkboard-teacher"></i> Manage Teachers</a></li>
            <li><a href="<?= BASE_PATH ?>admin/manage-students.php"><i class="fas fa-user-graduate"></i> Manage Students</a></li>
        <?php elseif ($role === 'teacher'): ?>
            <li><a href="<?= BASE_PATH ?>teacher/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="<?= BASE_PATH ?>teacher/content.php"><i class="fas fa-book"></i> My Content</a></li>
            <li><a href="<?= BASE_PATH ?>teacher/students.php"><i class="fas fa-users"></i> My Students</a></li>
        <?php elseif ($role === 'student'): ?>
            <li><a href="<?= BASE_PATH ?>student/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
            <li><a href="<?= BASE_PATH ?>student/teachers.php"><i class="fas fa-chalkboard-teacher"></i> Find Teachers</a></li>
            <li><a href="<?= BASE_PATH ?>student/subscriptions.php"><i class="fas fa-bookmark"></i> My Subscriptions</a></li>
        <?php endif; ?>
        <li><a href="<?= BASE_PATH ?>messages.php"><i class="fas fa-envelope"></i> Messages</a></li>
        <li><a href="<?= BASE_PATH ?>profile.php"><i class="fas fa-user-circle"></i> My Profile</a></li>
        <li><a href="<?= BASE_PATH ?>auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
    </ul>
</div>