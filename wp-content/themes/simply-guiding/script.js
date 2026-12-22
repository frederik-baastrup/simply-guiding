  (function () {
    var burger = document.getElementById('sgBurger');
    var nav = document.getElementById('sgNav');
    var header = document.getElementById('sgHeader');

    burger.addEventListener('click', function () {
      var open = nav.classList.toggle('is-open');
      burger.setAttribute('aria-expanded', open);
      burger.setAttribute('aria-label', open ? 'Luk menu' : 'Åbn menu');
      document.documentElement.classList.toggle('sg-menu-open', open); // fuldskærmsmenu på mobil
      
      window.dispatchEvent(new Event('scroll'));
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 960 && nav.classList.contains('is-open')) {
        nav.classList.remove('is-open');
        burger.setAttribute('aria-expanded', 'false');
        document.documentElement.classList.remove('sg-menu-open');
      }
    });

    // Header følger med: står under topbaren øverst, låser sig til toppen når man scroller,
    // får skygge, og logoet bliver mørkt når headeren er over hvid baggrund.
    var topbar = document.querySelector('.sg-topbar');
    var logoEl = document.querySelector('.sg-logo');
    var DARK = '.sg-hero, .sg-card, .sg-method, .sg-tile--dark, .sg-final__box, .sg-footer__box, .sg-band, .sg-more, .sg-band2, .sg-kpis, .sg-project--active, .sg-quoteimg';
    // Hvad ligger bag logoet? Mørke flader giver lyst logo, alt andet mørkt logo.
    function logoOverDark() {
      if (!logoEl || !document.elementsFromPoint) return true;
      var r = logoEl.getBoundingClientRect();
      var pts = [[r.left + 8, r.top + r.height / 2], [r.left + r.width / 2, r.top + r.height / 2]];
      for (var i = 0; i < pts.length; i++) {
        var els = document.elementsFromPoint(pts[i][0], pts[i][1]);
        for (var j = 0; j < els.length; j++) {
          if (header.contains(els[j])) continue;
          if (els[j].closest('.sg-hero--thanks')) return false;
          if (els[j].closest(DARK)) return true;
          // Generelt: find første ikke-gennemsigtige baggrund og tjek om den er mørk
          for (var n = els[j]; n && n !== document.documentElement; n = n.parentElement) {
            var bg = getComputedStyle(n).backgroundColor, m = bg.match(/rgba?\(([\d.]+), ([\d.]+), ([\d.]+)(?:, ([\d.]+))?/);
            if (m && (m[4] === undefined || parseFloat(m[4]) > 0.5)) {
              return (0.2126 * m[1] + 0.7152 * m[2] + 0.0722 * m[3]) < 110;
            }
            if (n.tagName === 'VIDEO' || n.tagName === 'IMG') return true;
          }
          break;
        }
      }
      return false;
    }
    function onScroll() {
      var y = window.scrollY;
      var tb = topbar ? topbar.offsetHeight : 0;
      header.style.setProperty('--sg-hdr-top', Math.max(0, tb - y) + 'px');
      header.classList.toggle('is-scrolled', y > 4);
      header.classList.toggle('is-on-light', window.innerWidth <= 960 || !logoOverDark()); // mobil: hvid menuboks, altid mørkt logo // mobil: fast hvid bjælke ved scroll
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll);
    onScroll();

    // Logo-slidere (hero + afslutning): glider venstre -> højre, sænker farten blødt ved mouseover
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      [].forEach.call(document.querySelectorAll('.sg-logos'), function (logos, idx) {
        var track = logos.querySelector('.sg-logos__track');
        if (!track) return;
        var DURATION = 75;       // sekunder pr. runde ved normal fart
        var HOVER_FACTOR = 0.45; // fart ved mouseover (andel af normal)
        var half = 0, x = 0, factor = 1, target = 1, last = null;
        function measure() {
          var first = track.querySelector('.sg-logos__list');
          var h = first ? first.offsetWidth : track.scrollWidth / 2; // præcis længde af én runde
          if (!h) return;
          if (!half) x = -h * (idx ? .5 : 1); else x = ((x % h) - h) % h; // behold positionen, ingen hop
          half = h;
        }
        measure();
        window.addEventListener('resize', measure);
        window.addEventListener('load', measure);
        if ('ResizeObserver' in window) new ResizeObserver(measure).observe(track);
        logos.addEventListener('mouseenter', function () { target = HOVER_FACTOR; });
        logos.addEventListener('mouseleave', function () { target = 1; });
        function tick(t) {
          if (last === null) last = t;
          var dt = Math.min((t - last) / 1000, 0.1); last = t;
          factor += (target - factor) * Math.min(dt * 4, 1);
          if (half) {
            x += 24 * factor * dt; // fast fart (px/s), uanset antal logoer
            while (x >= 0) x -= half;
            track.style.transform = 'translate3d(' + x + 'px,0,0)';
          }
          requestAnimationFrame(tick);
        }
        requestAnimationFrame(tick);
      });
    }

    // Indsats-kort: det kort musen er over (eller fokus er i) bliver bredere; første kort er bredt som udgangspunkt
    var cards = document.getElementById('sgCards');
    if (cards) {
      var list = [].slice.call(cards.querySelectorAll('.sg-card'));
      var setActive = function (el) { list.forEach(function (c) { c.classList.toggle('is-active', c === el); }); };
      list.forEach(function (c) {
        c.addEventListener('mouseenter', function () { setActive(c); });
        c.addEventListener('focusin', function () { setActive(c); });
      });
      // Når musen forlader kortene, folder Jobcentre (første kort) sig ud igen
      cards.addEventListener('mouseleave', function () { setActive(list[0]); });

      // Mobil-karrusel: prikkerne nedenunder følger, hvilket kort man har swipet til
      var dots = document.getElementById('sgCardsDots');
      if (dots) {
        var dotEls = [].slice.call(dots.children);
        var setActiveDot = function (i) { dotEls.forEach(function (d, j) { d.classList.toggle('is-active', j === i); }); };
        var scheduled = false;
        var onCardsScroll = function () {
          if (scheduled) return;
          scheduled = true;
          requestAnimationFrame(function () {
            scheduled = false;
            var closest = 0, best = Infinity;
            list.forEach(function (c, i) {
              var d = Math.abs(c.offsetLeft - cards.scrollLeft);
              if (d < best) { best = d; closest = i; }
            });
            setActiveDot(closest);
          });
        };
        cards.addEventListener('scroll', onCardsScroll, { passive: true });
      }
    }

    // FAQ: ét spørgsmål åbent ad gangen
    // Første spørgsmål i hver FAQ er altid åbent, når siden indlæses
    var faqLists = [];
    [].forEach.call(document.querySelectorAll('.sg-faq__item'), function (it) { if (faqLists.indexOf(it.parentElement) < 0) faqLists.push(it.parentElement); });
    faqLists.forEach(function (list) {
      if (list.querySelector('.sg-faq__item.is-open')) return;
      var first = list.querySelector('.sg-faq__item');
      first.classList.add('is-open'); var q = first.querySelector('.sg-faq__q'); if (q) q.setAttribute('aria-expanded', 'true');
    });
    [].forEach.call(document.querySelectorAll('.sg-faq__q'), function (btn) {
      btn.addEventListener('click', function () {
        var item = btn.closest('.sg-faq__item');
        var open = !item.classList.contains('is-open');
        [].forEach.call(document.querySelectorAll('.sg-faq__item'), function (it) {
          it.classList.remove('is-open'); it.querySelector('.sg-faq__q').setAttribute('aria-expanded', 'false');
        });
        if (open) { item.classList.add('is-open'); btn.setAttribute('aria-expanded', 'true'); }
      });
    });

    // Nyhedsbrev: validér e-mail. Prototypen sender intet; tilmeldingen kobles på i WordPress.
    var signup = document.getElementById('sgSignup');
    if (signup) {
      signup.addEventListener('submit', function (e) {
        var input = document.getElementById('sgSignupEmail');
        var msg = document.getElementById('sgSignupMsg');
        var ok = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value.trim());
        // Gyldig e-mail + Mailchimp (MC4WP) aktivt: lad formularen sende til WordPress
        if (ok && signup.hasAttribute('data-mc4wp')) return;
        e.preventDefault();
        msg.hidden = false;
        msg.classList.toggle('is-error', !ok);
        msg.textContent = ok
          ? 'Tilmeldingen er ikke koblet til Mailchimp endnu.'
          : 'Skriv en gyldig e-mailadresse, fx navn@kommune.dk.';
        if (!ok) input.focus();
      });
    }

    // Tal tæller op, når de kommer i syne (slutværdien står i HTML'en, så siden er komplet uden JS)
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      var nums = document.querySelectorAll('.sg-stat__num');
      var io = new IntersectionObserver(function (entries) {
        entries.forEach(function (en) {
          if (!en.isIntersecting) return;
          io.unobserve(en.target);
          var el = en.target, txt = el.textContent, m = txt.match(/^(\D*)([\d.]+)(\D*)$/);
          if (!m) return;
          var target = parseInt(m[2].replace(/\./g, ''), 10), t0 = null, dur = 1400;
          function fmt(n) { return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
          function step(t) {
            if (!t0) t0 = t;
            var p = Math.min((t - t0) / dur, 1), e = 1 - Math.pow(1 - p, 3);
            el.textContent = m[1] + fmt(Math.round(target * e)) + m[3];
            if (p < 1) requestAnimationFrame(step);
          }
          requestAnimationFrame(step);
        });
      }, { threshold: .6 });
      [].forEach.call(nums, function (n) { io.observe(n); });
    }

    // Dropdowns: hover på desktop, klik/tastatur åbner og lukker også
    [].forEach.call(document.querySelectorAll('.sg-nav__item.has-sub > a'), function (a) {
      a.addEventListener('click', function (e) {
        if (window.innerWidth <= 960) return;
        var li = a.parentNode, open = !li.classList.contains('is-open');
        if (!li.matches(':hover') || open) { e.preventDefault(); }
        [].forEach.call(document.querySelectorAll('.sg-nav__item.is-open'), function (x) { x.classList.remove('is-open'); x.firstElementChild.setAttribute('aria-expanded', 'false'); });
        if (open) { li.classList.add('is-open'); a.setAttribute('aria-expanded', 'true'); }
      });
    });
    document.addEventListener('click', function (e) {
      if (!e.target.closest('.sg-nav__item.has-sub')) [].forEach.call(document.querySelectorAll('.sg-nav__item.is-open'), function (x) { x.classList.remove('is-open'); x.firstElementChild.setAttribute('aria-expanded', 'false'); });
    });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') [].forEach.call(document.querySelectorAll('.sg-nav__item.is-open'), function (x) { x.classList.remove('is-open'); x.firstElementChild.setAttribute('aria-expanded', 'false'); });
    });

    // Reveal: elementer glider blødt op, når de kommer i syne. Elementer i første skærmbillede
    // animeres med det samme ved indlæsning, så siden aldrig står tom.
    (function () {
      if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
      var boxSel = '.sg-method';
      var sel = [
        '.sg-hero__eyebrow', '.sg-hero h1', '.sg-hero__lead', '.sg-hero__actions', '.sg-hero__notch-inner', '.sg-hero__stat',
        '.sg-ind__head', '.sg-card', '.sg-quote__main',
        '.sg-method', '.sg-method__label', '.sg-method__title', '.sg-step', '.sg-method__media',
        '.sg-about__media', '.sg-about__copy', '.sg-figures__title', '.sg-stat', '.sg-divider',
        '.sg-tile', '.sg-faq__title', '.sg-faq__item', '.sg-final__title', '.sg-final__lead', '.sg-final__actions', '.sg-final__person', '.sg-final__name', '.sg-footer__brand', '.sg-footer__col', '.sg-footer__contact-item'
      ].join(',');
      var els = [].slice.call(document.querySelectorAll(sel));
      els.forEach(function (el) {
        el.classList.add('sg-reveal');
        if (el.matches(boxSel)) el.classList.add('sg-reveal--box');
      });
      function done(e) {
        if (e.target !== e.currentTarget) return;
        var el = e.currentTarget;
        el.classList.remove('sg-reveal', 'sg-reveal--box', 'is-in');
        el.style.removeProperty('--d');
        el.removeEventListener('animationend', done);
      }
      var io = new IntersectionObserver(function (entries) {
        var shown = entries.filter(function (en) { return en.isIntersecting; })
          .sort(function (a, b) { return a.target.compareDocumentPosition(b.target) & 4 ? -1 : 1; });
        shown.forEach(function (en, i) {
          var el = en.target;
          io.unobserve(el);
          el.style.setProperty('--d', Math.min(i * 90, 540) + 'ms');
          el.addEventListener('animationend', done);
          el.classList.add('is-in');
        });
      }, { threshold: .12, rootMargin: '0px 0px -6% 0px' });
      els.forEach(function (el) { io.observe(el); });
      // Sikkerhedsnet: hvis noget af en grund ikke er blevet vist, så vis det
      window.addEventListener('load', function () {
        setTimeout(function () {
          els.forEach(function (el) {
            var r = el.getBoundingClientRect();
            if (el.classList.contains('sg-reveal') && !el.classList.contains('is-in') && r.top < innerHeight && r.bottom > 0) {
              io.unobserve(el); el.addEventListener('animationend', done); el.classList.add('is-in');
            }
          });
        }, 1500);
      });
    })();

    // Markér aktiv side
    var path = location.pathname.replace(/\/$/, '');
    document.querySelectorAll('.sg-nav__list a').forEach(function (a) {
      if (path && a.getAttribute('href') === path) a.setAttribute('aria-current', 'page');
    });
  })();

  /* Løsninger: fold lang tekst til billedets højde og vis en "Vis mere"-knap */
  (function () {
    var secs = document.querySelectorAll('.sg-sol--half');
    if (!secs.length) return;
    var arrow = '<svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m4 6 4 4 4-4"/></svg>';
    var items = [];
    secs.forEach(function (sec, i) {
      var copy = sec.querySelector('.sg-sol__copy'), media = sec.querySelector('.sg-sol__media');
      if (!copy || !media) return;
      var clip = document.createElement('div');
      clip.className = 'sg-sol__clip'; clip.id = 'sgSolClip' + i;
      while (copy.firstChild) clip.appendChild(copy.firstChild);
      copy.appendChild(clip);
      var btn = document.createElement('button');
      btn.type = 'button'; btn.className = 'sg-btn sg-btn--lg sg-btn--outline sg-sol__more';
      btn.setAttribute('aria-controls', clip.id); btn.setAttribute('aria-expanded', 'false');
      btn.innerHTML = '<span>Vis mere</span>' + arrow;
      btn.hidden = true;
      copy.appendChild(btn);
      btn.addEventListener('click', function () {
        var open = !copy.classList.contains('is-open');
        copy.classList.toggle('is-open', open);
        clip.style.maxHeight = open ? clip.scrollHeight + 'px' : '';
        btn.setAttribute('aria-expanded', open);
        btn.querySelector('span').textContent = open ? 'Vis mindre' : 'Vis mere';
        if (!open) { var top = sec.getBoundingClientRect().top + window.scrollY - 100; if (window.scrollY > top) window.scrollTo({ top: top, behavior: 'smooth' }); }
      });
      items.push({ copy: copy, media: media, clip: clip, btn: btn });
    });
    function measure() {
      items.forEach(function (it) {
        var stacked = window.matchMedia('(max-width: 960px)').matches;
        var limit = stacked ? 420 : it.media.getBoundingClientRect().height - 64;
        var full = it.clip.scrollHeight;
        var clamp = full > limit + 240;
        it.copy.classList.toggle('is-clamped', clamp);
        it.btn.hidden = !clamp;
        it.copy.style.setProperty('--sg-clip', Math.max(limit, 200) + 'px');
        if (it.copy.classList.contains('is-open')) it.clip.style.maxHeight = full + 'px';
      });
    }
    measure();
    window.addEventListener('load', measure);
    var t; window.addEventListener('resize', function () { clearTimeout(t); t = setTimeout(measure, 150); });
  })();

  /* Dokument-layout: marker det afsnit, man læser, i indholdsfortegnelsen */
  (function () {
    var toc = document.querySelector('.sg-doc__toc');
    if (!toc) return;
    var links = Array.prototype.slice.call(toc.querySelectorAll('a'));
    var secs = links.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); }).filter(Boolean);
    function spy() {
      var y = window.innerHeight * 0.3, cur = 0;
      secs.forEach(function (s, i) { if (s.getBoundingClientRect().top <= y) cur = i; });
      links.forEach(function (a, i) { a.classList.toggle('is-active', i === cur); if (i === cur) a.setAttribute('aria-current', 'true'); else a.removeAttribute('aria-current'); });
    }
    spy();
    window.addEventListener('scroll', spy, { passive: true });
    window.addEventListener('resize', spy);
  })();

