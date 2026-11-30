<?php
declare(strict_types=1);

$site   = $GLOBALS['config']['site'];
$page   = 'reserve';
$title  = 'Book online';
$desc   = 'Reserve your Windy Acres cottage online with instant request confirmation.';

$state  = flash_pull('booking');
$errors = $state['errors'] ?? [];
$old    = $state['old'] ?? [];
$guests = isset($old['guests']) && is_string($old['guests']) ? trim($old['guests']) : '2';
$val    = static fn (string $k): string => e($old[$k] ?? '');
$err    = static fn (string $k): string => isset($errors[$k]) ? ' <i class="err">' . e($errors[$k]) . '</i>' : '';

require APP_ROOT . '/includes/header.php';
?>

<section class="band contact-band">
  <div class="band-head">
    <p class="kicker">Reservations</p>
    <h2>Book your stay online</h2>
    <p class="book-sub">Send your stay details any time. We hold dates in the order received and confirm by email.</p>
  </div>

  <?php if (!empty($errors['_'])): ?>
    <p class="alert" role="alert"><?= e($errors['_']) ?></p>
  <?php endif; ?>

  <div class="contact-grid">
    <form class="form" id="form" method="post" action="<?= e(url('api/reservations.php')) ?>" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="ts" value="<?= time() ?>">

      <div class="f-row">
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
      </div>

      <div class="f-row">
        <label class="field">
          <span>Phone number</span>
          <input type="tel" name="phone" autocomplete="tel" required value="<?= $val('phone') ?>">
          <?= $err('phone') ?>
        </label>
        <label class="field">
          <span>Number of guests</span>
          <input type="number" name="guests" min="1" max="8" required value="<?= e($guests) ?>">
          <?= $err('guests') ?>
        </label>
      </div>

      <div class="f-row">
        <label class="field">
          <span>Arrival date</span>
          <input type="date" name="arrival" required value="<?= $val('arrival') ?>">
          <?= $err('arrival') ?>
        </label>
        <label class="field">
          <span>Departure date</span>
          <input type="date" name="departure" required value="<?= $val('departure') ?>">
          <?= $err('departure') ?>
        </label>
      </div>

      <label class="field">
        <span>Cottage preference</span>
        <?php $cottage = $old['cottage'] ?? 'any'; ?>
        <select name="cottage">
          <option value="any"<?= $cottage === 'any' ? ' selected' : '' ?>>Any available cottage</option>
          <option value="sunrise"<?= $cottage === 'sunrise' ? ' selected' : '' ?>>Sunrise Cottage</option>
          <option value="mesquite"<?= $cottage === 'mesquite' ? ' selected' : '' ?>>Mesquite Cottage</option>
          <option value="porchlight"<?= $cottage === 'porchlight' ? ' selected' : '' ?>>Porchlight Cottage</option>
          <option value="apiary"<?= $cottage === 'apiary' ? ' selected' : '' ?>>Apiary Cottage</option>
        </select>
      </label>

      <label class="field">
        <span>Special requests <em>(optional)</em></span>
        <textarea name="notes" rows="4" placeholder="Arrival time, accessibility needs, trailer parking questions"><?= $val('notes') ?></textarea>
        <?= $err('notes') ?>
      </label>

      <div class="hp" aria-hidden="true">
        <label>Leave this field empty <input type="text" name="honey" tabindex="-1" autocomplete="off"></label>
      </div>

      <div class="f-foot">
        <button class="btn" type="submit">Book online</button>
        <p class="f-note">We email confirmation details to you after review. No payment is collected on this form.</p>
      </div>
    </form>

    <aside class="info">
      <h3>Before you book</h3>
      <dl>
        <div><dt>Check-in</dt><dd><?= e($site['checkin']) ?></dd></div>
        <div><dt>Check-out</dt><dd><?= e($site['checkout']) ?></dd></div>
        <div><dt>Deposit</dt><dd><?= e($site['deposit']) ?>, arranged after confirmation.</dd></div>
        <div><dt>Response time</dt><dd>Usually same day, during daylight hours.</dd></div>
      </dl>
      <p class="info-note">Need a quick answer before travel day? Email <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a>.</p>
    </aside>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>
