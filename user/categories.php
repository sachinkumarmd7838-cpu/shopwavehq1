<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/layout.php';

$pdo = Database::pdo();

$q = get_string('q', 200);
$where = ['c.is_active = 1'];
$params = [];

if ($q !== '') {
    $where[] = 'c.name LIKE ?';
    $params[] = '%' . $q . '%';
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$stmt = $pdo->prepare(
    "SELECT c.id, c.name, c.slug,
            (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.is_active = 1) AS products_count
     FROM categories c
     {$whereSql}
     ORDER BY c.name ASC"
);
$stmt->execute($params);
$categories = $stmt->fetchAll();

user_header('Categories');
?>

<div class="d-flex align-items-center justify-content-between mb-3">
  <div>
    <h1 class="h4 mb-1">Categories</h1>
    <div class="text-muted">Browse products by category.</div>
  </div>
  <div class="text-muted"><?php echo e((string)count($categories)); ?> categories</div>
</div>

<div class="card shadow-sm mb-4">
  <div class="card-body">
    <form method="get" action="categories.php" class="row g-2 align-items-end">
      <div class="col-md-6">
        <label class="form-label">Search Categories</label>
        <input class="form-control" name="q" value="<?php echo e($q); ?>" placeholder="Search categories...">
      </div>
      <div class="col-md-3">
        <button class="btn btn-dark w-100" type="submit">Search</button>
      </div>
      <div class="col-md-3">
        <a class="btn btn-outline-secondary w-100" href="categories.php">Reset</a>
      </div>
    </form>
  </div>
</div>

<div class="row g-3">
  <?php foreach ($categories as $c): ?>
    <div class="col-12 col-md-6 col-lg-4">
      <a class="text-decoration-none" href="category.php?slug=<?php echo e(urlencode((string)$c['slug'])); ?>">
        <div class="card shadow-sm h-100" style="border-radius:16px;">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between">
              <div class="fw-semibold text-dark"><?php echo e((string)$c['name']); ?></div>
              <span class="badge text-bg-light border"><?php echo e((string)$c['products_count']); ?> items</span>
            </div>
            <div class="text-muted small mt-2">View products</div>
          </div>
        </div>
      </a>
    </div>
  <?php endforeach; ?>

  <?php if (empty($categories)): ?>
    <div class="col-12">
      <div class="alert alert-info">No categories found.</div>
    </div>
  <?php endif; ?>
</div>

<?php
user_footer();
