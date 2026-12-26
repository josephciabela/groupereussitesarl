// Main JS for site — restored clean IIFE with optional partners animation
(function() {
  "use strict";

  /* ------------ Scrolled class handling ------------ */
  (function() {
    const selectBody = document.body;
    const selectHeader = document.querySelector('#header');
    if (!selectHeader) return;

    let ticking = false;

    function updateScrolled() {
      const scrollY = window.scrollY || window.pageYOffset;
      if (scrollY > 0) selectBody.classList.add('scrolled');
      else selectBody.classList.remove('scrolled');
      ticking = false;
    }

    function onScroll() {
      if (!ticking) {
        window.requestAnimationFrame(updateScrolled);
        ticking = true;
      }
    }

    document.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('load', updateScrolled);
  })();


  /* ------------ Mobile nav toggle ------------ */
  const mobileNavToggleBtn = document.querySelector('.mobile-nav-toggle');

  function mobileNavToogle() {
    document.querySelector('body').classList.toggle('mobile-nav-active');
    if (mobileNavToggleBtn) {
      mobileNavToggleBtn.classList.toggle('bi-list');
      mobileNavToggleBtn.classList.toggle('bi-x');
    }
  }
  if (mobileNavToggleBtn) {
    mobileNavToggleBtn.addEventListener('click', mobileNavToogle);
  }


  /* ------------ Hide mobile nav on same-page/hash links ------------ */
  // 04/11/2026 : en mode menu mobile, toucher le texte d'un menu parent
  // ("À propos", "Contact") ouvre son sous-menu au lieu de fermer le menu.
  document.querySelectorAll('#navmenu a').forEach(navmenu => {
    navmenu.addEventListener('click', (e) => {
      if (!document.querySelector('.mobile-nav-active')) return;
      const sub = navmenu.nextElementSibling;
      if (navmenu.parentElement.classList.contains('dropdown') && sub && sub.tagName === 'UL') {
        e.preventDefault();
        navmenu.classList.toggle('active');
        sub.classList.toggle('dropdown-active');
        return;
      }
      mobileNavToogle();
    });
  });

  // Fermer le menu mobile : toucher la zone sombre autour, touche Échap,
  // ou passage en grand écran (rotation d'une tablette, par exemple)
  const navmenuEl = document.querySelector('#navmenu');
  if (navmenuEl) {
    navmenuEl.addEventListener('click', (e) => {
      if (e.target === navmenuEl && document.body.classList.contains('mobile-nav-active')) {
        mobileNavToogle();
      }
    });
  }
  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.body.classList.contains('mobile-nav-active')) {
      mobileNavToogle();
    }
  });
  window.addEventListener('resize', () => {
    if (window.innerWidth >= 1200 && document.body.classList.contains('mobile-nav-active')) {
      mobileNavToogle();
    }
  });


  /* ------------ Toggle mobile nav dropdowns ------------ */
  document.querySelectorAll('.navmenu .toggle-dropdown').forEach(navmenu => {
    navmenu.addEventListener('click', function(e) {
      e.preventDefault();
      this.parentNode.classList.toggle('active');
      this.parentNode.nextElementSibling.classList.toggle('dropdown-active');
      e.stopImmediatePropagation();
    });
  });


  /* ------------ Preloader ------------ */
  const preloader = document.querySelector('#preloader');
  if (preloader) {
    window.addEventListener('load', () => {
      preloader.remove();
    });
  }


  /* ------------ Scroll top button (guarded) ------------ */
  let scrollTop = document.querySelector('.scroll-top');

  function toggleScrollTop() {
    if (scrollTop) {
      window.scrollY > 100 ? scrollTop.classList.add('active') : scrollTop.classList.remove('active');
    }
  }
  if (scrollTop) {
    scrollTop.addEventListener('click', (e) => {
      e.preventDefault();
      window.scrollTo({
        top: 0,
        behavior: 'smooth'
      });
    });

    window.addEventListener('load', toggleScrollTop);
    document.addEventListener('scroll', toggleScrollTop);
  }


  /* ------------ Animations zoom (ajout 04/11/2026) ------------ */
  // Transforme les animations AOS existantes (fade-up, fade-left...) en
  // versions "zoom" définies dans main.css (gr-zoom, gr-zoom-up...).
  // Avantage : aucune page PHP à modifier, tout se règle ici.
  function setupZoomAnimations() {
    const isMobile = window.matchMedia('(max-width: 767.98px)').matches;

    // 1) Ajoute un zoom à quelques éléments qui n'étaient pas animés
    const extras = [
      ['.section-title', 'gr-zoom', 0],
      ['.about .about-content > h2', 'gr-zoom', 0],
      ['.swiper-container', 'gr-zoom', 0],
      ['.partners-slider', 'gr-zoom', 100],
      ['.qr-card', 'gr-zoom', 100],                 // décalage 100 ms entre cartes
      ['.contact .info-card', 'gr-zoom-up', 80],
      ['.contact .form-container', 'gr-zoom', 0]
    ];
    extras.forEach(function (item) {
      document.querySelectorAll(item[0]).forEach(function (el, i) {
        if (el.hasAttribute('data-aos')) return;
        el.setAttribute('data-aos', item[1]);
        if (item[2]) el.setAttribute('data-aos-delay', String(item[2] * (i + 1)));
      });
    });

    // 2) Grandes images : léger zoom arrière (arrivent grossies puis se posent)
    document.querySelectorAll('.about .about-image[data-aos], [data-aos] > .service-image-block, [data-aos] > .hero-image')
      .forEach(function (el) {
        const target = el.hasAttribute('data-aos') ? el : el.parentElement;
        target.setAttribute('data-aos', 'gr-zoom-out');
        target.dataset.grKeep = '1';
      });

    // 3) Conversion des animations existantes
    const map = {
      'fade': 'gr-fade',
      'fade-up': 'gr-zoom-up',
      'fade-down': 'gr-zoom-up',
      'fade-right': isMobile ? 'gr-zoom-up' : 'gr-zoom-right',
      'fade-left': isMobile ? 'gr-zoom-up' : 'gr-zoom-left',
      'zoom-in': 'gr-zoom',
      'zoom-in-up': 'gr-zoom-up'
    };
    document.querySelectorAll('[data-aos]').forEach(function (el) {
      if (el.dataset.grKeep) return;
      const current = el.getAttribute('data-aos');
      // Un bloc qui contient d'autres éléments animés fait juste un fondu,
      // pour éviter d'empiler deux zooms l'un dans l'autre.
      if (el.querySelector('[data-aos]')) {
        el.setAttribute('data-aos', 'gr-fade');
      } else if (map[current]) {
        el.setAttribute('data-aos', map[current]);
      }
    });

    // 4) Sur téléphone, on raccourcit les délais pour ne pas faire attendre
    if (isMobile) {
      document.querySelectorAll('[data-aos-delay]').forEach(function (el) {
        const d = parseInt(el.getAttribute('data-aos-delay'), 10) || 0;
        el.setAttribute('data-aos-delay', String(Math.round(Math.min(d, 300) / 2 / 50) * 50));
      });
    }
  }

  // Préparé dès que la page est lue (avant l'affichage complet) pour éviter
  // tout clignotement ; AOS démarre ensuite au chargement complet.
  if (typeof AOS !== 'undefined') {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', setupZoomAnimations);
    } else {
      setupZoomAnimations();
    }
  }

  /* ------------ AOS init ------------ */
  function aosInit() {
    if (typeof AOS !== 'undefined') {
      const isMobile = window.matchMedia('(max-width: 767.98px)').matches;
      AOS.init({
        duration: 800,
        easing: 'ease-out-cubic',
        offset: isMobile ? 40 : 90,
        once: true,
        mirror: false
      });
    }
  }
  window.addEventListener('load', aosInit);


  /* ------------ Init swiper sliders ------------ */
  function initSwiper() {
    document.querySelectorAll(".init-swiper").forEach(function(swiperElement) {
      const cfgEl = swiperElement.querySelector(".swiper-config");
      if (!cfgEl) return;
      let config = {};
      try {
        config = JSON.parse(cfgEl.innerHTML.trim());
      } catch (e) {
        console.error('Swiper config parse error', e);
        return;
      }

      if (swiperElement.classList.contains("swiper-tab")) {
        initSwiperWithCustomPagination(swiperElement, config);
      } else {
        new Swiper(swiperElement, config);
      }
    });
  }

  window.addEventListener("load", initSwiper);


  /* ------------ GLightbox init ------------ */
  if (typeof GLightbox !== 'undefined') {
    const glightbox = GLightbox({ selector: '.glightbox' });
  }


  /* ------------ Partners animation (present but disabled) ------------ */
  // Toggle this flag to true to enable the sequential zoom animation
  const ENABLE_PARTNERS_ANIMATION = false;

  function initPartnersAnimation() {
    const logos = document.querySelectorAll('.partner-logo');
    if (!logos.length) return;
    let currentIndex = 0;

    function animateLogos() {
      logos.forEach(logo => logo.classList.remove('active'));
      logos[currentIndex].classList.add('active');

      currentIndex++;
      if (currentIndex >= logos.length) currentIndex = 0;
    }

    animateLogos();
    setInterval(animateLogos, 1200);
  }

  if (ENABLE_PARTNERS_ANIMATION) {
    window.addEventListener('DOMContentLoaded', initPartnersAnimation);
  }

})();


