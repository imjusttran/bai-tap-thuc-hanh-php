<section class="card">
  <h1><?= e($mode === 'edit' ? 'Cập nhật đầu sách' : 'Thêm đầu sách mới') ?></h1>
  <p class="sub">Các trường có dấu (*) là bắt buộc. Dữ liệu được kiểm tra phía server trước khi lưu.</p>

  <?php if (isset($errors['form'])): ?>
    <div class="flash flash-err" role="alert"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="POST" action="<?= e($actionUrl) ?>" novalidate>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">

    <div class="grid-2">
      <div class="field">
        <label for="category_id">Thể loại *</label>
        <select id="category_id" name="category_id" class="<?= isset($errors['category_id']) ? 'bad' : '' ?>">
          <option value="">-- Chọn thể loại --</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= e($cat['id']) ?>" <?= (string)$cat['id'] === (string)$form['category_id'] ? 'selected' : '' ?>>
              <?= e($cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?><p class="err"><?= e($errors['category_id']) ?></p><?php endif; ?>
      </div>

      <div class="field">
        <label for="isbn">Mã ISBN *</label>
        <input type="text" id="isbn" name="isbn" maxlength="20" value="<?= e($form['isbn']) ?>" placeholder="978-604-001-999-1" class="<?= isset($errors['isbn']) ? 'bad' : '' ?>">
        <?php if (isset($errors['isbn'])): ?><p class="err"><?= e($errors['isbn']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid-2">
      <div class="field">
        <label for="title">Tên sách *</label>
        <input type="text" id="title" name="title" maxlength="200" value="<?= e($form['title']) ?>" class="<?= isset($errors['title']) ? 'bad' : '' ?>">
        <?php if (isset($errors['title'])): ?><p class="err"><?= e($errors['title']) ?></p><?php endif; ?>
      </div>

      <div class="field">
        <label for="author">Tác giả *</label>
        <input type="text" id="author" name="author" maxlength="150" value="<?= e($form['author']) ?>" class="<?= isset($errors['author']) ? 'bad' : '' ?>">
        <?php if (isset($errors['author'])): ?><p class="err"><?= e($errors['author']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid-2">
      <div class="field">
        <label for="publisher">Nhà xuất bản</label>
        <input type="text" id="publisher" name="publisher" maxlength="150" value="<?= e($form['publisher']) ?>" class="<?= isset($errors['publisher']) ? 'bad' : '' ?>">
        <?php if (isset($errors['publisher'])): ?><p class="err"><?= e($errors['publisher']) ?></p><?php endif; ?>
      </div>

      <div class="field">
        <label for="publish_year">Năm xuất bản</label>
        <input type="text" id="publish_year" name="publish_year" maxlength="4" value="<?= e($form['publish_year']) ?>" placeholder="2026" class="<?= isset($errors['publish_year']) ? 'bad' : '' ?>">
        <?php if (isset($errors['publish_year'])): ?><p class="err"><?= e($errors['publish_year']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="grid-2">
      <div class="field">
        <label for="total_copies">Tổng số bản in *</label>
        <input type="text" id="total_copies" name="total_copies" value="<?= e($form['total_copies']) ?>" class="<?= isset($errors['total_copies']) ? 'bad' : '' ?>">
        <?php if (isset($errors['total_copies'])): ?><p class="err"><?= e($errors['total_copies']) ?></p><?php endif; ?>
      </div>

      <div class="field">
        <label for="available_copies">Số bản khả dụng *</label>
        <input type="text" id="available_copies" name="available_copies" value="<?= e($form['available_copies']) ?>" class="<?= isset($errors['available_copies']) ? 'bad' : '' ?>">
        <?php if (isset($errors['available_copies'])): ?><p class="err"><?= e($errors['available_copies']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="field">
      <label for="shelf_location">Vị trí kệ</label>
      <input type="text" id="shelf_location" name="shelf_location" maxlength="50" value="<?= e($form['shelf_location']) ?>" placeholder="Kệ A1-08" class="<?= isset($errors['shelf_location']) ? 'bad' : '' ?>">
      <?php if (isset($errors['shelf_location'])): ?><p class="err"><?= e($errors['shelf_location']) ?></p><?php endif; ?>
    </div>

    <div class="field">
      <label for="description">Mô tả</label>
      <textarea id="description" name="description" maxlength="2000" class="<?= isset($errors['description']) ? 'bad' : '' ?>"><?= e($form['description']) ?></textarea>
      <?php if (isset($errors['description'])): ?><p class="err"><?= e($errors['description']) ?></p><?php endif; ?>
    </div>

    <div class="actions">
      <button class="btn btn-primary" type="submit"><?= e($submitText) ?></button>
      <a class="btn" href="index.php?action=list">Hủy</a>
    </div>
  </form>
</section>
