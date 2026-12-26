/* =====================================================================
   REFONTE 12/2026 — Groupe Reussite SARL
   Chargé après main.js. Contient :
     1. Apparitions au défilement + séquence d'ouverture du héro
     2. Compteurs animés (230+, 40+, 100 %…)
     3. Agrandissement des photos en pop-up (maquettes, images, QR codes)
     4. Visionneuse de projet (page Projets + accueil)
     5. Lecteur d'actualités (articles + vidéos)
     6. Filtres (actualités, projets)
     7. Questionnaire client accessible par lien (#questionnaire)
   ===================================================================== */
(function () {
  'use strict';

  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var $ = function (sel, ctx) { return (ctx || document).querySelector(sel); };
  var $$ = function (sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); };

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function readJSON(id) {
    var el = document.getElementById(id);
    if (!el) return null;
    try { return JSON.parse(el.textContent); } catch (e) { return null; }
  }

  /* -------------------------------------------------------------------
     Verrouillage du défilement + gestion du focus pour les fenêtres
     ------------------------------------------------------------------- */
  var openLayers = [];

  function lockScroll(on) {
    document.documentElement.classList.toggle('gr-lock', on);
  }

  function trapFocus(layer, e) {
    var f = $$('a[href], button:not([disabled]), iframe, [tabindex]:not([tabindex="-1"])', layer)
      .filter(function (el) { return el.offsetParent !== null; });
    if (!f.length) return;
    var first = f[0], last = f[f.length - 1];
    if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
    else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
  }

  function openLayer(layer, onKey) {
    layer.hidden = false;
    layer._returnFocus = document.activeElement;
    layer._onKey = onKey;
    // double rAF : laisse le navigateur peindre l'état fermé avant d'animer
    requestAnimationFrame(function () { requestAnimationFrame(function () { layer.classList.add('is-open'); }); });
    openLayers.push(layer);
    lockScroll(true);
    var c = $('[data-close]', layer);
    if (c) setTimeout(function () { c.focus({ preventScroll: true }); }, 60);
  }

  function closeLayer(layer, after) {
    layer.classList.remove('is-open');
    openLayers = openLayers.filter(function (l) { return l !== layer; });
    if (!openLayers.length) lockScroll(false);
    setTimeout(function () {
      layer.hidden = true;
      if (after) after();
      if (layer._returnFocus && layer._returnFocus.focus) layer._returnFocus.focus({ preventScroll: true });
    }, reduceMotion ? 0 : 320);
  }

  document.addEventListener('keydown', function (e) {
    if (!openLayers.length) return;
    if (document.documentElement.classList.contains('glightbox-open')) return; // la lightbox gère ses touches
    var layer = openLayers[openLayers.length - 1];
    if (e.key === 'Tab') return trapFocus(layer, e);
    if (layer._onKey) layer._onKey(e);
  });

  /* -------------------------------------------------------------------
     1. Apparitions au défilement
     ------------------------------------------------------------------- */
  function initReveal() {
    var els = $$('.gr-reveal');
    if (!('IntersectionObserver' in window) || reduceMotion) {
      els.forEach(function (el) { el.classList.add('is-in'); });
      return;
    }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('is-in'); io.unobserve(en.target); }
      });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.12 });
    els.forEach(function (el) { io.observe(el); });
  }

  // Séquence d'ouverture du héro (une seule fois, au chargement)
  function heroIntro() {
    document.body.classList.add('gr-ready');
  }

  /* -------------------------------------------------------------------
     2. Compteurs animés
     ------------------------------------------------------------------- */
  function initCounters() {
    var els = $$('.hero .trust-badges .count, .about .achievement-box h3, .about .experience-badge span, .gr-pagehead__stats dd');
    els.forEach(function (el) {
      var m = el.textContent.trim().match(/^(\d+)(.*)$/);
      if (!m) return;
      el.dataset.grTarget = m[1];
      el.dataset.grSuffix = m[2];
      el.style.minWidth = el.offsetWidth ? el.offsetWidth + 'px' : '';
      if (!reduceMotion) el.textContent = '0' + m[2];
    });
    if (reduceMotion) return;

    function run(el) {
      var target = parseInt(el.dataset.grTarget, 10), suffix = el.dataset.grSuffix || '';
      var start = null, dur = 1400 + Math.min(target, 300) * 2;
      function step(t) {
        if (!start) start = t;
        var p = Math.min((t - start) / dur, 1);
        var eased = 1 - Math.pow(1 - p, 4);
        el.textContent = Math.round(target * eased) + suffix;
        if (p < 1) requestAnimationFrame(step);
      }
      requestAnimationFrame(step);
    }

    if (!('IntersectionObserver' in window)) { els.forEach(run); return; }
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting && en.target.dataset.grTarget) { run(en.target); io.unobserve(en.target); }
      });
    }, { threshold: 0.6 });
    els.forEach(function (el) { if (el.dataset.grTarget) io.observe(el); });
  }

  /* -------------------------------------------------------------------
     3. Agrandissement des photos (GLightbox)
     ------------------------------------------------------------------- */
  function lightbox(items, index) {
    if (typeof GLightbox === 'undefined' || !items.length) {
      if (items[index]) window.open(items[index].href, '_blank');
      return;
    }
    var lb = GLightbox({
      elements: items.map(function (it) {
        return { href: it.href, type: 'image', description: it.caption || '' };
      }),
      startAt: index || 0,
      loop: items.length > 1,
      zoomable: true,
      draggable: true,
      openEffect: 'zoom',
      closeEffect: 'fade',
      cssEfects: { zoom: { in: 'zoomIn', out: 'zoomOut' }, fade: { in: 'fadeIn', out: 'fadeOut' } }
    });
    lb.on('close', function () { setTimeout(function () { lb.destroy(); }, 400); });
    lb.open();
  }
  window.GRLightbox = lightbox;

  function initZoomables() {
    // a) Galerie "Nos conceptions" (Swiper en boucle : on retrouve les images uniques)
    var maq = $('.swiper-container');
    if (maq) {
      var unique = [], caps = {};
      $$('.swiper-slide', maq).forEach(function (s) {
        if (s.classList.contains('swiper-slide-duplicate')) return;
        var img = $('img', s);
        if (img && unique.indexOf(img.getAttribute('src')) === -1) {
          unique.push(img.getAttribute('src'));
          caps[img.getAttribute('src')] = img.getAttribute('data-caption') || '';
        }
      });
      maq.addEventListener('click', function (e) {
        var img = e.target.closest('.swiper-slide img');
        if (!img) return;
        var i = unique.indexOf(img.getAttribute('src'));
        lightbox(unique.map(function (src, k) {
          return { href: src, caption: caps[src] || ('Réalisation ' + (k + 1) + ' sur ' + unique.length) };
        }), Math.max(i, 0));
      });
      $$('.swiper-slide img', maq).forEach(function (img) { img.setAttribute('title', 'Cliquer pour agrandir'); });
    }

    // b) Toute image marquée data-zoom (groupée par la valeur de data-zoom)
    document.addEventListener('click', function (e) {
      var el = e.target.closest('[data-zoom]');
      if (!el || e.target.closest('[data-project]')) return;
      e.preventDefault();
      var group = el.getAttribute('data-zoom') || '';
      var items = group ? $$('[data-zoom="' + group + '"]') : [el];
      var list = items.map(function (it) {
        var img = it.tagName === 'IMG' ? it : $('img', it);
        return { href: it.getAttribute('data-src') || (img && (img.currentSrc || img.src)), caption: it.getAttribute('data-caption') || (img && img.alt) || '' };
      });
      lightbox(list, items.indexOf(el));
    });
  }

  /* -------------------------------------------------------------------
     4. Visionneuse de projet
     ------------------------------------------------------------------- */
  var viewer = null;

  function buildViewer() {
    var v = document.createElement('div');
    v.className = 'gr-viewer';
    v.hidden = true;
    v.setAttribute('role', 'dialog');
    v.setAttribute('aria-modal', 'true');
    v.setAttribute('aria-labelledby', 'gr-viewer-title');
    v.innerHTML =
      '<div class="gr-viewer__backdrop" data-close-bg></div>' +
      '<div class="gr-viewer__panel">' +
        '<div class="gr-viewer__stage">' +
          '<img class="gr-viewer__img" alt="">' +
          '<button type="button" class="gr-viewer__nav is-prev" aria-label="Photo précédente"><i class="bi bi-chevron-left"></i></button>' +
          '<button type="button" class="gr-viewer__nav is-next" aria-label="Photo suivante"><i class="bi bi-chevron-right"></i></button>' +
          '<div class="gr-viewer__bar">' +
            '<span class="gr-viewer__counter"></span>' +
            '<button type="button" class="gr-viewer__zoom"><i class="bi bi-arrows-fullscreen"></i> Plein écran</button>' +
          '</div>' +
        '</div>' +
        '<div class="gr-viewer__thumbs" role="tablist" aria-label="Photos du projet"></div>' +
        '<aside class="gr-viewer__info">' +
          '<button type="button" class="gr-x" data-close aria-label="Fermer"><i class="bi bi-x-lg"></i></button>' +
          '<div class="gr-viewer__chips"></div>' +
          '<h2 id="gr-viewer-title" class="gr-viewer__title"></h2>' +
          '<p class="gr-viewer__loc"></p>' +
          '<div class="gr-viewer__desc"></div>' +
          '<div class="gr-viewer__actions">' +
            '<a href="contact.php" class="gr-btn gr-btn--gold">Un projet similaire ? Contactez-nous</a>' +
          '</div>' +
        '</aside>' +
      '</div>';
    document.body.appendChild(v);

    var state = { data: null, i: 0 };
    var img = $('.gr-viewer__img', v);
    var thumbs = $('.gr-viewer__thumbs', v);

    function show(i, dir) {
      var imgs = state.data.images;
      i = (i + imgs.length) % imgs.length;
      var prev = state.i;
      state.i = i;
      $('.gr-viewer__counter', v).textContent = (i + 1) + ' / ' + imgs.length;
      $$('button', thumbs).forEach(function (b, k) {
        b.classList.toggle('is-active', k === i);
        b.setAttribute('aria-selected', k === i ? 'true' : 'false');
        if (k === i) b.scrollIntoView({ block: 'nearest', inline: 'center', behavior: reduceMotion ? 'auto' : 'smooth' });
      });
      if (dir === undefined) dir = i >= prev ? 1 : -1;
      img.classList.remove('is-in-l', 'is-in-r');
      img.classList.add('is-out');
      var next = new Image();
      next.src = imgs[i];
      var swap = function () {
        img.src = imgs[i];
        img.alt = state.data.title + ' — photo ' + (i + 1);
        img.classList.remove('is-out');
        void img.offsetWidth;
        img.classList.add(dir > 0 ? 'is-in-r' : 'is-in-l');
      };
      setTimeout(function () { (next.decode ? next.decode() : Promise.resolve()).then(swap, swap); }, reduceMotion ? 0 : 160);
      // précharge la suivante
      var pre = new Image(); pre.src = imgs[(i + 1) % imgs.length];
    }

    function zoom() {
      lightbox(state.data.images.map(function (src, k) {
        return { href: src, caption: state.data.title + ' — ' + (k + 1) + ' / ' + state.data.images.length };
      }), state.i);
    }

    $('.is-prev', v).addEventListener('click', function () { show(state.i - 1, -1); });
    $('.is-next', v).addEventListener('click', function () { show(state.i + 1, 1); });
    $('.gr-viewer__zoom', v).addEventListener('click', zoom);
    img.addEventListener('click', zoom);
    $('[data-close]', v).addEventListener('click', close);
    $('[data-close-bg]', v).addEventListener('click', close);
    thumbs.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-i]');
      if (b) show(parseInt(b.dataset.i, 10));
    });

    // Balayage au doigt
    var sx = null, sy = null;
    var stage = $('.gr-viewer__stage', v);
    stage.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; sy = e.touches[0].clientY; }, { passive: true });
    stage.addEventListener('touchend', function (e) {
      if (sx === null) return;
      var dx = e.changedTouches[0].clientX - sx, dy = e.changedTouches[0].clientY - sy;
      if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) show(state.i + (dx < 0 ? 1 : -1), dx < 0 ? 1 : -1);
      sx = null;
    });

    function close() {
      closeLayer(v);
      if (location.hash.indexOf('#projet-') === 0 && history.replaceState) history.replaceState(null, '', location.pathname + location.search);
    }

    function open(data, start, slug) {
      state.data = data;
      state.i = start || 0;
      var many = data.images.length > 1;
      v.classList.toggle('is-single', !many);
      $('.gr-viewer__chips', v).innerHTML =
        (data.category ? '<span class="gr-tag">' + esc(data.category) + '</span>' : '') +
        (data.status ? '<span class="gr-status ' + (data.done ? 'is-done' : 'is-progress') + '">' + esc(data.status) + '</span>' : '');
      $('.gr-viewer__title', v).textContent = data.title;
      var loc = $('.gr-viewer__loc', v);
      loc.innerHTML = data.location ? '<i class="bi bi-geo-alt-fill"></i> ' + esc(data.location) : '';
      loc.hidden = !data.location;
      $('.gr-viewer__desc', v).innerHTML = String(data.description || '').split(/\n{2,}/).map(function (p) {
        return '<p>' + esc(p).replace(/\n/g, '<br>') + '</p>';
      }).join('');
      thumbs.innerHTML = many ? data.images.map(function (src, k) {
        return '<button type="button" role="tab" data-i="' + k + '" aria-label="Photo ' + (k + 1) + '"><img src="' + esc(src) + '" alt="" loading="lazy"></button>';
      }).join('') : '';
      img.src = data.images[state.i];
      img.alt = data.title;
      $('.gr-viewer__counter', v).textContent = (state.i + 1) + ' / ' + data.images.length;
      $$('button', thumbs).forEach(function (b, k) { b.classList.toggle('is-active', k === state.i); });
      if (slug && history.replaceState) history.replaceState(null, '', '#' + slug);
      openLayer(v, function (e) {
        if (e.key === 'Escape') close();
        else if (e.key === 'ArrowRight' && many) show(state.i + 1, 1);
        else if (e.key === 'ArrowLeft' && many) show(state.i - 1, -1);
      });
    }

    return { open: open };
  }

  function initProjects() {
    var data = readJSON('gr-projects-data') || {};
    // Projets de l'accueil : données dans l'attribut data-project-json
    $$('[data-project-json]').forEach(function (el) {
      try { data[el.getAttribute('data-project')] = JSON.parse(el.getAttribute('data-project-json')); } catch (e) {}
    });
    if (!Object.keys(data).length) return;

    document.addEventListener('click', function (e) {
      var t = e.target.closest('[data-project]');
      if (!t || !data[t.getAttribute('data-project')]) return;
      e.preventDefault();
      if (!viewer) viewer = buildViewer();
      var slug = t.getAttribute('data-project');
      viewer.open(data[slug], 0, document.getElementById('gr-projects-data') ? slug : null);
    });

    // Lien direct : projects.php#projet-12
    var h = location.hash.replace('#', '');
    if (h && data[h] && document.getElementById('gr-projects-data')) {
      if (!viewer) viewer = buildViewer();
      setTimeout(function () { viewer.open(data[h], 0, h); }, 300);
    }
  }

  /* -------------------------------------------------------------------
     5. Lecteur d'actualités
     ------------------------------------------------------------------- */
  function initNews() {
    var items = readJSON('gr-actu-data');
    if (!items || !items.length) return;
    var bySlug = {};
    items.forEach(function (it, k) { it._k = k; bySlug[it.slug] = it; });

    var mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
    function dateFr(d) {
      var m = /^(\d{4})-(\d{2})-(\d{2})/.exec(d || '');
      if (!m) return '';
      var j = parseInt(m[3], 10);
      return (j === 1 ? '1er' : j) + ' ' + mois[parseInt(m[2], 10) - 1] + ' ' + m[1];
    }

    var r = document.createElement('div');
    r.className = 'gr-reader';
    r.hidden = true;
    r.setAttribute('role', 'dialog');
    r.setAttribute('aria-modal', 'true');
    r.setAttribute('aria-labelledby', 'gr-reader-title');
    r.innerHTML =
      '<div class="gr-reader__backdrop" data-close-bg></div>' +
      '<div class="gr-reader__panel" tabindex="-1">' +
        '<button type="button" class="gr-x gr-reader__x" data-close aria-label="Fermer"><i class="bi bi-x-lg"></i></button>' +
        '<div class="gr-reader__media"></div>' +
        '<article class="gr-reader__body"></article>' +
      '</div>';
    document.body.appendChild(r);
    var panel = $('.gr-reader__panel', r);
    var media = $('.gr-reader__media', r);
    var body = $('.gr-reader__body', r);
    var current = null, gi = 0;

    function galleryShow(i) {
      var imgs = current.images;
      gi = (i + imgs.length) % imgs.length;
      var main = $('.gr-gal__img', media);
      main.classList.add('is-out');
      setTimeout(function () {
        main.src = imgs[gi];
        main.classList.remove('is-out');
      }, reduceMotion ? 0 : 150);
      var cap = $('.gr-gal__cap', media);
      if (cap) cap.textContent = (current.captions && current.captions[gi]) || '';
      $$('.gr-gal__thumbs button', media).forEach(function (b, k) { b.classList.toggle('is-active', k === gi); });
      var c = $('.gr-gal__count', media);
      if (c) c.textContent = (gi + 1) + ' / ' + imgs.length;
    }

    function render(it) {
      current = it;
      gi = 0;
      r.classList.toggle('is-video', it.type === 'video');
      if (it.type === 'video') {
        media.innerHTML = '<div class="gr-reader__video"><iframe src="https://www.youtube-nocookie.com/embed/' + encodeURIComponent(it.video) +
          '?autoplay=1&rel=0&modestbranding=1" title="' + esc(it.title) + '" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe></div>';
      } else if (it.images && it.images.length) {
        var many = it.images.length > 1;
        media.innerHTML =
          '<div class="gr-gal">' +
            '<div class="gr-gal__stage">' +
              '<img class="gr-gal__img" src="' + esc(it.images[0]) + '" alt="" title="Cliquer pour agrandir">' +
              (many ? '<button type="button" class="gr-gal__nav is-prev" aria-label="Photo précédente"><i class="bi bi-arrow-left"></i></button>' +
                      '<button type="button" class="gr-gal__nav is-next" aria-label="Photo suivante"><i class="bi bi-arrow-right"></i></button>' +
                      '<span class="gr-gal__count">1 / ' + it.images.length + '</span>' : '') +
              '<button type="button" class="gr-gal__zoom" aria-label="Agrandir la photo"><i class="bi bi-arrows-fullscreen"></i></button>' +
            '</div>' +
            '<div class="gr-gal__foot">' +
              '<p class="gr-gal__cap">' + esc((it.captions && it.captions[0]) || '') + '</p>' +
              (many ? '<div class="gr-gal__thumbs">' + it.images.map(function (src, k) {
                return '<button type="button" data-i="' + k + '"' + (k === 0 ? ' class="is-active"' : '') + ' aria-label="Photo ' + (k + 1) + '"><img src="' + esc(src) + '" alt="" loading="lazy"></button>';
              }).join('') + '</div>' : '') +
            '</div>' +
          '</div>';
      } else {
        media.innerHTML = '';
      }

      var idx = it._k, prevIt = items[idx - 1], nextIt = items[idx + 1];
      var share = location.origin + location.pathname.replace(/[^/]*$/, '') + 'actualites.php?a=' + encodeURIComponent(it.slug);
      body.innerHTML =
        '<div class="gr-reader__meta">' +
          '<span class="gr-tag' + (it.type === 'video' ? ' gr-tag--video' : '') + '">' + esc(it.tag) + '</span>' +
          '<span>' + (it.type === 'video' ? 'Vidéo publiée le ' : 'Publié le ') + dateFr(it.date) + '</span>' +
        '</div>' +
        '<h2 id="gr-reader-title" class="gr-reader__title">' + esc(it.title) + '</h2>' +
        (it.type === 'article' && it.excerpt ? '<p class="gr-reader__lead">' + esc(it.excerpt) + '</p>' : '') +
        (it.content || []).map(function (p) { return '<p>' + esc(p) + '</p>'; }).join('') +
        '<div class="gr-reader__actions">' +
          (it.cta ? '<a class="gr-btn gr-btn--gold" href="' + esc(it.cta.url) + '">' + esc(it.cta.label) + '</a>' : '') +
          (it.type === 'video' ? '<a class="gr-btn gr-btn--line" href="https://www.youtube.com/watch?v=' + encodeURIComponent(it.video) + '" target="_blank" rel="noopener"><i class="bi bi-youtube"></i> Voir sur YouTube</a>' : '') +
          '<a class="gr-btn gr-btn--line" href="https://wa.me/?text=' + encodeURIComponent(it.title + ' — ' + share) + '" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Partager</a>' +
          '<button type="button" class="gr-btn gr-btn--line gr-copy" data-url="' + esc(share) + '"><i class="bi bi-link-45deg"></i> <span>Copier le lien</span></button>' +
        '</div>' +
        '<nav class="gr-reader__pager" aria-label="Autres actualités">' +
          (prevIt ? '<button type="button" data-goto="' + esc(prevIt.slug) + '"><small>Plus récent</small><span>' + esc(prevIt.title) + '</span></button>' : '<span></span>') +
          (nextIt ? '<button type="button" class="is-next" data-goto="' + esc(nextIt.slug) + '"><small>Plus ancien</small><span>' + esc(nextIt.title) + '</span></button>' : '<span></span>') +
        '</nav>';
      panel.scrollTop = 0;
    }

    function open(slug, push) {
      var it = bySlug[slug];
      if (!it) return;
      render(it);
      if (r.hidden) {
        openLayer(r, function (e) {
          if (e.key === 'Escape') close();
          else if (current && current.type === 'article' && current.images.length > 1) {
            if (e.key === 'ArrowRight') galleryShow(gi + 1);
            if (e.key === 'ArrowLeft') galleryShow(gi - 1);
          }
        });
      }
      if (push !== false && history.replaceState && /actualites\.php$/.test(location.pathname)) {
        history.replaceState(null, '', location.pathname + '?a=' + encodeURIComponent(slug));
      }
    }

    function close() {
      closeLayer(r, function () { media.innerHTML = ''; }); // vide l'iframe : la vidéo s'arrête
      if (/[?&]a=/.test(location.search) && history.replaceState) history.replaceState(null, '', location.pathname);
    }

    r.addEventListener('click', function (e) {
      if (e.target.closest('[data-close]') || e.target.hasAttribute('data-close-bg')) return close();
      var go = e.target.closest('[data-goto]');
      if (go) return open(go.getAttribute('data-goto'));
      var th = e.target.closest('.gr-gal__thumbs button');
      if (th) return galleryShow(parseInt(th.dataset.i, 10));
      if (e.target.closest('.gr-gal__nav.is-prev')) return galleryShow(gi - 1);
      if (e.target.closest('.gr-gal__nav.is-next')) return galleryShow(gi + 1);
      if (e.target.closest('.gr-gal__img, .gr-gal__zoom')) {
        return lightbox(current.images.map(function (src, k) {
          return { href: src, caption: (current.captions && current.captions[k]) || current.title };
        }), gi);
      }
      var cp = e.target.closest('.gr-copy');
      if (cp) {
        var done = function () { $('span', cp).textContent = 'Lien copié'; setTimeout(function () { $('span', cp).textContent = 'Copier le lien'; }, 1800); };
        if (navigator.clipboard) navigator.clipboard.writeText(cp.dataset.url).then(done, function () { prompt('Copiez ce lien :', cp.dataset.url); });
        else prompt('Copiez ce lien :', cp.dataset.url);
        return;
      }
      var q = e.target.closest('a[href="#questionnaire"]');
      if (q) { e.preventDefault(); close(); setTimeout(openQuestionnaire, 340); }
    });

    var sx = null;
    media.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
    media.addEventListener('touchend', function (e) {
      if (sx === null || !current || current.type !== 'article' || current.images.length < 2) return;
      var dx = e.changedTouches[0].clientX - sx;
      if (Math.abs(dx) > 45) galleryShow(gi + (dx < 0 ? 1 : -1));
      sx = null;
    });

    document.addEventListener('click', function (e) {
      var t = e.target.closest('[data-actu]');
      if (!t) return;
      e.preventDefault();
      open(t.getAttribute('data-actu'));
    });

    var m = /[?&]a=([^&]+)/.exec(location.search);
    if (m && bySlug[decodeURIComponent(m[1])]) setTimeout(function () { open(decodeURIComponent(m[1]), false); }, 250);
  }

  /* -------------------------------------------------------------------
     6. Filtres
     ------------------------------------------------------------------- */
  function initFilters() {
    $$('.gr-filters').forEach(function (bar) {
      var scope = bar.parentElement;
      var cards = $$('.gr-card, .gr-pcard', scope);
      bar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-filter]');
        if (!b) return;
        $$('[data-filter]', bar).forEach(function (x) { x.classList.toggle('is-active', x === b); });
        var f = b.getAttribute('data-filter');
        cards.forEach(function (c) {
          var ok = f === 'all' ||
            c.getAttribute('data-type') === f ||
            c.getAttribute('data-status') === f ||
            (f.indexOf('cat:') === 0 && c.getAttribute('data-cat') === f.slice(4));
          c.classList.toggle('is-hidden', !ok);
          if (ok) { c.classList.remove('is-in'); void c.offsetWidth; c.classList.add('is-in'); }
        });
      });
    });
  }

  /* -------------------------------------------------------------------
     7. Questionnaire client
     ------------------------------------------------------------------- */
  function openQuestionnaire() {
    var m = document.getElementById('questionnaireModal');
    if (m && window.bootstrap) bootstrap.Modal.getOrCreateInstance(m).show();
    else location.href = 'index.php#questionnaire';
  }

  function initQuestionnaire() {
    document.addEventListener('click', function (e) {
      var a = e.target.closest('a[href="#questionnaire"]');
      if (!a || a.closest('.gr-reader')) return;
      e.preventDefault();
      openQuestionnaire();
    });
    if (location.hash === '#questionnaire') setTimeout(openQuestionnaire, 400);
  }

  /* -------------------------------------------------------------------
     Démarrage
     ------------------------------------------------------------------- */
  function start() {
    initReveal();
    initCounters();
    initZoomables();
    initProjects();
    initNews();
    initFilters();
    initQuestionnaire();
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();

  if (document.readyState === 'complete') heroIntro();
  else window.addEventListener('load', heroIntro);
  // Sécurité : si la vidéo du héro tarde, on lance quand même la séquence
  setTimeout(heroIntro, 2500);
})();
