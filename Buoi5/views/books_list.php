<section class="card">
  <h1>Danh sách đầu sách</h1>
  <p class="sub">Tìm thấy <strong><?= e($totalRows) ?></strong> đầu sách (trang <?= e($page) ?>/<?= e($totalPages) ?>) — dữ liệu từ bảng <code>books</code> (PDO Prepared Statement).</p>

  <form class="toolbar" method="GET" action="index.php">
    <input type="hidden" name="action" value="list">
    <input type="text" name="q" value="<?= e($keyword) ?>" placeholder="Tìm theo tên sách, tác giả hoặc ISBN...">
    <select name="category_id">
      <option value="0">-- Tất cả thể loại --</option>
      <?php foreach ($categories as $cat): ?>
        <option value="<?= e($cat['id']) ?>" <?= (int)$cat['id'] === $categoryId ? 'selected' : '' ?>>
          <?= e($cat['name']) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button class="btn btn-primary" type="submit">Tìm kiếm</button>
    <?php if ($keyword !== '' || $categoryId > 0): ?>
      <a class="btn" href="index.php?action=list">Xóa lọc</a>
    <?php endif; ?>
  </form>

  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>ISBN</th>
          <th>Tên sách</th>
          <th>Tác giả</th>
          <th>Thể loại</th>
          <th class="num">Khả dụng</th>
          <th>Thao tác</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!$books): ?>
          <tr><td colspan="6">Không có đầu sách nào phù hợp.</td></tr>
        <?php else: ?>
          <?php foreach ($books as $b): ?>
            <tr>
              <td><code><?= e($b['isbn']) ?></code></td>
              <td><a href="index.php?action=detail&amp;id=<?= e($b['id']) ?>"><strong><?= e($b['title']) ?></strong></a></td>
              <td><?= e($b['author']) ?></td>
              <td><?= e($b['category_name']) ?></td>
              <td class="num">
                <span class="badge <?= (int)$b['available_copies'] > 0 ? 'badge-ok' : 'badge-empty' ?>">
                  <?= e($b['available_copies']) ?>/<?= e($b['total_copies']) ?>
                </span>
              </td>
              <td>
                <div class="actions">
                  <a class="btn" href="index.php?action=detail&amp;id=<?= e($b['id']) ?>">Chi tiết</a>
                  <a class="btn" href="index.php?action=edit&amp;id=<?= e($b['id']) ?>">Sửa</a>
                  <form method="POST" action="index.php?action=delete" data-confirm="Bạn chắc chắn muốn xóa đầu sách này?">
                    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                    <input type="hidden" name="id" value="<?= e($b['id']) ?>">
                    <button class="btn btn-danger" type="submit">Xóa</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($totalPages > 1): ?>
    <nav class="pager" aria-label="Phân trang">
      <span>Tổng cộng <?= e($totalRows) ?> đầu sách</span>
      <div class="pager-links">
        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
          <?php if ($p === $page): ?>
            <span class="active"><?= e($p) ?></span>
          <?php else: ?>
            <a href="index.php?<?= e(http_build_query(['action' => 'list', 'q' => $keyword, 'category_id' => $categoryId, 'page' => $p])) ?>"><?= e($p) ?></a>
          <?php endif; ?>
        <?php endfor; ?>
      </div>
    </nav>
  <?php endif; ?>
</section>
