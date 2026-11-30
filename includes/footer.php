<?php declare(strict_types=1); $site = $GLOBALS['config']['site']; ?>
</main>

<footer class="foot">
  <p class="foot-brand"><?= e($site['name']) ?></p>
  <p><?= e($site['street']) ?>, <?= e($site['city']) ?>, <?= e($site['state']) ?> ·
     <a href="mailto:<?= e($site['email']) ?>"><?= e($site['email']) ?></a></p>
  <p class="foot-fine">Quiet country setting, honeybee apiary, vintage cottages.
     &copy; <?= e((string) $site['year_built']) ?> <?= e($site['name']) ?></p>
</footer>

<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>