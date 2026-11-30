<?php
declare(strict_types=1);

$page  = '404';
$title = 'Page not found';
$desc  = 'That page is not here.';

require APP_ROOT . '/includes/header.php';
?>

<section class="band thanks">
  <p class="kicker">404</p>
  <h1>Nothing at this address.</h1>
  <p class="lead">The page may have moved, or the link was mistyped. The cottages are still where we left them.</p>
  <div class="hero-row">
    <a class="btn" href="<?= e(url('')) ?>">Back to the property</a>
    <a class="btn btn-ghost" href="<?= e(url('contact')) ?>">Contact us</a>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>