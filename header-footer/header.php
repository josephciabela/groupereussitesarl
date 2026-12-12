<?php
// Lien actif du menu selon la page affichée (refonte 12/2026)
$gr_page = basename($_SERVER['SCRIPT_NAME'] ?? 'index.php');
$gr_active = function ($pages) use ($gr_page) { return in_array($gr_page, (array) $pages, true) ? ' class="active"' : ''; };
?>
    <div class="topbar d-flex align-items-center dark-background">
      <div class="container d-flex justify-content-center justify-content-md-between">
        <div class="contact-info d-flex align-items-center">
          <i class="bi bi-envelope d-flex align-items-center"><a href="mailto:info@groupereussitesarl.com">info@groupereussitesarl.com</a></i>
          <i class="bi bi-phone d-flex align-items-center ms-4"><span>+243 817 078 999</span></i>
        </div>
        <div class="social-links d-none d-md-flex align-items-center">
          <a href="https://www.facebook.com/profile.php?id=100089865979261" class="facebook" target="_blank"><i class="bi bi-facebook"></i></a>
          <a href="#" class="instagram" target="_blank"><i class="bi bi-instagram"></i></a>
          <a href="https://www.youtube.com/@groupereussitesarl" class="linkedin" target="_blank"><i class="bi bi-youtube"></i></a>
        </div>
      </div>
    </div><!-- End Top Bar -->

    <div class="branding d-flex align-items-center">

      <div class="container position-relative d-flex align-items-center justify-content-between">
        <a href="index.php" class="logo d-flex align-items-center">
          <img src="assets/img/logo-GR-sarl.png" alt="Groupe Reussite sarl" class="header-logo logo-dark">
          <img src="assets/img/logo-GR-sarl-white.png" alt="Groupe Reussite sarl" class="header-logo logo-light">
        </a>

        <nav id="navmenu" class="navmenu">
          <ul>
            <li><a href="index.php"<?= $gr_active(['index.php', '']) ?>>Accueil</a></li>
            <li class="dropdown">
              <a href="#">
                <span>À propos</span>
                <i class="bi bi-chevron-down toggle-dropdown"></i>
              </a>
              <ul>
                <li>
                  <a href="index.php#about">Qui sommes-nous ?</a>
                </li>
                <li>
                  <a href="assets/docs/Groupe-Reussite-sarl-Profil-Business.pdf" download>
                    Profil Business PDF
                  </a>
                </li>
              </ul>
            </li>

            <li><a href="actualites.php"<?= $gr_active('actualites.php') ?>>Actualités</a></li>
            <li><a href="index.php#services">Services</a></li>
            <li><a href="projects.php"<?= $gr_active('projects.php') ?>>Nos Projets</a></li>
            <li class="dropdown">
              <a href="#">
                <span>Contact</span>
                <i class="bi bi-chevron-down toggle-dropdown"></i>
              </a>
              <ul>
                <li>
                  <a href="contact.php">Contactez-nous</a>
                </li>
                <li>
                  <a href="#questionnaire">Questionnaire d’ouverture du dossier client</a>
                </li>
              </ul>
            </li>

          </ul>
          <i class="mobile-nav-toggle d-xl-none bi bi-list"></i>
        </nav>

      </div>

    </div>