<?php
require_once 'includes/config.php';

// Get current user if logged in
$user = $auth->getCurrentUser();

// Get featured statistics with explicit checks to prevent array offset errors
$totalTeacherCount = 0;
$totalStudentCount = 0;
$totalContentCount = 0;

$totalTeachers = $db->selectOne("SELECT COUNT(*) as count FROM teachers WHERE verification_status = 'verified'");
if ($totalTeachers && isset($totalTeachers['count'])) {
    $totalTeacherCount = $totalTeachers['count'];
}

$totalStudents = $db->selectOne("SELECT COUNT(*) as count FROM students");
if ($totalStudents && isset($totalStudents['count'])) {
    $totalStudentCount = $totalStudents['count'];
}

$totalContent = $db->selectOne("SELECT COUNT(*) as count FROM posts");
if ($totalContent && isset($totalContent['count'])) {
    $totalContentCount = $totalContent['count'];
}

// Get latest verified teachers with rating information
$latestTeachers = $db->select(
    "SELECT t.*, u.username, u.profile_image, 
            (SELECT COUNT(*) FROM posts WHERE teacher_id = t.id) as post_count,
            (SELECT COUNT(*) FROM subscriptions WHERE teacher_id = t.id) as student_count
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE t.verification_status = 'verified'
     ORDER BY t.id DESC
     LIMIT 4"
);

// Get featured content (high-rated teachers' content)
$featuredContent = $db->select(
    "SELECT p.*, t.subject, u.username as teacher_name, u.profile_image
     FROM posts p
     JOIN teachers t ON p.teacher_id = t.id
     JOIN users u ON t.user_id = u.id
     WHERE p.visibility = 'public' AND t.verification_status = 'verified'
     ORDER BY t.rating DESC, p.created_at DESC
     LIMIT 6"
);

// Get testimonials (substitute with actual testimonials table if available)
$testimonials = $db->select(
    "SELECT r.*, s.id as student_id, t.id as teacher_id, t.subject,
            su.username as student_name, su.profile_image as student_image,
            tu.username as teacher_name
     FROM ratings r
     JOIN students s ON r.student_id = s.id
     JOIN teachers t ON r.teacher_id = t.id
     JOIN users su ON s.user_id = su.id
     JOIN users tu ON t.user_id = tu.id
     WHERE r.rating >= 4 AND r.review IS NOT NULL AND LENGTH(r.review) > 20
     ORDER BY r.created_at DESC
     LIMIT 3"
);

// Set default values if queries return false/null
if (!is_array($latestTeachers)) {
    $latestTeachers = [];
}

if (!is_array($featuredContent)) {
    $featuredContent = [];
}

if (!is_array($testimonials)) {
    $testimonials = [];
}

$pageTitle = "Scholar Support - Connect with Educational Experts";
include 'components/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>Connect with Expert Educators</h1>
            <p class="lead">
                Access quality educational content, connect with experienced teachers, and enhance your learning journey.
            </p>
            <div class="hero-buttons">
                <?php if (!$auth->isLoggedIn()): ?>
                    <a href="<?= BASE_PATH ?>auth/register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus"></i> Join Today
                    </a>
                    <a href="<?= BASE_PATH ?>auth/login.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>
                <?php elseif (isset($user['role']) && $user['role'] === 'student'): ?>
                    <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-search"></i> Find Teachers
                    </a>
                    <a href="<?= BASE_PATH ?>student/dashboard.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-tachometer-alt"></i> My Dashboard
                    </a>
                <?php elseif (isset($user['role']) && $user['role'] === 'teacher'): ?>
                    <a href="<?= BASE_PATH ?>teacher/content.php?action=new" class="btn btn-primary btn-lg">
                        <i class="fas fa-plus-circle"></i> Add Content
                    </a>
                    <a href="<?= BASE_PATH ?>teacher/dashboard.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-tachometer-alt"></i> My Dashboard
                    </a>
                <?php else: ?>
                    <a href="<?= BASE_PATH ?>admin/dashboard.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="hero-image">
            <img src="logo.png" alt="Education Illustration">
        </div>
    </div>
