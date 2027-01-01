<section class="card">
  <h1><?= e($book['title']) ?></h1>
  <p class="sub">Mã ISBN: <code><?= e($book['isbn']) ?></code></p>

  <dl class="dl">
    <dt>Thể loại</dt><dd><?= e($book['category_name']) ?></dd>
    <dt>Tác giả</dt><dd><?= e($book['author']) ?></dd>
    <dt>Nhà xuất bản</dt><dd><?= e($book['publisher'] ?: '—') ?></dd>
    <dt>Năm xuất bản</dt><dd><?= e($book['publish_year'] ?: '—') ?></dd>
    <dt>Số lượng</dt><dd><?= e($book['available_copies']) ?> khả dụng / <?= e($book['total_copies']) ?> tổng bản in</dd>
    <dt>Vị trí kệ</dt><dd><?= e($book['shelf_location'] ?: '—') ?></dd>
    <dt>Mô tả</dt><dd><?= e($book['description'] ?: 'Chưa có mô tả.') ?></dd>
  </dl>

  <div class="actions">
    <a class="btn btn-primary" href="index.php?action=edit&amp;id=<?= e($book['id']) ?>">Sửa sách</a>
    <form method="POST" action="index.php?action=delete" data-confirm="Bạn chắc chắn muốn xóa đầu sách này?">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="id" value="<?= e($book['id']) ?>">
      <button class="btn btn-danger" type="submit">Xóa sách</button>
    </form>
    <a class="btn" href="index.php?action=list">Quay lại danh sách</a>
  </div>
</section>
