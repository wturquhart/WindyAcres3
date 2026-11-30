<?php
declare(strict_types=1);

$site   = $GLOBALS['config']['site'];
$page   = 'contact';
$title  = 'Contact';
$desc   = 'Send Windy Acres a message, or find the address, email, and check-in details.';

$state  = flash_pull('contact');
$errors = $state['errors'] ?? [];
$old    = $state['old'] ?? [];
$val    = static fn (string $k): string => e($old[$k] ?? '');
$err    = static fn (string $k): string => isset($errors[$k]) ? ' <i class="err">' . e($errors[$k]) . '</i>' : '';

require APP_ROOT . '/includes/header.php';
?>

<section class="band contact-band">
  <div class="band-head">
    <p class="kicker">Contact</p>
    <h2>Send a note</h2>
    <p class="book-sub">Questions about the property, the bees, or the drive in — write us. For specific dates, the <a href="<?= e(url('')) ?>#availability">availability form</a> is faster.</p>
  </div>

  <?php if (!empty($errors['_'])): ?>
    <p class="alert" role="alert"><?= e($errors['_']) ?></p>
  <?php endif; ?>

  <div class="contact-grid">
    <form class="form" id="form" method="post" action="<?= e(url('api/contact.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="form" value="contact">
      <input type="hidden" name="ts" value="<?= time() ?>">

      <label class="field">
        <span>Full name</span>
        <input type="text" name="name" autocomplete="name" required value="<?= $val('name') ?>">
        <?= $err('name') ?>
      </label>
      <label class="field">
        <span>Email address</span>
        <input type="email" name="email" autocomplete="email" required value="<?= $val('email') ?>">
        <?= $err('email') ?>
      </label>
      <label class="field">
        <span>Phone <em>(optional)</em></span>
        <input type="tel" name="phone" autocomplete="tel" value="<?= $val('phone') ?>">
        <?= $err('phone') ?>
      </label>
      <label class="field">
        <span>Message</span>
        <textarea name="message" rows="5" required><?= $val('message') ?></textarea>
        <?= $err('message') ?>
      </label>

      <div class="hp" aria-hidden="true">
        <label>Leave this field empty <input type="text" name="honey" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="f-foot">
        <button class="btn" type="submit">Send message</button>
      </div>
    </form>

    <aside class="info">
      <h3>Property &amp; info</h3>
      <dl>
        <div><dt>Address</dt><dd><?= e($site['street']) ?><br><?= e($site['city']) ?>, <?= e($site['state']) ?> <?= e($site['zip']) ?></dd></div>
        <div><dt>Email</dt><dd><a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></dd></div>
        <div><dt>Check-in / out</dt><dd><?= e($site['checkin']) ?> / <?= e($site['checkout']) ?></dd></div>
        <div><dt>Reservations</dt><dd>Use the <a href="<?= e(url('')) ?>#availability">availability form</a> for dates and trailer parking.</dd></div>
      </dl>
      <p class="info-note">No smoking inside the cottages. Dogs by arrangement.</p>
    </aside>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>