</section>

<!-- Stats Section -->


<!-- How It Works Section -->
<section class="how-it-works-section">
    <div class="container">
        <div class="section-header">
            <h2>How Scholar Support Works</h2>
            <p>A seamless learning experience with just a few simple steps</p>
        </div>
        
        <div class="process-steps">
            <div class="process-step">
                <div class="step-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3>Find Expert Teachers</h3>
                <p>Browse our extensive catalog of verified teachers across various subjects and specializations.</p>
            </div>
            
            <div class="process-step">
                <div class="step-icon">
                    <i class="fas fa-user-plus"></i>
                </div>
                <h3>Subscribe to Teachers</h3>
                <p>Subscribe to your favorite teachers to access their premium educational content.</p>
            </div>
            
            <div class="process-step">
                <div class="step-icon">
                    <i class="fas fa-book-reader"></i>
                </div>
                <h3>Learn at Your Pace</h3>
                <p>Access a wide range of learning materials, track your progress, and improve your skills.</p>
            </div>
            
            <div class="process-step">
                <div class="step-icon">
                    <i class="fas fa-comments"></i>
                </div>
                <h3>Direct Communication</h3>
                <p>Connect directly with teachers through our messaging system for personalized support.</p>
            </div>
        </div>
    </div>
</section>

<!-- Featured Teachers Section -->
<section class="featured-teachers-section">
    <div class="container">
        <div class="section-header">
            <h2>Our Featured Teachers</h2>
            <p>Learn from experienced educators in various fields</p>
        </div>
        
        <div class="teachers-grid">
            <?php if (!empty($latestTeachers)): ?>
                <?php foreach ($latestTeachers as $teacher): ?>
                    <div class="teacher-card">
                        <div class="teacher-header">
                            <div class="teacher-avatar">
                                <?php 
                                $avatarPath = IMAGES_PATH . 'default-avatar.png';
                                if (isset($teacher['profile_image']) && $teacher['profile_image']) {
                                    $avatarPath = UPLOADS_PATH . $teacher['profile_image'];
                                }
                                ?>
                                <img src="<?= $avatarPath ?>" alt="<?= isset($teacher['username']) ? htmlspecialchars($teacher['username']) : 'Teacher' ?>">
                            </div>
                            <div class="teacher-rating">
                                <?= isset($teacher['rating']) ? formatStars($teacher['rating']) : formatStars(0) ?>
                            </div>
                        </div>
                        
                        <div class="teacher-body">
                            <h3 class="teacher-name"><?= isset($teacher['username']) ? htmlspecialchars($teacher['username']) : 'Teacher' ?></h3>
                            
                            <div class="teacher-subject">
                                <i class="fas fa-book"></i> <?= isset($teacher['subject']) ? htmlspecialchars($teacher['subject']) : 'Subject' ?>
                            </div>
                            
                            <div class="teacher-stats">
                                <div class="stat">
                                    <i class="fas fa-user-graduate"></i>
                                    <span><?= isset($teacher['student_count']) ? $teacher['student_count'] : 0 ?> Students</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-file-alt"></i>
                                    <span><?= isset($teacher['post_count']) ? $teacher['post_count'] : 0 ?> Materials</span>
                                </div>
                                <div class="stat">
                                    <i class="fas fa-briefcase"></i>
                                    <span><?= isset($teacher['experience']) ? $teacher['experience'] : 0 ?> Years Exp.</span>
                                </div>
                            </div>
                            
                            <?php if (isset($teacher['bio'])): ?>
                                <div class="teacher-bio">
                                    <?= nl2br(htmlspecialchars(substr($teacher['bio'], 0, 100))) ?><?= (strlen($teacher['bio']) > 100 ? '...' : '') ?>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="teacher-footer">
                            <a href="<?= BASE_PATH ?>teacher/profile.php?id=<?= isset($teacher['id']) ? $teacher['id'] : 0 ?>" class="btn btn-primary btn-block">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>No featured teachers available at the moment. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section-cta">
            <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-outline">
                <i class="fas fa-users"></i> View All Teachers
            </a>
        </div>
    </div>