/*-- Maquettes Slider Gallery --*/
// 04/11/2026 : sur téléphone, 5 images s'affichaient écrasées dans une
// colonne étroite. Swiper lit les "breakpoints" à partir de la largeur
// minimale : la valeur par défaut est donc celle du téléphone.
if (typeof Swiper !== 'undefined' && document.querySelector('.swiper-container')) {
  const swiper = new Swiper('.swiper-container', {
    effect: 'coverflow',
    grabCursor: true,
    centeredSlides: true,
    slidesPerView: 1.35,    // téléphone : 1 image + un aperçu des voisines
    spaceBetween: 14,
    loop: document.querySelectorAll('.swiper-container .swiper-slide').length > 5, // boucle s'il y a assez de photos
    coverflowEffect: {
      rotate: 0,
      stretch: 20,
      depth: 100,
      modifier: 1,
      slideShadows: false,
    },
    autoplay: {
      delay: 2500,
      disableOnInteraction: false,
    },
    pagination: {
      el: '.swiper-pagination',
      clickable: true,
    },
    breakpoints: {
      576: { slidesPerView: 2, spaceBetween: 20 },
      768: { slidesPerView: 2.5, spaceBetween: 24 },
      1024: { slidesPerView: 3, spaceBetween: 30 }   // ordinateur : inchangé
    }
  });
}

