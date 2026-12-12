<?php
require_once __DIR__ . '/config/config.php';
/** @var PDO $connexion */

$stmt = $connexion->prepare("SELECT * FROM projects ORDER BY created_at DESC");
$stmt->execute();
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Images de chaque projet (image principale + images supplémentaires).
// Les doublons (même photo envoyée plusieurs fois) sont retirés.
$imgStmt = $connexion->prepare("SELECT image_path FROM project_images WHERE project_id = ? LIMIT 12");
$viewerData = [];
$categories = [];
$nbAcheves = 0;

foreach ($projects as &$p) {
    $seen = [];
    $images = [];
    $all = array_merge([$p['cover_image']], array_column(
        (function ($id) use ($imgStmt) { $imgStmt->execute([$id]); return $imgStmt->fetchAll(PDO::FETCH_ASSOC); })($p['id']),
        'image_path'
    ));
    foreach ($all as $file) {
        if (!$file) continue;
        // "6978a3b3aede2-photo.jpg" -> "photo.jpg" pour repérer les doublons
        $key = strtolower(preg_replace('/^[0-9a-f]{13}-/i', '', $file));
        if (isset($seen[$key])) continue;
        $seen[$key] = true;
        $images[] = PROJECTS_IMG . $file;
    }
    $p['_images'] = $images;
    $p['_slug'] = 'projet-' . (int) $p['id'];
    $p['_done'] = ($p['status'] === 'acheve');
    if ($p['_done']) $nbAcheves++;
    $cat = trim((string) $p['category']);
    if ($cat !== '') $categories[$cat] = true;

    $viewerData[$p['_slug']] = [
        'title' => $p['title'],
        'category' => $cat,
        'status' => $p['_done'] ? 'Achevé' : 'En cours',
        'done' => $p['_done'],
        'location' => (string) $p['location'],
        'description' => (string) $p['description'],
        'images' => $images,
    ];
}
unset($p);

function e($s) { return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nos projets | Groupe Reussite SARL</title>
    <meta name="description" content="Les réalisations et chantiers de Groupe Reussite SARL en République Démocratique du Congo.">

    <link href="assets/img/favicon.jpg" rel="icon">
    <link href="https://fonts.googleapis.com" rel="preconnect">
    <link href="https://fonts.gstatic.com" rel="preconnect" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,500..900&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="assets/vendor/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/vendor/bootstrap-icons/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/vendor/aos/aos.css" rel="stylesheet">
    <link href="assets/vendor/glightbox/css/glightbox.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/main.css">
    <link rel="stylesheet" href="assets/css/refonte.css">
</head>
<body class="projects-page">

<header id="header" class="header sticky-top">
    <?php include('header-footer/header.php') ?>
</header>

<main class="main">

    <!-- En-tête de page -->
    <section class="gr-pagehead">
        <div class="container">
            <div class="gr-pagehead__inner">
                <div>
                    <h1>Nos projets</h1>
                    <p>Hôtels, immeubles, villas, sites télécom : parcourez nos réalisations et nos chantiers en cours, photos à l'appui.</p>
                </div>
                <dl class="gr-pagehead__stats">
                    <div><dt>Projets en ligne</dt><dd data-count="<?= count($projects) ?>"><?= count($projects) ?></dd></div>
                    <div><dt>Achevés</dt><dd data-count="<?= $nbAcheves ?>"><?= $nbAcheves ?></dd></div>
                    <div><dt>En cours</dt><dd data-count="<?= count($projects) - $nbAcheves ?>"><?= count($projects) - $nbAcheves ?></dd></div>
                </dl>
            </div>
        </div>
    </section>

    <section class="gr-projects section">
        <div class="container">

            <?php if (!$projects): ?>
                <p class="gr-news__empty">Nos projets seront bientôt présentés ici.</p>
            <?php else: ?>

            <div class="gr-filters" role="group" aria-label="Filtrer les projets">
                <button type="button" class="gr-chip is-active" data-filter="all">Tous <span><?= count($projects) ?></span></button>
                <button type="button" class="gr-chip" data-filter="done">Achevés <span><?= $nbAcheves ?></span></button>
                <button type="button" class="gr-chip" data-filter="progress">En cours <span><?= count($projects) - $nbAcheves ?></span></button>
                <?php if (count($categories) > 1): foreach (array_keys($categories) as $cat): ?>
                    <button type="button" class="gr-chip" data-filter="cat:<?= e($cat) ?>"><?= e($cat) ?></button>
                <?php endforeach; endif; ?>
            </div>

            <div class="gr-pgrid">
                <?php foreach ($projects as $i => $p): $n = count($p['_images']); ?>
                <article class="gr-pcard gr-reveal" id="<?= $p['_slug'] ?>" style="--d:<?= 70 * ($i % 3) ?>ms"
                         data-status="<?= $p['_done'] ? 'done' : 'progress' ?>" data-cat="<?= e($p['category']) ?>">
                    <button type="button" class="gr-pcard__media" data-project="<?= $p['_slug'] ?>" aria-label="Voir les photos du projet <?= e($p['title']) ?>">
                        <img src="<?= e($p['_images'][0] ?? '') ?>" alt="<?= e($p['title']) ?>" loading="lazy">
                        <span class="gr-pcard__chips">
                            <?php if ($p['category']): ?><span class="gr-tag"><?= e($p['category']) ?></span><?php endif; ?>
                            <span class="gr-status <?= $p['_done'] ? 'is-done' : 'is-progress' ?>"><?= $p['_done'] ? 'Achevé' : 'En cours' ?></span>
                        </span>
                        <span class="gr-pcard__count"><i class="bi bi-images"></i> <?= $n ?> photo<?= $n > 1 ? 's' : '' ?></span>
                        <span class="gr-pcard__open"><i class="bi bi-arrows-angle-expand"></i></span>
                    </button>
                    <div class="gr-pcard__body">
                        <h2 class="gr-pcard__t"><?= e($p['title']) ?></h2>
                        <?php if ($p['location']): ?>
                            <p class="gr-pcard__loc"><i class="bi bi-geo-alt-fill"></i> <?= e($p['location']) ?></p>
                        <?php endif; ?>
                        <p class="gr-pcard__p"><?= e($p['description']) ?></p>
                        <button type="button" class="gr-btn gr-btn--line" data-project="<?= $p['_slug'] ?>">
                            Voir le projet en images
                        </button>
                    </div>
                </article>
                <?php endforeach; ?>
            </div>

            <?php endif; ?>

            <div class="gr-cta-band gr-reveal">
                <div>
                    <h2>Un projet en tête ?</h2>
                    <p>Parlez-nous de votre terrain, de votre budget et de vos délais : nous vous répondons sous 24 heures ouvrables.</p>
                </div>
                <a href="contact.php" class="gr-btn gr-btn--gold">Demander un devis</a>
            </div>

        </div>
    </section>

</main>

<script type="application/json" id="gr-projects-data"><?= json_encode($viewerData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>

<footer id="footer" class="footer dark-background">
    <?php include('header-footer/footer.php') ?>
</footer>

<a href="#" id="scroll-top" class="scroll-top d-flex align-items-center justify-content-center"><i class="bi bi-arrow-up-short"></i></a>
<div id="preloader"></div>

<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="assets/vendor/php-email-form/validate.js"></script>
<script src="assets/vendor/aos/aos.js"></script>
<script src="assets/vendor/glightbox/js/glightbox.min.js"></script>
<script src="assets/js/main.js"></script>
<script src="assets/js/refonte.js"></script>

<?php include('header-footer/sticky-form.php'); ?>
</body>
</html>