/* Tælle-animation på nøgletal: starter så snart tallene kommer ind i billedet, glider blødt op og tæller med forskudt start */
(function () {
  var els = [].slice.call(document.querySelectorAll('.sg-kpi__num, .sg-sw3-proof2__stats strong, .sg-figures .sg-stat__num'));
  if (!els.length || !('IntersectionObserver' in window)) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  function fmt(n, dots) { var s = String(n); return dots ? s.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : s; }
  function ease(p) { return p === 1 ? 1 : 1 - Math.pow(2, -10 * p); } // ease-out expo: hurtig start, blød landing
  var groups = new Map();
  els.forEach(function (el) {
    var m0 = el.textContent.trim().match(/^(\+?)([\d.]+)(.*)$/);
    if (!m0) return;
    var data = { el: el, prefix: m0[1], target: parseInt(m0[2].replace(/\./g, ''), 10), suffix: m0[3], dots: m0[2].indexOf('.') > -1, final: el.textContent };
    el.style.minWidth = el.offsetWidth + 'px';
    el.style.display = el.style.display || '';
    el.style.opacity = '0'; el.style.transform = 'translateY(14px)';
    el.style.transition = 'opacity .6s ease, transform .8s cubic-bezier(.22,.61,.36,1)';
    var key = el.closest('section') || document.body;
    if (!groups.has(key)) groups.set(key, []);
    groups.get(key).push(data);
  });
  groups.forEach(function (list, sec) {
    var io = new IntersectionObserver(function (es) {
      if (!es.some(function (e) { return e.isIntersecting; })) return;
      io.disconnect();
      list.forEach(function (d, k) {
        setTimeout(function () {
          d.el.textContent = d.prefix + fmt(0, d.dots) + d.suffix;
          d.el.style.opacity = '1'; d.el.style.transform = 'none';
          var t0 = null, dur = 2200;
          (function step(t) {
            if (!t0) t0 = t;
            var p = Math.min(1, (t - t0) / dur);
            d.el.textContent = p >= 1 ? d.final : d.prefix + fmt(Math.round(d.target * ease(p)), d.dots) + d.suffix;
            if (p < 1) requestAnimationFrame(step);
          })(performance.now());
        }, k * 160);
      });
    }, { threshold: 0, rootMargin: '0px 0px -12% 0px' });
    list.forEach(function (d) { io.observe(d.el); });
  });
})();

