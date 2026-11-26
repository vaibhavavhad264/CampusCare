<?php
require_once 'includes/auth.php';
require_admin();

$q = trim($_GET['q'] ?? '');
$status = trim($_GET['status'] ?? '');
$category = trim($_GET['category'] ?? '');
$priority = trim($_GET['priority'] ?? '');
$sort = trim($_GET['sort'] ?? 'newest');

$sql = 'SELECT c.*, u.name, u.email, s.name AS staff_name, s.department AS staff_department, a.asset_tag
        FROM complaints c
        JOIN users u ON u.id = c.user_id
        LEFT JOIN users s ON s.id = c.assigned_staff_id
        LEFT JOIN assets a ON a.id = c.asset_id
        WHERE 1=1';
$args = [];

if ($q !== '') {
    $sql .= ' AND (c.description LIKE ? OR c.location LIKE ? OR c.category LIKE ? OR u.name LIKE ? OR s.name LIKE ? OR a.asset_tag LIKE ?)';
    $like = "%$q%";
    $args = array_merge($args, [$like, $like, $like, $like, $like, $like]);
}
if ($status !== '') {
    $sql .= ' AND c.status = ?';
    $args[] = $status;
}
if ($category !== '') {
    $sql .= ' AND c.category = ?';
    $args[] = $category;
}
if ($priority !== '') {
    $sql .= ' AND c.priority = ?';
    $args[] = $priority;
}

if ($sort === 'priority') {
    $sql .= " ORDER BY FIELD(c.priority, 'Critical', 'High', 'Medium', 'Low'), c.created_at DESC";
} elseif ($sort === 'oldest') {
    $sql .= ' ORDER BY c.created_at ASC';
} else {
    $sql .= ' ORDER BY c.created_at DESC';
}

$st = $pdo->prepare($sql);
$st->execute($args);
$rows = $st->fetchAll();

$page_title = 'Manage Complaints';
include 'includes/header.php';
?>
<div class="page-head compact">
  <div>
    <div class="eyebrow">OPERATIONS</div>
    <h1>Manage complaints</h1>
    <p class="muted">Search, prioritize, assign staff, and update campus reports.</p>
  </div>
</div>

<form class="filters filters-wrap" method="get">
  <div class="search-wrap">
    <span>⌕</span>
    <input name="q" value="<?= e($q) ?>" placeholder="Search complaints, students, staff, locations...">
  </div>
  <select name="status">
    <option value="">All statuses</option>
    <?php foreach (['Pending', 'Assigned', 'In Progress', 'Resolved'] as $s): ?>
      <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="priority">
    <option value="">All priorities</option>
    <?php foreach (['Critical', 'High', 'Medium', 'Low'] as $p): ?>
      <option value="<?= e($p) ?>" <?= $priority === $p ? 'selected' : '' ?>><?= e($p) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="category">
    <option value="">All categories</option>
    <?php foreach (['Electrical', 'Plumbing', 'Internet', 'Furniture', 'Cleaning', 'Other'] as $cat): ?>
      <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="sort">
    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest first</option>
    <option value="priority" <?= $sort === 'priority' ? 'selected' : '' ?>>Priority (Critical first)</option>
    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>>Oldest first</option>
  </select>
  <button class="btn btn-secondary" type="submit">Filter</button>
  <?php if ($q !== '' || $status !== '' || $category !== '' || $priority !== '' || $sort !== 'newest'): ?>
    <a class="btn btn-ghost" href="manage_complaints.php">Clear</a>
  <?php endif; ?>
</form>

<div class="results-label"><?= count($rows) ?> complaint<?= count($rows) === 1 ? '' : 's' ?></div>

<div class="table-card">
  <div class="data-table complaints-table">
    <div class="tr th">
      <span>Complaint</span>
      <span>Student</span>
      <span>Assigned Staff</span>
      <span>Priority</span>
      <span>Status</span>
      <span>Updated</span>
    </div>
    <?php foreach ($rows as $c): ?>
      <?php $assignedDisplay = $c['staff_name'] ?: ($c['assigned_to'] ?: 'Unassigned'); ?>
      <a class="tr" href="complaint.php?id=<?= (int)$c['id'] ?>">
        <span>
          <b>#<?= e($c['id']) ?></b>
          <small><?= e($c['category']) ?> · <?= e(mb_strimwidth($c['description'], 0, 42, '…')) ?></small>
        </span>
        <span>
          <b><?= e($c['name']) ?></b>
          <small><?= e($c['location']) ?></small>
        </span>
        <span>
          <b><?= e($assignedDisplay) ?></b>
          <?php if (!empty($c['staff_department'])): ?>
            <small><?= e($c['staff_department']) ?></small>
          <?php elseif (!empty($c['asset_tag'])): ?>
            <small>Asset: <?= e($c['asset_tag']) ?></small>
          <?php endif; ?>
        </span>
        <span><?= priority_badge($c['priority']) ?></span>
        <span>
          <div class="badge-group">
            <?= status_badge($c['status']) ?>
            <?php if (!empty($c['verified_at'])): ?>
              <span class="status verified">Verified</span>
            <?php endif; ?>
          </div>
        </span>
        <span><?= e(date('d M Y', strtotime($c['updated_at']))) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!$rows): ?>
  <div class="empty-state small">
    <div class="empty-icon">⌕</div>
    <h3>No complaints found</h3>
    <p>Adjust your filters and try again.</p>
  </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
