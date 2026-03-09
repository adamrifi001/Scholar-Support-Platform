<?php
/**

 * 
 * @param array $teacher 
 */

$teacher = $teacher ?? [];
$id = $teacher['id'] ?? 0;
$username = $teacher['username'] ?? 'Unknown Teacher';
$subject = $teacher['subject'] ?? 'General';
$experience = $teacher['experience'] ?? 0;
$rating = $teacher['rating'] ?? 0;
$reviewCount = $teacher['review_count'] ?? 0;
$bio = $teacher['bio'] ?? 'No bio available';
$verificationStatus = $teacher['verification_status'] ?? 'pending';
$isSubscribed = $isSubscribed ?? false;
?>

<div class="teacher-card">
    <div class="teacher-avatar">
        <img src="<?= IMAGES_PATH ?>default-avatar.png" alt="<?= htmlspecialchars($username) ?>">
    </div>
    
    <h3 class="teacher-name"><?= htmlspecialchars($username) ?></h3>
    
    <div class="teacher-info">
        <p class="teacher-subject"><?= htmlspecialchars($subject) ?></p>
        <p class="teacher-exp"><?= $experience ?> years experience</p>
    </div>
    
    <div class="teacher-rating">
        <?php for ($i = 1; $i <= 5; $i++): ?>
            <?php if ($i <= $rating): ?>
                <i class="fas fa-star star filled"></i>
            <?php elseif ($i <= $rating + 0.5): ?>
                <i class="fas fa-star-half-alt star filled"></i>
            <?php else: ?>
                <i class="far fa-star star"></i>
            <?php endif; ?>
        <?php endfor; ?>
        <span>(<?= $reviewCount ?> reviews)</span>
    </div>
    
    <?php if ($verificationStatus === 'verified'): ?>
        <p class="teacher-verification verified">
            <i class="fas fa-check-circle"></i> Verified Teacher
        </p>
    <?php elseif ($verificationStatus === 'pending'): ?>
        <p class="teacher-verification pending">
            <i class="fas fa-clock"></i> Verification Pending
        </p>
    <?php else: ?>
        <p class="teacher-verification rejected">
            <i class="fas fa-times-circle"></i> Not Verified
        </p>
    <?php endif; ?>
    
    <p class="teacher-bio"><?= nl2br(htmlspecialchars(substr($bio, 0, 100))) ?><?= (strlen($bio) > 100 ? '...' : '') ?></p>
    
    <div class="teacher-actions">
        <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= $id ?>" class="btn btn-outline btn-sm">
            <i class="fas fa-eye"></i> View Profile
        </a>
        <?php if ($auth->isLoggedIn() && $auth->getUserRole() === 'student'): ?>
            <?php if ($isSubscribed): ?>
                <a href="<?= BASE_PATH ?>student/teacher.php?id=<?= $id ?>" class="btn btn-primary btn-sm">
                    <i class="fas fa-book-open"></i> Access Content
                </a>
            <?php else: ?>
                <form method="POST" action="<?= BASE_PATH ?>student/subscribe.php">
                    <input type="hidden" name="teacher_id" value="<?= $id ?>">
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fas fa-user-plus"></i> Subscribe
                    </button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