/*-- Actu Modal ---*/
// 04/11/2026 : code sécurisé. La fenêtre "Actualités" n'existe que sur la
// page d'accueil ; sur les autres pages, le lien renvoie vers l'accueil et
// ouvre la fenêtre automatiquement (index.php#actualites).
(function () {
  const openModalBtn = document.getElementById('openModal');
  const modal = document.getElementById('videoModal');
  const iframe = document.getElementById('youtubeFrame');
  const closeModalBtn = modal ? modal.querySelector('.close-btn') : null;

  function openActu() {
    if (!modal) return;
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
  }

  function closeActu() {
    if (!modal) return;
    modal.style.display = 'none';
    document.body.style.overflow = '';
    if (iframe) {
      const src = iframe.src;
      iframe.src = src; // recharge l'iframe → arrête la vidéo
    }
  }

  if (openModalBtn) {
    openModalBtn.addEventListener('click', function (e) {
      e.preventDefault();
      if (modal) {
        openActu();
      } else {
        window.location.href = 'index.php#actualites';
      }
    });
  }

  if (closeModalBtn) closeModalBtn.addEventListener('click', closeActu);

  // Fermer si clic à l'extérieur ou touche Échap
  window.addEventListener('click', function (e) {
    if (modal && e.target === modal) closeActu();
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && modal.style.display === 'block') closeActu();
  });

  if (modal && window.location.hash === '#actualites') openActu();
})();



/* Sticky Contact Form / Widget Handler */
document.addEventListener('DOMContentLoaded', function() {
  const stickyWidget = document.getElementById('stickyContactWidget');
  const toggleBtn = document.getElementById('stickyToggleBtn');
  const closeBtn = document.getElementById('stickyCloseBtn');
  const formContainer = document.querySelector('.sticky-form-container');

  if (!stickyWidget || !toggleBtn || !closeBtn || !formContainer) {
    return;
  }

  // Open/expand form on button click
  toggleBtn.addEventListener('click', function() {
    formContainer.classList.add('active');
    toggleBtn.style.display = 'none';
  });

  // Close/collapse form on X click
  closeBtn.addEventListener('click', function() {
    formContainer.classList.remove('active');
    toggleBtn.style.display = 'flex';
  });
});