/* Knap ned til kontaktformularen: blød scroll, formularen lyser op, og første felt får fokus */
(function () {
  document.addEventListener('click', function (e) {
    var a = e.target.closest && e.target.closest('a.sg-btn--down');
    if (!a) return;
    var t = document.querySelector(a.getAttribute('href'));
    if (!t) return;
    e.preventDefault();
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var y = t.getBoundingClientRect().top + window.pageYOffset - 90;
    window.scrollTo({ top: y, behavior: reduce ? 'auto' : 'smooth' });
    var done = false;
    function arrive() {
      if (done) return; done = true;
      t.classList.remove('sg-arrive'); void t.offsetWidth; t.classList.add('sg-arrive');
      var f = t.querySelector('input:not([type=hidden]), textarea');
      if (f) f.focus({ preventScroll: true });
    }
    if ('onscrollend' in window) window.addEventListener('scrollend', arrive, { once: true });
    setTimeout(arrive, reduce ? 0 : 900);
  });
})();

/* Let parallax på logo-pil-cirklerne (Løsninger, Om os) */
(function () {
  var els = [].slice.call(document.querySelectorAll('.sg-ls-sol__badge, .sg-os-values__badge'));
  if (!els.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var ticking = false;
  function update() {
    ticking = false;
    var vh = window.innerHeight;
    els.forEach(function (el) {
      var r = el.parentElement.getBoundingClientRect();
      if (r.bottom < -200 || r.top > vh + 200) return;
      var p = ((r.top + r.height / 2) - vh / 2) / vh; // -1..1
      el.style.transform = 'translate3d(0,' + (p * -28).toFixed(1) + 'px,0)';
    });
  }
  window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
  window.addEventListener('resize', update);
  update();
})();

/* Let parallax i store billeder (.sg-wide-img) */
(function () {
  var els = [].slice.call(document.querySelectorAll('.sg-wide-img img'));
  if (!els.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var t = false;
  function upd() {
    t = false; var vh = window.innerHeight;
    els.forEach(function (img) {
      var r = img.parentElement.getBoundingClientRect();
      if (r.bottom < 0 || r.top > vh) return;
      var p = ((r.top + r.height / 2) - vh / 2) / (vh / 2 + r.height / 2); // -1..1
      img.style.transform = 'translate3d(0,' + (p * -8).toFixed(2) + '%,0)';
    });
  }
  window.addEventListener('scroll', function () { if (!t) { t = true; requestAnimationFrame(upd); } }, { passive: true });
  window.addEventListener('resize', upd); upd();
})();

/* Let parallax på hero-billedet til højre */
(function () {
  var els = [].slice.call(document.querySelectorAll('.sg-hero--sub__media > img, .sg-hero--sub__media > video, .sg-split__media > img, .sg-split__media > video'));
  if (!els.length || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  var t = false;
  function upd() {
    t = false; var y = window.pageYOffset;
    if (y > window.innerHeight * 1.2) return;
    els.forEach(function (el) { el.style.transform = 'translate3d(0,' + (y * 0.12).toFixed(1) + 'px,0) scale(1.1)'; });
  }
  window.addEventListener('scroll', function () { if (!t) { t = true; requestAnimationFrame(upd); } }, { passive: true });
  upd();
})();

/* Fidelity-tidslinje: tegn stregen, når den kommer til syne */
(function () {
  var el = document.querySelector('.sg-gk3-fid__steps--line');
  if (!el) return;
  if (!('IntersectionObserver' in window)) { el.classList.add('is-in'); return; }
  var io = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) { el.classList.add('is-in'); io.disconnect(); } }); }, { threshold: .35 });
  io.observe(el);
})();

