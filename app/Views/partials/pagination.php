<?php
/** @var int $page */
/** @var int $totalPages */
/** @var string $baseUrl */
if (($totalPages ?? 1) <= 1) {
    return;
}
$query = $_GET;
?>
<nav aria-label="Pagination" class="mt-3">
    <ul class="pagination pagination-sm justify-content-end mb-0">
        <?php for ($p = 1; $p <= $totalPages; $p++):
            $query['page'] = $p;
            $href = $baseUrl . '?' . http_build_query($query);
        ?>
            <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                <a class="page-link" href="<?= e($href) ?>"><?= $p ?></a>
            </li>
        <?php endfor; ?>
    </ul>
</nav>
