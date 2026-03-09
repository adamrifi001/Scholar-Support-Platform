<?php
/**

 * 
 * @param int $currentPage 
 * @param int $totalPages 
 * @param string $baseUrl 
 */

$currentPage = $currentPage ?? 1;
$totalPages = $totalPages ?? 1;
$baseUrl = $baseUrl ?? '?page=';
?>

<div class="pagination">
    <?php if ($totalPages > 1): ?>
        <ul class="pagination-list">
            <?php if ($currentPage > 1): ?>
                <li>
                    <a href="<?= $baseUrl . ($currentPage - 1) ?>" class="pagination-link" aria-label="Previous page">
                        <i class="fas fa-chevron-left"></i> Previous
                    </a>
                </li>
            <?php endif; ?>
            
            <?php
            $startPage = max(1, $currentPage - 2);
            $endPage = min($totalPages, $currentPage + 2);
            
            if ($endPage - $startPage + 1 < 5) {
                if ($startPage === 1) {
                    $endPage = min($totalPages, $startPage + 4);
                } elseif ($endPage === $totalPages) {
                    $startPage = max(1, $endPage - 4);
                }
            }
            ?>
            
            <?php if ($startPage > 1): ?>
                <li>
                    <a href="<?= $baseUrl ?>1" class="pagination-link">1</a>
                </li>
                <?php if ($startPage > 2): ?>
                    <li class="pagination-ellipsis">&hellip;</li>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                <li>
                    <a href="<?= $baseUrl . $i ?>" class="pagination-link <?= $i === $currentPage ? 'active' : '' ?>">
                        <?= $i ?>
                    </a>
                </li>
            <?php endfor; ?>
            
            <?php if ($endPage < $totalPages): ?>
                <?php if ($endPage < $totalPages - 1): ?>
                    <li class="pagination-ellipsis">&hellip;</li>
                <?php endif; ?>
                <li>
                    <a href="<?= $baseUrl . $totalPages ?>" class="pagination-link"><?= $totalPages ?></a>
                </li>
            <?php endif; ?>
            
            <?php if ($currentPage < $totalPages): ?>
                <li>
                    <a href="<?= $baseUrl . ($currentPage + 1) ?>" class="pagination-link" aria-label="Next page">
                        Next <i class="fas fa-chevron-right"></i>
                    </a>
                </li>
            <?php endif; ?>
        </ul>
    <?php endif; ?>
</div>