/* Roterende ord i overskrift (Academy: "Derfor kontakter … Simply Guiding"), skifter hvert 3,5 sek. */
(function () {
  [].forEach.call(document.querySelectorAll('.sg-rot'), function (rot) {
    var w = [].slice.call(rot.children); if (w.length < 2) return;
    rot.style.width = Math.max.apply(null, w.map(function (s) { return s.offsetWidth; })) + 'px';
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    var i = 0;
    setInterval(function () { w[i].classList.remove('is-on'); w[i].classList.add('is-out'); var o = w[i]; setTimeout(function () { o.classList.remove('is-out'); }, 600); i = (i + 1) % w.length; w[i].classList.add('is-on'); }, 3500);
  });
})();

/* Grundkursus: "Tilmeld dig" på et hold vælger holdet i formularen */
(function () {
  [].forEach.call(document.querySelectorAll('[data-hold]'), function (a) {
    a.addEventListener('click', function () {
      var key = a.getAttribute('data-hold').split('.')[0];
      [].forEach.call(document.querySelectorAll('.sg-datepick input'), function (r) { if (r.value.indexOf(key + '.') === 0) r.checked = true; });
    });
  });
})();

/* Mobilmenu: punkter med undermenu foldes ud/ind med pil i stedet for at gå til siden */
(function () {
  [].forEach.call(document.querySelectorAll('.sg-nav__item.has-sub > a'), function (a) {
    a.addEventListener('click', function (e) {
      if (window.innerWidth > 960) return;
      e.preventDefault();
      var li = a.parentNode, open = !li.classList.contains('is-mopen');
      li.classList.toggle('is-mopen', open);
      a.setAttribute('aria-expanded', open);
    });
  });
})();


