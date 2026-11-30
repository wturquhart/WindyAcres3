<?php
declare(strict_types=1);

$site   = $GLOBALS['config']['site'];
$data   = require APP_ROOT . '/data/site.php';
$page   = 'home';
$title  = 'Rustic country cottages near Round Top';
$desc   = 'Vintage-decorated cottages on quiet farm ground in Fayetteville, Texas, minutes from the Round Top Antique Show.';

$state  = flash_pull('reserve');
$errors = $state['errors'] ?? [];
$old    = $state['old'] ?? [];
$val    = static fn (string $k): string => e($old[$k] ?? '');
$err    = static fn (string $k): string => isset($errors[$k]) ? ' <i class="err">' . e($errors[$k]) . '</i>' : '';

require APP_ROOT . '/includes/header.php';
?>

<section class="hero">
  <img src="https://images.unsplash.com/photo-1500382017468-9049fed747ef?auto=format&fit=crop&w=1600&q=80&brightness=1.1"
       alt="Open pasture and farm grounds at dusk" fetchpriority="high">
  <div class="hero-veil"></div>
  <div class="hero-in">
    <p class="kicker"><?= e($site['city']) ?>, Texas · <?= e($site['street']) ?></p>
    <h1>Rustic country comfort, minutes from Round Top.</h1>
    <p class="hero-sub">Vintage-decorated cottages on quiet farm ground. Wake to pasture cows and the low hum of the apiary.</p>
    <div class="hero-row">
      <a class="btn" href="#availability">Check availability</a>
      <a class="btn btn-ghost" href="<?= e(url('guide')) ?>">See the local guide</a>
    </div>
  </div>
</section>

<section class="band intro">
  <p class="lead">Tucked away along Roznov Road, Windy Acres is a peaceful retreat built for shoppers, collectors, and vendors working the twice-yearly Round Top Antique Show — one of the largest in Texas.</p>
  <div class="intro-cols">
    <p>A few miles from historic Fayetteville and the antique corridor, the property trades traffic for gravel, shade trees, and porch chairs. Come back from a long day of hunting with something cold and nowhere to be.</p>
    <p>Every cottage is decorated with vintage finds, kept cool and clean, and parked right outside your door. Ours is a working apiary — so mind the bees, and take home a jar of honey while you're at it.</p>
  </div>
  <dl class="facts">
    <div><dt>Check-in</dt><dd><?= e($site['checkin']) ?></dd></div>
    <div><dt>Check-out</dt><dd><?= e($site['checkout']) ?></dd></div>
    <div><dt>Deposit</dt><dd><?= e($site['deposit']) ?></dd></div>
    <div><dt>Trailers</dt><dd>Welcome on property</dd></div>
  </dl>
</section>

<section class="band">
  <div class="band-head">
    <p class="kicker">The property</p>
    <h2>Four good reasons to slow down</h2>
  </div>
  <div class="gallery">
    <?php foreach ($data['gallery'] as $img): ?>
      <figure class="g<?= $img['tall'] ? ' tall' : '' ?>" tabindex="0" role="button"
              aria-label="View larger: <?= e($img['caption']) ?>">
        <img src="<?= e($img['src']) ?>" alt="<?= e($img['alt']) ?>" loading="lazy" decoding="async">
        <figcaption><span><?= e($img['caption']) ?></span></figcaption>
      </figure>
    <?php endforeach; ?>
  </div>
  <div class="lightbox" hidden>
    <button class="lb-close" aria-label="Close">&times;</button>
    <img alt="">
    <p></p>
  </div>
</section>

<section class="band split">
  <div class="col">
    <h3 class="col-h">In the cottage</h3>
    <ul class="ledger">
      <?php foreach ($data['amenities'] as [$label, $detail]): ?>
        <li><span><?= e($label) ?></span><em><?= e($detail) ?></em></li>
      <?php endforeach; ?>
    </ul>
  </div>
  <div class="col">
    <h3 class="col-h">House rules</h3>
    <ul class="ledger">
      <?php foreach ($data['rules'] as [$label, $detail]): ?>
        <li><span><?= e($label) ?></span><em><?= e($detail) ?></em></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="band book" id="availability">
  <div class="book-head">
    <p class="kicker">Availability</p>
    <h2>Ask about your dates</h2>
    <p class="book-sub">Show weeks book out first. Send the form and we'll answer with what's open.</p>
  </div>

  <?php if (!empty($errors['_'])): ?>
    <p class="alert" role="alert"><?= e($errors['_']) ?></p>
  <?php endif; ?>

  <form class="form" id="form" method="post" action="<?= e(url('api/contact.php')) ?>" novalidate>
    <?= csrf_field() ?>
    <input type="hidden" name="form" value="reserve">
    <input type="hidden" name="ts" value="<?= time() ?>">

    <div class="f-row">
      <label class="field">
        <span>Full name</span>
        <input type="text" name="name" autocomplete="name" required value="<?= $val('name') ?>">
        <?= $err('name') ?>
      </label>
      <label class="field">
        <span>Email or phone</span>
        <input type="text" name="contact" autocomplete="email" required value="<?= $val('contact') ?>">
        <?= $err('contact') ?>
      </label>
    </div>

    <label class="field">
      <span>Requested dates</span>
      <input type="text" name="dates" placeholder="e.g. Oct 14 – 18, antique show week" required value="<?= $val('dates') ?>">
      <?= $err('dates') ?>
    </label>

    <label class="field">
      <span>Bringing a vendor or cargo trailer?</span>
      <select name="trailer">
        <option value="no"<?= ($old['trailer'] ?? '') === 'no' ? ' selected' : '' ?>>No</option>
        <option value="yes"<?= ($old['trailer'] ?? '') === 'yes' ? ' selected' : '' ?>>Yes — cargo or hauling trailer</option>
      </select>
    </label>

    <label class="field">
      <span>Anything else? <em>(optional)</em></span>
      <textarea name="notes" rows="3" placeholder="Number of guests, arrival time, questions"><?= $val('notes') ?></textarea>
    </label>

    <div class="hp" aria-hidden="true">
      <label>Leave this field empty <input type="text" name="honey" tabindex="-1" autocomplete="off"></label>
    </div>

    <div class="f-foot">
      <button class="btn" type="submit">Submit request</button>
      <p class="f-note">Goes straight to <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a>. No deposit due until approved.</p>
    </div>
  </form>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>