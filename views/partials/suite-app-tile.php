<div class="iw-suite-tile" data-app="<?= e($key) ?>" data-default="<?= $favorite?'1':'0' ?>">
 <a href="<?= e($href) ?>" class="iw-suite-link">
  <span class="iw-suite-glyph" style="--iw-suite-color:<?= e($color) ?>"><svg viewBox="0 0 24 24" width="29" height="29" fill="none" stroke="<?= isset($iwProductArt[$key])?'none':'currentColor' ?>" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $iwProductArt[$key]??$iwSuiteIcons[$icon] ?></svg></span>
  <span class="iw-suite-label"><?= e($label) ?></span>
 </a>
 <button type="button" class="iw-suite-pin" aria-label="<?= e(($favorite?'Remove ':'Add ').$label.($favorite?' from favorites':' to favorites')) ?>" aria-pressed="<?= $favorite?'true':'false' ?>" hidden><i class="bi <?= $favorite?'bi-star-fill':'bi-star' ?>" aria-hidden="true"></i></button>
</div>