</section>

<!-- Featured Content Section -->
<section class="featured-content-section">
    <div class="container">
        <div class="section-header">
            <h2>Featured Educational Content</h2>
            <p>Explore quality learning materials from our verified teachers</p>
        </div>
        
        <div class="content-grid">
            <?php if (!empty($featuredContent)): ?>
                <?php foreach ($featuredContent as $post): ?>
                    <div class="post-card">
                        <div class="post-type <?= isset($post['content_type']) ? $post['content_type'] : 'document' ?>">
                            <?php if (isset($post['content_type']) && $post['content_type'] === 'pdf'): ?>
                                <i class="fas fa-file-pdf"></i>
                            <?php elseif (isset($post['content_type']) && $post['content_type'] === 'video'): ?>
                                <i class="fas fa-file-video"></i>
                            <?php else: ?>
                                <i class="fas fa-file-alt"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="post-content">
                            <div class="post-meta">
                                <span class="post-date"><?= isset($post['created_at']) ? formatDate($post['created_at']) : 'Recent' ?></span>
                            </div>
                            
                            <h3 class="post-title"><?= isset($post['title']) ? htmlspecialchars($post['title']) : 'Untitled' ?></h3>
                            
                            <?php if (isset($post['description'])): ?>
                                <p class="post-description"><?= nl2br(htmlspecialchars(substr($post['description'], 0, 80))) ?><?= (strlen($post['description']) > 80 ? '...' : '') ?></p>
                            <?php endif; ?>
                            
                            <div class="post-teacher">
                                <?php 
                                $teacherAvatarPath = IMAGES_PATH . 'default-avatar.png';
                                if (isset($post['profile_image']) && $post['profile_image']) {
                                    $teacherAvatarPath = UPLOADS_PATH . $post['profile_image'];
                                }
                                ?>
                                <img src="<?= $teacherAvatarPath ?>" alt="<?= isset($post['teacher_name']) ? htmlspecialchars($post['teacher_name']) : 'Teacher' ?>" class="teacher-mini-avatar">
                                <span>By <?= isset($post['teacher_name']) ? htmlspecialchars($post['teacher_name']) : 'Teacher' ?></span>
                            </div>
                            
                            <div class="post-actions">
                                <a href="<?= BASE_PATH ?>content.php?id=<?= isset($post['id']) ? $post['id'] : 0 ?>" class="btn btn-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>No featured content available at the moment. Check back soon!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="section-cta">
            <a href="<?= BASE_PATH ?>content.php" class="btn btn-outline">
                <i class="fas fa-book-open"></i> Explore All Content
            </a>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header">
            <h2>What Our Students Say</h2>
            <p>Feedback from our community of learners</p>
        </div>
        
        <div class="testimonials-grid">
            <?php if (!empty($testimonials)): ?>
                <?php foreach ($testimonials as $testimonial): ?>
                    <div class="testimonial-card">
                        <div class="testimonial-rating">
                            <?= isset($testimonial['rating']) ? formatStars($testimonial['rating']) : formatStars(0) ?>
                        </div>
                        
                        <div class="testimonial-text">
                            <p>"<?= isset($testimonial['review']) ? htmlspecialchars($testimonial['review']) : 'Great experience!' ?>"</p>
                        </div>
                        
                        <div class="testimonial-author">
                            <div class="author-avatar">
                                <?php 
                                $studentAvatarPath = IMAGES_PATH . 'default-avatar.png';
                                if (isset($testimonial['student_image']) && $testimonial['student_image']) {
                                    $studentAvatarPath = UPLOADS_PATH . $testimonial['student_image'];
                                }
                                ?>
                                <img src="<?= $studentAvatarPath ?>" alt="<?= isset($testimonial['student_name']) ? htmlspecialchars($testimonial['student_name']) : 'Student' ?>">
                            </div>
                            <div class="author-info">
                                <h4><?= isset($testimonial['student_name']) ? htmlspecialchars($testimonial['student_name']) : 'Student' ?></h4>
                                <?php if (isset($testimonial['subject'])): ?>
                                    <p>Student of <?= htmlspecialchars($testimonial['subject']) ?></p>
                                <?php endif; ?>
                                <?php if (isset($testimonial['teacher_name'])): ?>
                                    <p>About <?= htmlspecialchars($testimonial['teacher_name']) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <p>No testimonials available yet. Be the first to leave a review!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- CTA Section -->
