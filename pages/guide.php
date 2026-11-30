<?php
declare(strict_types=1);

$data  = require APP_ROOT . '/data/site.php';
$page  = 'guide';
$title = 'Local guide: wineries, antiques and dining';
$desc  = 'Wineries, tasting rooms, antique shows, and places to eat around Fayetteville and Round Top, Texas.';

require APP_ROOT . '/includes/header.php';
?>

<section class="hero short">
  <img src="https://images.unsplash.com/photo-1533105079780-92b9be482077?auto=format&fit=crop&w=1600&q=80"
       alt="Historic Texas town street">
  <div class="hero-veil"></div>
  <div class="hero-in">
    <p class="kicker">Around the property</p>
    <h1>A quiet home base, close to everything.</h1>
    <p class="hero-sub">Fayetteville's square, the Round Top fields, and Fayette County's tasting rooms — all within a short drive.</p>
  </div>
</section>

<?php foreach ($data['guide'] as $block): ?>
  <section class="band">
    <div class="band-head">
      <p class="kicker"><?= e($block['kicker']) ?></p>
      <h2><?= e($block['heading']) ?></h2>
    </div>
    <ol class="guide">
      <?php foreach ($block['items'] as [$name, $place, $blurb]): ?>
        <li>
          <h3><?= e($name) ?></h3>
          <p class="place"><?= e($place) ?></p>
          <p><?= e($blurb) ?></p>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>
<?php endforeach; ?>

<section class="band cta">
  <img class="cta-img" src="https://images.unsplash.com/photo-1506377247377-2a5b3b417ebb?auto=format&fit=crop&w=1400&q=80"
       alt="Texas vineyard rows at golden hour" loading="lazy">
  <div class="cta-in">
    <h2>Book the cottage</h2>
    <p>Spring and fall show weeks go first.</p>
    <a class="btn" href="<?= e(url('')) ?>#availability">Request your dates</a>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>