/* Lead-guide: fanen hænger på panelet, der ruller op. Forhåndsvisning: ?guide=1 (huskes i sessionen) */
(function () {
  var gl = document.getElementById('sgGl'); if (!gl) return;
  var tab = document.getElementById('sgGlTab'), body = gl.querySelector('.sg-gl__scroll'), x = gl.querySelector('.sg-gl__close');
  try { sessionStorage.removeItem('sgGuidePreview'); } catch (e) {}
  if (!/[?&]guide=/.test(location.search)) return;
  gl.hidden = false;
  var dismissed = false; try { dismissed = sessionStorage.getItem('sgGuideHidden') === '1'; } catch (e) {}
  var mobile = matchMedia('(max-width: 760px)').matches;
  var shown = false, show = function () { if (shown || dismissed) return; shown = true; requestAnimationFrame(function () { gl.classList.add('is-in'); }); };
  setTimeout(show, mobile ? 12000 : 2500);
  window.addEventListener('scroll', function () { if (scrollY > (mobile ? innerHeight * 1.5 : 300)) show(); }, { passive: true });
  gl.querySelector('.sg-gl-dismiss').addEventListener('click', function () {
    dismissed = true; gl.classList.remove('is-in');
    try { sessionStorage.setItem('sgGuideHidden', '1'); } catch (e) {}
    if (window._paq) _paq.push(['trackEvent', 'Guide', 'Skjult']);
  });
  var last = null, isOpen = false;
  function open() {
    if (isOpen) return; isOpen = true; dismissed = false; show(); last = document.activeElement;
    gl.classList.add('is-open'); body.inert = false; tab.setAttribute('aria-expanded', 'true'); document.body.classList.add('sg-gl-lock');
    setTimeout(function () { if (isOpen) x.focus({ preventScroll: true }); }, 2050);
    if (location.hash !== '#guide') history.replaceState(null, '', '#guide');
    if (window._paq) _paq.push(['trackEvent', 'Guide', 'Åbnet']);
  }
  function close() {
    if (!isOpen) return; isOpen = false;
    gl.classList.remove('is-open'); body.inert = true; tab.setAttribute('aria-expanded', 'false'); document.body.classList.remove('sg-gl-lock');
    if (location.hash === '#guide') history.replaceState(null, '', location.pathname + location.search);
    if (last) last.focus({ preventScroll: true });
  }
  tab.addEventListener('click', open);
  document.querySelectorAll('.sg-guide-open').forEach(function (b) { b.addEventListener('click', function (e) { e.preventDefault(); var n = document.querySelector('.sg-nav.is-open'), bg = document.getElementById('sgBurger'); if (n && bg) bg.click(); open(); }); });
  x.addEventListener('click', close);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
  gl.querySelectorAll('.sg-gl__card').forEach(function (a) {
    a.addEventListener('click', function () { if (window._paq) _paq.push(['trackEvent', 'Guide', 'Område valgt', a.dataset.area]); });
  });
  if (location.hash === '#guide') open();
})();