<section class="cta-section">
    <div class="container">
        <div class="cta-content">
            <h2>Ready to Enhance Your Learning Journey?</h2>
            <p>Join Scholar Support today to connect with expert educators and access quality learning materials.</p>
            
            <?php if (!$auth->isLoggedIn()): ?>
                <div class="cta-buttons">
                    <a href="<?= BASE_PATH ?>auth/register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus"></i> Create an Account
                    </a>
                    <a href="<?= BASE_PATH ?>auth/login.php" class="btn btn-outline btn-lg">
                        <i class="fas fa-sign-in-alt"></i> Sign In
                    </a>
                </div>
            <?php else: ?>
                <div class="cta-buttons">
                    <a href="<?= BASE_PATH ?>content.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-book-open"></i> Explore Content
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<style>
/* Hero Section */
.hero-section {
    padding: 4rem 0;
    background-color: #f8f9fa;
}

.hero-section .container {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 2rem;
}

.hero-content {
    flex: 1;
}

.hero-content h1 {
    font-size: 2.5rem;
    margin-bottom: 1rem;
    color: #333;
}

.hero-content .lead {
    font-size: 1.25rem;
    color: #6c757d;
    margin-bottom: 2rem;
}

.hero-buttons {
    display: flex;
    gap: 1rem;
}

.hero-image {
    flex: 1;
    text-align: center;
}

.hero-image img {
    max-width: 100%;
    height: auto;
}

/* Stats Section */
.stats-section {
    padding: 3rem 0;
    background-color: #4a6bdf;
    color: white;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    text-align: center;
}

.stat-card {
    padding: 1.5rem;
}

.stat-icon {
    font-size: 2.5rem;
    margin-bottom: 1rem;
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
}

.stat-title {
    font-size: 1.1rem;
    opacity: 0.8;
}

/* How It Works Section */
.how-it-works-section {
    padding: 4rem 0;
    background-color: white;
}

.section-header {
    text-align: center;
    margin-bottom: 3rem;
}

.section-header h2 {
    font-size: 2rem;
    margin-bottom: 0.75rem;
    color: #333;
}

.section-header p {
    font-size: 1.1rem;
    color: #6c757d;
}

.process-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 2rem;
    text-align: center;
}

.process-step {
    padding: 1.5rem;
}

.step-icon {
    font-size: 2.5rem;
    color: #4a6bdf;
    margin-bottom: 1rem;
}

.process-step h3 {
    font-size: 1.25rem;
    margin-bottom: 0.75rem;
    color: #333;
}

.process-step p {
    color: #6c757d;
}

/* Featured Teachers Section */
.featured-teachers-section {
    padding: 4rem 0;
    background-color: #f8f9fa;
}

.teachers-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.teacher-card {
    background-color: white;
    border-radius: 0.25rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    overflow: hidden;
    height: 100%;
    display: flex;
    flex-direction: column;
}

.teacher-header {
    padding: 1.5rem;
    background-color: #f8f9fa;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.teacher-avatar {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    overflow: hidden;
    border: 3px solid white;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
}

.teacher-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.teacher-rating {
    font-size: 1.25rem;
    color: #ffc107;
}

.teacher-body {
    padding: 1.5rem;
    flex-grow: 1;
}

.teacher-name {
    margin: 0 0 0.75rem;
    font-size: 1.25rem;
}

.teacher-subject {
    margin-bottom: 1rem;
    font-weight: 500;
    color: #4a6bdf;
}

.teacher-subject i {
    margin-right: 0.5rem;
}

.teacher-stats {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
    margin-bottom: 1rem;
}

