<?php
/**
 * Section « Actualités » (refonte 12/2026)
 * Variables facultatives avant l'include :
 *   $gr_actu_mode  = 'home' (accueil : 1 article à la une + 4 en liste)
 *                  | 'page' (actualites.php : à la une + toutes les cartes filtrables)
 */
require_once __DIR__ . '/actualites-lib.php';

$gr_actu_mode = $gr_actu_mode ?? 'home';
$gr_items = gr_actu_all();
$gr_shown = $gr_actu_mode === 'home' ? array_slice($gr_items, 0, 5) : $gr_items;
$gr_feat = $gr_shown[0] ?? null;
$gr_rest = array_slice($gr_shown, 1);
$gr_counts = ['article' => 0, 'video' => 0];
foreach ($gr_items as $it) $gr_counts[$it['type']]++;

if (!function_exists('gr_actu_media')) {
    function gr_actu_media(array $it, string $class = ''): string
    {
        if (!$it['cover']) {
            return '<span class="gr-media gr-media--empty ' . $class . '"><img src="assets/img/logo-GR-sarl-white.png" alt=""></span>';
        }
        $play = $it['type'] === 'video' ? '<span class="gr-play" aria-hidden="true"><i class="bi bi-play-fill"></i></span>' : '';
        $count = ($it['type'] === 'article' && count($it['images']) > 1)
            ? '<span class="gr-count"><i class="bi bi-images"></i> ' . count($it['images']) . '</span>' : '';
        return '<span class="gr-media ' . $class . '"><img src="' . gr_e($it['cover']) . '" alt="" loading="lazy">' . $play . $count . '</span>';
    }
}
?>
<section id="actualites" class="gr-news section<?= $gr_actu_mode === 'page' ? ' gr-news--page' : '' ?>">
  <div class="container">

    <div class="gr-news__head">
      <div>
        <?php if ($gr_actu_mode === 'page'): ?>
          <h1 class="gr-title">Actualités</h1>
        <?php else: ?>
          <h2 class="gr-title">Actualités</h2>
        <?php endif; ?>
        <p class="gr-sub">Nos chantiers, nos réalisations et nos vidéos, au fil des jours.</p>
      </div>
      <?php if ($gr_actu_mode === 'home'): ?>
        <a href="actualites.php" class="gr-link-more">Toutes les actualités <i class="bi bi-arrow-right"></i></a>
      <?php endif; ?>
    </div>

    <?php if (!$gr_feat): ?>
      <p class="gr-news__empty">Aucune actualité pour le moment. Revenez bientôt.</p>
    <?php else: ?>

    <div class="gr-news__top">
      <button type="button" class="gr-feat gr-reveal" data-actu="<?= gr_e($gr_feat['slug']) ?>" aria-haspopup="dialog">
        <?= gr_actu_media($gr_feat, 'gr-feat__media') ?>
        <span class="gr-feat__txt">
          <span class="gr-tags">
            <?php if ($gr_feat['featured']): ?><span class="gr-tag gr-tag--une">À la une</span><?php endif; ?>
            <span class="gr-tag<?= $gr_feat['type'] === 'video' ? ' gr-tag--video' : '' ?>"><?= gr_e($gr_feat['tag']) ?></span>
          </span>
          <span class="gr-feat__t"><?= gr_e($gr_feat['title']) ?></span>
          <?php if ($gr_feat['excerpt']): ?><span class="gr-feat__p"><?= gr_e($gr_feat['excerpt']) ?></span><?php endif; ?>
          <span class="gr-meta"><?= $gr_feat['type'] === 'video' ? 'Vidéo publiée le ' : 'Publié le ' ?><?= gr_e(gr_actu_date_fr($gr_feat['date'])) ?></span>
        </span>
      </button>

      <?php if ($gr_actu_mode === 'home'): ?>
      <div class="gr-news__side">
        <?php foreach ($gr_rest as $i => $it): ?>
          <button type="button" class="gr-row gr-reveal" style="--d:<?= 80 * ($i + 1) ?>ms" data-actu="<?= gr_e($it['slug']) ?>" aria-haspopup="dialog">
            <?= gr_actu_media($it, 'gr-row__media') ?>
            <span class="gr-row__txt">
              <span class="gr-tag<?= $it['type'] === 'video' ? ' gr-tag--video' : '' ?>"><?= gr_e($it['tag']) ?></span>
              <span class="gr-row__t"><?= gr_e($it['title']) ?></span>
              <span class="gr-meta"><?= gr_e(gr_actu_date_fr($it['date'])) ?></span>
            </span>
          </button>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>

    <?php if ($gr_actu_mode === 'page'): ?>
      <div class="gr-filters" role="group" aria-label="Filtrer les actualités">
        <button type="button" class="gr-chip is-active" data-filter="all">Tout <span><?= count($gr_items) ?></span></button>
        <button type="button" class="gr-chip" data-filter="article">Publications <span><?= $gr_counts['article'] ?></span></button>
        <button type="button" class="gr-chip" data-filter="video">Vidéos <span><?= $gr_counts['video'] ?></span></button>
      </div>
      <div class="gr-news__grid">
        <?php foreach ($gr_rest as $i => $it): ?>
          <button type="button" class="gr-card gr-reveal" style="--d:<?= 60 * ($i % 3) ?>ms" data-type="<?= $it['type'] ?>" data-actu="<?= gr_e($it['slug']) ?>" aria-haspopup="dialog">
            <?= gr_actu_media($it, 'gr-card__media') ?>
            <span class="gr-card__txt">
              <span class="gr-tag<?= $it['type'] === 'video' ? ' gr-tag--video' : '' ?>"><?= gr_e($it['tag']) ?></span>
              <span class="gr-card__t"><?= gr_e($it['title']) ?></span>
              <?php if ($it['excerpt']): ?><span class="gr-card__p"><?= gr_e($it['excerpt']) ?></span><?php endif; ?>
              <span class="gr-meta2"><span><?= gr_e(gr_actu_date_fr($it['date'])) ?></span><span><?= $it['type'] === 'video' ? 'Regarder' : "Lire l'article" ?></span></span>
            </span>
          </button>
        <?php endforeach; ?>
      </div>
      <p class="gr-news__yt">
        Retrouvez toutes nos vidéos sur
        <a href="<?= GR_YT_CHANNEL_URL ?>" target="_blank" rel="noopener">notre chaîne YouTube <i class="bi bi-youtube"></i></a>
      </p>
    <?php endif; ?>

    <?php endif; ?>
  </div>

  <script type="application/json" id="gr-actu-data"><?= json_encode(array_values($gr_items), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
</section>