/* AI-mærkat (16. dec. 2026): "AI-genereret" nederst til venstre på temaets AI-billeder – kun rene fotoflader,
   ikke hvor tekst ligger oven på billedet (kort m.m.). Undtaget: medarbejdere, citatpersoner, gamle nyheder (blog-), cases/ (fotos fra gamle site), logoer. */
(function () {
  var skip = /(team-|kontakt|lars-avatar|anne-madsen|heidi-iversen|omos-team|blog-ny-hjemmeside|blog-jul|news\/|\/cases\/|pattern|logo)/;
  function box(img) {
    var r = img.getBoundingClientRect(), el = img;
    while (el.parentElement && el.parentElement !== document.body) {
      var pr = el.parentElement.getBoundingClientRect();
      if (Math.abs(pr.width - r.width) > 4 || Math.abs(pr.height - r.height) > 4) break;
      el = el.parentElement;
    }
    return el === img ? img.parentElement : el;
  }
  function hit(a, b) { return a.left < b.right && a.right > b.left && a.top < b.bottom && a.bottom > b.top; }
  function run() {
    document.querySelectorAll('img[src*="/themes/simply-guiding/assets/"]').forEach(function (img) {
      var src = img.getAttribute('src').split('?')[0];
      if (!/\.(jpe?g|webp)$/i.test(src) || skip.test(src)) return;
      var r = img.getBoundingClientRect();
      if (r.width < 240 || r.height < 160) return;
      var b = box(img);
      if (!b || b.querySelector('.sg-ai-badge')) return;
      var scope = b.parentElement && b.parentElement.parentElement || document.body, texts = [];
      scope.querySelectorAll('h1,h2,h3,h4,p,a,span,strong,small,li,button').forEach(function (t) {
        if (!t.textContent.trim() || t.children.length > 2) return;
        var tr = t.getBoundingClientRect(); if (tr.width && hit(tr, r)) texts.push(tr);
      });
      var W = 150, H = 60, zones = [
        ['bl', { left: r.left, right: r.left + W, top: r.bottom - H, bottom: r.bottom }],
        ['br', { left: r.right - W, right: r.right, top: r.bottom - H, bottom: r.bottom }],
        ['tr', { left: r.right - W, right: r.right, top: r.top, bottom: r.top + H }]
      ], pos = null;
      for (var z = 0; z < zones.length && !pos; z++) { if (!texts.some(function (t) { return hit(t, zones[z][1]); })) pos = zones[z][0]; }
      if (!pos) return;
      if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
      var s = document.createElement('span'); s.className = 'sg-ai-badge' + (pos !== 'bl' ? ' sg-ai-badge--' + pos : ''); s.textContent = 'AI-genereret'; b.appendChild(s);
    });
  }
  if (document.readyState === 'complete') run(); else window.addEventListener('load', run);
})();