.stat {
    display: flex;
    align-items: center;
    font-size: 0.9rem;
    color: #6c757d;
}

.stat i {
    margin-right: 0.5rem;
}

.teacher-bio {
    color: #6c757d;
    font-size: 0.9rem;
    line-height: 1.5;
}

.teacher-footer {
    padding: 1.5rem;
    border-top: 1px solid #eee;
}

.btn-block {
    display: block;
    width: 100%;
}

/* Featured Content Section */
.featured-content-section {
    padding: 4rem 0;
}

.content-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
}

.post-card {
    display: flex;
    flex-direction: column;
    background-color: white;
    border-radius: 0.25rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    overflow: hidden;
    height: 100%;
}

.post-type {
    color: white;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    font-size: 2rem;
}

.post-type.pdf {
    background-color: #dc3545;
}

.post-type.video {
    background-color: #28a745;
}

.post-type.document {
    background-color: #6c757d;
}

.post-content {
    padding: 1.5rem;
    flex: 1;
    display: flex;
    flex-direction: column;
}

.post-meta {
    display: flex;
    justify-content: space-between;
    color: #6c757d;
    font-size: 0.8rem;
    margin-bottom: 0.75rem;
}

.post-title {
    margin: 0 0 0.75rem;
    font-size: 1.1rem;
}

.post-description {
    margin-bottom: 1rem;
    color: #6c757d;
    font-size: 0.9rem;
    flex: 1;
}

.post-teacher {
    margin-bottom: 1rem;
    font-size: 0.9rem;
    display: flex;
    align-items: center;
}

.teacher-mini-avatar {
    width: 30px;
    height: 30px;
    border-radius: 50%;
    margin-right: 0.5rem;
    object-fit: cover;
}

.post-actions {
    display: flex;
    gap: 0.5rem;
}

/* Testimonials Section */
.testimonials-section {
    padding: 4rem 0;
    background-color: #f8f9fa;
}

.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
}

.testimonial-card {
    background-color: white;
    border-radius: 0.25rem;
    box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
    padding: 1.5rem;
}

.testimonial-rating {
    font-size: 1.25rem;
    color: #ffc107;
    margin-bottom: 1rem;
}

.testimonial-text {
    font-style: italic;
    margin-bottom: 1.5rem;
    color: #333;
}

.testimonial-author {
    display: flex;
    align-items: center;
}

.author-avatar {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    overflow: hidden;
    margin-right: 1rem;
}

.author-avatar img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.author-info h4 {
    margin: 0 0 0.25rem;
    font-size: 1rem;
}

.author-info p {
    margin: 0;
    font-size: 0.85rem;
    color: #6c757d;
}

/* CTA Section */
.cta-section {
    padding: 4rem 0;
    background-color: #4a6bdf;
    color: white;
    text-align: center;
}

.cta-content h2 {
    font-size: 2rem;
    margin-bottom: 1rem;
}

.cta-content p {
    font-size: 1.1rem;
    margin-bottom: 2rem;
    opacity: 0.9;
}

.cta-buttons {
    display: flex;
    justify-content: center;
    gap: 1rem;
}

.section-cta {
    text-align: center;
    margin-top: 1.5rem;
}

.empty-state {
    text-align: center;
    padding: 2rem;
    color: #6c757d;
    grid-column: 1 / -1;
}

/* Responsive */
@media (max-width: 992px) {
    .hero-section .container {
        flex-direction: column;
        text-align: center;
    }
    
    .hero-buttons {
        justify-content: center;
    }
    
    .cta-buttons {
        flex-direction: column;
        max-width: 300px;
        margin: 0 auto;
    }
}

@media (max-width: 768px) {
    .hero-content h1 {
        font-size: 2rem;
    }
    
    .hero-buttons {
        flex-direction: column;
        max-width: 300px;
        margin: 0 auto;
    }
    
    .stat-number {
        font-size: 2rem;
    }
    
    .process-steps {
        grid-template-columns: 1fr;
    }
}
</style>

<?php include 'components/footer.php'; ?>