<?php
declare(strict_types=1);
/** @var string $page */
/** @var string $title */
/** @var string $desc */
$site = $GLOBALS['config']['site'];
$nav = [
    'home'    => 'The property',
    'guide'   => 'Local guide',
    'reserve' => 'Book online',
    'contact' => 'Contact',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · <?= e($site['name']) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e(url($page === 'home' ? '' : $page)) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:type" content="website">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Karla:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<a class="skip" href="#main">Skip to content</a>

<header class="topbar">
  <a class="brand" href="<?= e(url('')) ?>">
    <span class="brand-mark" aria-hidden="true">WA</span>
    <span class="brand-txt">
      <strong><?= e($site['short']) ?></strong>
      <em><?= e($site['tagline']) ?></em>
    </span>
  </a>

  <nav class="nav" aria-label="Primary">
    <?php foreach ($nav as $slug => $label): ?>
      <a href="<?= e(url($slug === 'home' ? '' : $slug)) ?>"<?= $page === $slug ? ' class="on" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>

  <a class="btn btn-sm nav-cta" href="<?= e(url('reserve')) ?>">Book online</a>

  <button class="burger" aria-expanded="false" aria-controls="mobile-nav" aria-label="Menu">
    <span></span><span></span>
  </button>
</header>

<div class="mobile-nav" id="mobile-nav" hidden>
  <?php foreach ($nav as $slug => $label): ?>
    <a href="<?= e(url($slug === 'home' ? '' : $slug)) ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
  <a href="<?= e(url('reserve')) ?>" class="mn-cta">Book online</a>
</div>

<main id="main" class="site">