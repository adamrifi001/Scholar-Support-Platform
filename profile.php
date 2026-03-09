<?php
require_once 'includes/config.php';
require_once 'includes/upload.php';

// Ensure user is logged in
$auth->requireLogin();

// Get current user
$user = $auth->getCurrentUser();

// Get role-specific information
$roleInfo = null;
if ($user['role'] === 'student') {
    $roleInfo = $db->selectOne(
        "SELECT * FROM students WHERE user_id = :user_id",
        ['user_id' => $user['id']]
    );
} elseif ($user['role'] === 'teacher') {
    $roleInfo = $db->selectOne(
        "SELECT * FROM teachers WHERE user_id = :user_id",
        ['user_id' => $user['id']]
    );
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $errors = [];
    
    // Create file uploader for profile image
    $uploader = new FileUploader(UPLOADS_DIR, ['jpg', 'jpeg', 'png', 'gif'], 2 * 1024 * 1024); // 2MB max
    
    // Process common fields
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    
    // Validate username
    if (empty($username)) {
        $errors[] = 'Username is required.';
    } elseif ($username !== $user['username']) {
        // Check if username is taken
        $existingUser = $db->selectOne(
            "SELECT * FROM users WHERE username = :username AND id != :id",
            ['username' => $username, 'id' => $user['id']]
        );
        
        if ($existingUser) {
            $errors[] = 'Username is already taken.';
        }
    }
    
    // Validate email
    if (empty($email)) {
        $errors[] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format.';
    } elseif ($email !== $user['email']) {
        // Check if email is taken
        $existingUser = $db->selectOne(
            "SELECT * FROM users WHERE email = :email AND id != :id",
            ['email' => $email, 'id' => $user['id']]
        );
        
        if ($existingUser) {
            $errors[] = 'Email is already taken.';
        }
    }
    
    // Check password change request
    $passwordChanged = false;
    if (!empty($newPassword) || !empty($confirmPassword)) {
        // Verify current password
        if (empty($currentPassword)) {
            $errors[] = 'Current password is required to set a new password.';
        } elseif (!password_verify($currentPassword, $user['password'])) {
            $errors[] = 'Current password is incorrect.';
        }
        
        // Validate new password
        if (empty($newPassword)) {
            $errors[] = 'New password is required.';
        } elseif (strlen($newPassword) < 8) {
            $errors[] = 'New password must be at least 8 characters.';
        }
        
        // Confirm new password
        if ($newPassword !== $confirmPassword) {
            $errors[] = 'New passwords do not match.';
        }
        
        $passwordChanged = true;
    }
    
    // Handle profile image upload
    $profileImagePath = $user['profile_image']; // Keep existing image by default
    
    if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $fileInfo = $uploader->upload($_FILES['profile_image']);
        
        if ($fileInfo) {
            // Delete old profile image if exists
            if (!empty($user['profile_image'])) {
                $uploader->deleteFile($user['profile_image']);
            }
            
            $profileImagePath = $fileInfo['filename'];
        } else {
            $errors = array_merge($errors, $uploader->getErrors());
        }
    }
    
    // Handle role-specific fields
    if ($user['role'] === 'student') {
        $scholarLevel = $_POST['scholar_level'] ?? '';
        
        if (!in_array($scholarLevel, ['elementary', 'middle', 'high', 'university'])) {
            $errors[] = 'Invalid scholar level.';
        }
    } elseif ($user['role'] === 'teacher') {
        $subject = trim($_POST['subject'] ?? '');
        $experience = (int)($_POST['experience'] ?? 0);
        $bio = trim($_POST['bio'] ?? '');
        
        if (empty($subject)) {
            $errors[] = 'Subject is required.';
        }
        
        if ($experience < 0) {
            $errors[] = 'Experience must be a positive number.';
        }
        
        if (empty($bio)) {
            $errors[] = 'Bio is required.';
        }
    }
    
    // Update database if no errors
    if (empty($errors)) {
        // Start database transaction
        $db->beginTransaction();
        
        try {
            // Update user record
            $userData = [
                'username' => $username,
                'email' => $email,
                'profile_image' => $profileImagePath,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            // Add password if changed
            if ($passwordChanged) {
                $userData['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            
            $db->update('users', $userData, 'id = :id', ['id' => $user['id']]);
            
            // Update role-specific information
            if ($user['role'] === 'student') {
                $db->update(
                    'students',
                    ['scholar_level' => $scholarLevel],
                    'user_id = :user_id',
                    ['user_id' => $user['id']]
                );
            } elseif ($user['role'] === 'teacher') {
                $db->update(
                    'teachers',
                    [
                        'subject' => $subject,
                        'experience' => $experience,
                        'bio' => $bio
                    ],
                    'user_id = :user_id',
                    ['user_id' => $user['id']]
                );
            }
            
            // Commit transaction
            $db->commit();
            
            setFlashMessage('success', 'Profile updated successfully.');
            redirect('profile.php');
        } catch (Exception $e) {
            // Rollback on error
            $db->rollback();
            $errors[] = 'An error occurred: ' . $e->getMessage();
        }
    }
}

$pageTitle = "Edit Profile - Scholar Support";
include 'components/header.php';
?>

<div class="profile-page">
    <div class="container">
        <div class="page-header">
            <h1>Edit Profile</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?><?= $user['role'] ?>/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
        
        <?php if (!empty($errors)): ?>
            <div class="alert alert-danger">
                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li><?= $error ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
        
        <div class="profile-container">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="" enctype="multipart/form-data" class="profile-form">
                        <div class="profile-image-section">
                            <div class="current-profile-image">
                                <img src="<?= $user['profile_image'] ? (UPLOADS_PATH . $user['profile_image']) : (IMAGES_PATH . 'default-avatar.png') ?>" alt="Profile Image" id="profile-image-preview">
                            </div>
                            <div class="profile-image-upload">
                                <label for="profile-image" class="form-label">Profile Picture</label>
                                <input type="file" id="profile-image" name="profile_image" class="form-control" accept="image/*">
                                <small class="form-text">Recommended size: 300x300 pixels (Max: 2MB)</small>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Account Information</h3>
                            
                            <div class="form-group">
                                <label for="username">Username</label>
                                <input type="text" id="username" name="username" class="form-control" value="<?= htmlspecialchars($user['username']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email</label>
                                <input type="email" id="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email']) ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="role">Role</label>
                                <input type="text" id="role" class="form-control" value="<?= ucfirst($user['role']) ?>" disabled>
                            </div>
                        </div>
                        
                        <div class="form-section">
                            <h3>Password</h3>
                            <p class="text-muted">Leave blank if you don't want to change your password</p>
                            
                            <div class="form-group">
                                <label for="current-password">Current Password</label>
                                <input type="password" id="current-password" name="current_password" class="form-control">
                            </div>
                            
                            <div class="form-group">
                                <label for="new-password">New Password</label>
                                <input type="password" id="new-password" name="new_password" class="form-control">
                                <small class="form-text">Password must be at least 8 characters</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="confirm-password">Confirm New Password</label>
                                <input type="password" id="confirm-password" name="confirm_password" class="form-control">
                            </div>
                        </div>
                        
                        <?php if ($user['role'] === 'student'): ?>
                            <div class="form-section">
                                <h3>Student Information</h3>
                                
                                <div class="form-group">
                                    <label for="scholar-level">Educational Level</label>
                                    <select id="scholar-level" name="scholar_level" class="form-select">
                                        <option value="elementary" <?= $roleInfo['scholar_level'] === 'elementary' ? 'selected' : '' ?>>Elementary School</option>
                                        <option value="middle" <?= $roleInfo['scholar_level'] === 'middle' ? 'selected' : '' ?>>Middle School</option>
                                        <option value="high" <?= $roleInfo['scholar_level'] === 'high' ? 'selected' : '' ?>>High School</option>
                                        <option value="university" <?= $roleInfo['scholar_level'] === 'university' ? 'selected' : '' ?>>University</option>
                                    </select>
                                </div>
                            </div>
                        <?php elseif ($user['role'] === 'teacher'): ?>
                            <div class="form-section">
                                <h3>Teacher Information</h3>
                                
                                <div class="form-group">
                                    <label for="subject">Subject</label>
                                    <input type="text" id="subject" name="subject" class="form-control" value="<?= htmlspecialchars($roleInfo['subject']) ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="experience">Years of Experience</label>
                                    <input type="number" id="experience" name="experience" class="form-control" value="<?= (int)$roleInfo['experience'] ?>" min="0" required>
                                </div>
                                
                                <div class="form-group">
                                    <label for="bio">Bio</label>
                                    <textarea id="bio" name="bio" class="form-control" rows="5" required><?= htmlspecialchars($roleInfo['bio']) ?></textarea>
                                    <small class="form-text">Tell students about your teaching background and expertise</small>
                                </div>
                                
                                <div class="form-group">
                                    <label for="verification-status">Verification Status</label>
                                    <div class="verification-badge <?= $roleInfo['verification_status'] ?>">
                                        <?php if ($roleInfo['verification_status'] === 'verified'): ?>
                                            <i class="fas fa-check-circle"></i> Verified
                                        <?php elseif ($roleInfo['verification_status'] === 'pending'): ?>
                                            <i class="fas fa-clock"></i> Pending Verification
                                        <?php else: ?>
                                            <i class="fas fa-times-circle"></i> Verification Rejected
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($roleInfo['verification_status'] !== 'verified'): ?>
                                        <p class="verification-note">
                                            <?php if ($roleInfo['verification_status'] === 'pending'): ?>
                                                Your account is pending verification by administrators. Some features may be limited until verification is complete.
                                            <?php else: ?>
                                                Your verification has been rejected. Please contact support for more information.
                                            <?php endif; ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> Save Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .profile-page {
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
    
    .profile-container {
        max-width: 800px;
        margin: 0 auto;
    }
    
    .profile-image-section {
        display: flex;
        align-items: center;
        margin-bottom: 1.5rem;
    }
    
    .current-profile-image {
        width: 120px;
        height: 120px;
        border-radius: 50%;
        overflow: hidden;
        margin-right: 2rem;
    }
    
    .current-profile-image img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    
    .profile-image-upload {
        flex: 1;
    }
    
    .form-section {
        margin-bottom: 2rem;
        padding-bottom: 1.5rem;
        border-bottom: 1px solid #eee;
    }
    
    .form-section h3 {
        margin-bottom: 1.5rem;
        font-size: 1.25rem;
    }
    
    .form-actions {
        display: flex;
        justify-content: flex-end;
    }
    
    .verification-badge {
        display: inline-block;
        padding: 0.5rem 1rem;
        border-radius: 0.25rem;
        font-weight: bold;
    }
    
    .verification-badge.verified {
        background-color: #d4edda;
        color: #155724;
    }
    
    .verification-badge.pending {
        background-color: #fff3cd;
        color: #856404;
    }
    
    .verification-badge.rejected {
        background-color: #f8d7da;
        color: #721c24;
    }
    
    .verification-note {
        margin-top: 0.5rem;
        font-size: 0.9rem;
        color: #6c757d;
    }
    
    @media (max-width: 768px) {
        .profile-image-section {
            flex-direction: column;
            text-align: center;
        }
        
        .current-profile-image {
            margin: 0 auto 1rem;
        }
        
        .profile-image-upload {
            width: 100%;
        }
        
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Preview profile image before upload
        const profileInput = document.getElementById('profile-image');
        const profilePreview = document.getElementById('profile-image-preview');
        
        profileInput.addEventListener('change', function(e) {
            if (this.files && this.files[0]) {
                const reader = new FileReader();
                
                reader.onload = function(e) {
                    profilePreview.src = e.target.result;
                }
                
                reader.readAsDataURL(this.files[0]);
            }
        });
    });
</script>

<?php include 'components/footer.php'; ?>