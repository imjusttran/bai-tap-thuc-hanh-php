<section class="card">
  <h1><?= e($title ?? 'Không tìm thấy') ?></h1>
  <p class="sub"><?= e($message ?? 'Nội dung yêu cầu không tồn tại.') ?></p>
  <a class="btn btn-primary" href="index.php?action=list">Về danh sách sách</a>
</section>
