<?php
declare(strict_types=1);

$page  = 'thanks';
$title = 'Thank you';
$desc  = 'Your message reached Windy Acres.';
$kind  = flash_pull('thanks')['kind'] ?? 'contact';

require APP_ROOT . '/includes/header.php';
?>

<section class="band thanks">
  <p class="kicker">Sent</p>
  <h1>
    <?= $kind === 'booking'
      ? 'Booking request received.'
      : ($kind === 'reserve' ? 'Request received.' : 'Message received.') ?>
  </h1>
  <p class="lead">
    <?= $kind === 'booking'
      ? 'Thanks for booking online. We\'ll confirm availability by email, usually within a day.'
      : ($kind === 'reserve'
        ? 'We\'ll come back with availability, usually within a day. Nothing is due until your dates are approved.'
        : 'Thanks for writing — we read everything that comes in and reply as soon as we\'re out of the barn.') ?>
  </p>
  <div class="hero-row">
    <a class="btn" href="<?= e($kind === 'booking' ? url('reserve') : url('')) ?>">
      <?= $kind === 'booking' ? 'Book another stay' : 'Back to the property' ?>
    </a>
    <a class="btn btn-ghost" href="<?= e(url('guide')) ?>">Read the local guide</a>
  </div>
</section>

<?php require APP_ROOT . '/includes/footer.php'; ?>