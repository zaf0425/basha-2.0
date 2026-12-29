<link rel="stylesheet" href="assets/features.css">
<?php if(!empty($_SESSION['feature_flash'])): $flash=$_SESSION['feature_flash'];unset($_SESSION['feature_flash']); ?>
<div class="container flash <?=h($flash['type'])?>" role="status"><?=h($flash['message'])?></div>
<?php endif; ?>
