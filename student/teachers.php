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
$subject = isset($_GET['subject']) ? trim($_GET['subject']) : '';
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$minExperience = isset($_GET['min_experience']) ? (int)$_GET['min_experience'] : 0;
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$perPage = 12;

// Build the WHERE clause
$whereConditions = ["t.verification_status = 'verified'"];
$params = [];

if (!empty($subject)) {
    $whereConditions[] = "t.subject LIKE :subject";
    $params['subject'] = "%$subject%";
}

if ($rating > 0) {
    $whereConditions[] = "t.rating >= :rating";
    $params['rating'] = $rating;
}

if ($minExperience > 0) {
    $whereConditions[] = "t.experience >= :experience";
    $params['experience'] = $minExperience;
}

if (!empty($search)) {
    $whereConditions[] = "(u.username LIKE :search OR t.subject LIKE :search OR t.bio LIKE :search)";
    $params['search'] = "%$search%";
}

$whereClause = implode(' AND ', $whereConditions);

// Get the total count for pagination
$totalTeachers = $db->selectOne(
    "SELECT COUNT(*) as count 
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE $whereClause",
    $params
);

// Calculate pagination
$totalPages = ceil(($totalTeachers['count'] ?? 0) / $perPage);
$page = max(1, min($page, $totalPages));
$offset = ($page - 1) * $perPage;

// Get teachers with pagination
$teachers = $db->select(
    "SELECT t.*, u.username, 
            (SELECT COUNT(*) FROM subscriptions WHERE teacher_id = t.id) as subscriber_count
     FROM teachers t
     JOIN users u ON t.user_id = u.id
     WHERE $whereClause
     ORDER BY t.rating DESC, subscriber_count DESC
     LIMIT :offset, :limit",
    array_merge($params, ['offset' => $offset, 'limit' => $perPage])
);

// Get already subscribed teachers
$subscribedTeachers = $db->select(
    "SELECT teacher_id FROM subscriptions WHERE student_id = :student_id",
    ['student_id' => $student['id']]
);
$subscribedTeacherIds = array_column($subscribedTeachers, 'teacher_id');

// Get unique subjects for filter dropdown
$subjects = $db->select(
    "SELECT DISTINCT subject FROM teachers WHERE verification_status = 'verified' ORDER BY subject"
);

$pageTitle = "Find Teachers - Scholar Support";
include '../components/header.php';
?>

<div class="teachers-page">
    <div class="container">
        <div class="page-header">
            <h1>Find Teachers</h1>
            <div class="page-actions">
                <a href="<?= BASE_PATH ?>student/dashboard.php" class="btn btn-outline">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
                <a href="<?= BASE_PATH ?>student/subscriptions.php" class="btn btn-primary">
                    <i class="fas fa-bookmark"></i> My Subscriptions
                </a>
            </div>
        </div>
        
        <!-- Filter Form -->
        <div class="filter-container">
            <form method="GET" action="" class="filter-form">
                <div class="form-group">
                    <label for="search">Search</label>
                    <input type="text" id="search" name="search" class="form-control" placeholder="Search by name or subject" value="<?= htmlspecialchars($search) ?>">
                </div>
                
                <div class="form-group">
                    <label for="subject">Subject</label>
                    <select id="subject" name="subject" class="form-select">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subj): ?>
                            <option value="<?= htmlspecialchars($subj['subject']) ?>" <?= $subject === $subj['subject'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($subj['subject']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="rating">Minimum Rating</label>
                    <select id="rating" name="rating" class="form-select">
                        <option value="0" <?= $rating === 0 ? 'selected' : '' ?>>Any Rating</option>
                        <option value="1" <?= $rating === 1 ? 'selected' : '' ?>>1+ Stars</option>
                        <option value="2" <?= $rating === 2 ? 'selected' : '' ?>>2+ Stars</option>
                        <option value="3" <?= $rating === 3 ? 'selected' : '' ?>>3+ Stars</option>
                        <option value="4" <?= $rating === 4 ? 'selected' : '' ?>>4+ Stars</option>
                        <option value="5" <?= $rating === 5 ? 'selected' : '' ?>>5 Stars</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="min_experience">Minimum Experience</label>
                    <select id="min_experience" name="min_experience" class="form-select">
                        <option value="0" <?= $minExperience === 0 ? 'selected' : '' ?>>Any Experience</option>
                        <option value="1" <?= $minExperience === 1 ? 'selected' : '' ?>>1+ Years</option>
                        <option value="3" <?= $minExperience === 3 ? 'selected' : '' ?>>3+ Years</option>
                        <option value="5" <?= $minExperience === 5 ? 'selected' : '' ?>>5+ Years</option>
                        <option value="10" <?= $minExperience === 10 ? 'selected' : '' ?>>10+ Years</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                    <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-outline">
                        <i class="fas fa-sync"></i> Reset
                    </a>
                </div>
            </form>
        </div>
        
        <!-- Teachers Grid -->
        <div class="teachers-grid">
            <?php if (!empty($teachers)): ?>
                <?php foreach ($teachers as $teacherData): ?>
                    <div class="teacher-card-wrapper">
                        <?php
                        // Check if student is subscribed to this teacher
                        $isSubscribed = in_array($teacherData['id'], $subscribedTeacherIds);
                        $teacher = $teacherData;
                        include '../components/teacher-card.php';
                        ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fas fa-search"></i>
                    </div>
                    <h2>No Teachers Found</h2>
                    <p>We couldn't find any teachers matching your criteria. Try adjusting your filters.</p>
                    <a href="<?= BASE_PATH ?>student/teachers.php" class="btn btn-primary">
                        Reset Filters
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <?php
            $baseUrl = BASE_PATH . 'student/teachers.php?';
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
    </div>
</div>

<style>
    .teachers-page {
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
    
    .teachers-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    @media (max-width: 768px) {
        .page-header {
            flex-direction: column;
            align-items: flex-start;
            gap: 1rem;
        }
    }
</style>

<?php include '../components/footer.php'; ?>