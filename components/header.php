<?php
$flash = getFlashMessage();
$user = $auth->getCurrentUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? $pageTitle : APP_NAME ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="<?= CSS_PATH ?>style.css">
</head>
<body>
    <header>
        <div class="container">
            <nav class="navbar">
                <a class="logo" href="<?= BASE_PATH ?>index.php">Scholar Support</a>
                
                <ul class="main-menu">
                    <li><a href="<?= BASE_PATH ?>index.php">Home</a></li>
                    <li><a href="<?= BASE_PATH ?>teachers.php">Teachers</a></li>
                    <li><a href="<?= BASE_PATH ?>content.php">Content</a></li>
                    <?php if ($user): ?>
                        <li><a href="<?= BASE_PATH . $user['role'] ?>/dashboard.php">Dashboard</a></li>
                        <?php if ($user['role'] === 'student'): ?>
                            <li><a href="<?= BASE_PATH ?>student/subscriptions.php">My Subscriptions</a></li>
                        <?php elseif ($user['role'] === 'teacher'): ?>
                            <li><a href="<?= BASE_PATH ?>teacher/content.php">My Content</a></li>
                        <?php endif; ?>
                    <?php endif; ?>
                </ul>
                
                <div class="auth-buttons">
                    <?php if ($user): ?>
                        <div class="user-dropdown">
                            <span class="btn btn-signin">
                                <i class="fas fa-user"></i> <?= htmlspecialchars($user['username']) ?>
                            </span>
                            <div class="dropdown-menu">
                                <a href="<?= BASE_PATH ?>profile.php"><i class="fas fa-user-circle"></i> Profile</a>
                                <a href="<?= BASE_PATH ?>inbox.php"><i class="fas fa-envelope"></i> Messages</a>
                                <?php if ($user['role'] === 'admin'): ?>
                                    <a href="<?= BASE_PATH ?>admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</a>
                                <?php endif; ?>
                                <a href="<?= BASE_PATH ?>auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?= BASE_PATH ?>auth/login.php" class="btn btn-signin">Sign In</a>
                        <a href="<?= BASE_PATH ?>auth/register.php" class="btn btn-signup">Sign Up</a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
    </header>

    <?php if ($flash): ?>
    <div class="flash-message <?= $flash['type'] ?>">
        <div class="container">
            <?= $flash['message'] ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Main content starts here -->