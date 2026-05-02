
(function initPreloader() {
  const preloader = document.getElementById('preloader');
  const fill = document.getElementById('preloaderFill');
  if (!preloader || !fill) return;
  let progress = 0;
  const interval = setInterval(() => {
    progress += Math.random() * 12 + 4;
    if (progress >= 100) {
      progress = 100;
      clearInterval(interval);
      setTimeout(() => {
        preloader.classList.add('hidden');
        document.body.style.overflow = '';
        triggerRevealInView();
      }, 400);
    }
    fill.style.width = progress + '%';
  }, 60);
  document.body.style.overflow = 'hidden';
  // Sécurité : forcer la fermeture après 5 secondes
  setTimeout(() => {
    if (!preloader.classList.contains('hidden')) {
      preloader.classList.add('hidden');
      document.body.style.overflow = '';
      triggerRevealInView();
    }
  }, 5000);
})();

/* ============================================================
   2. CURSEUR PERSONNALISÉ (avec vérification)
   ============================================================ */
(function initCursor() {
  const dot = document.getElementById('cursorDot');
  const ring = document.getElementById('cursorRing');
  if (!dot || !ring) return;
  let mouseX = 0, mouseY = 0, ringX = 0, ringY = 0;
  document.addEventListener('mousemove', (e) => {
    mouseX = e.clientX;
    mouseY = e.clientY;
    dot.style.left = mouseX + 'px';
    dot.style.top = mouseY + 'px';
  });
  function animateRing() {
    ringX += (mouseX - ringX) * 0.12;
    ringY += (mouseY - ringY) * 0.12;
    ring.style.left = ringX + 'px';
    ring.style.top = ringY + 'px';
    requestAnimationFrame(animateRing);
  }
  animateRing();
  document.querySelectorAll('a, button, [role="button"], input, select, textarea').forEach(el => {
    el.addEventListener('mouseenter', () => {
      ring.style.width = '56px';
      ring.style.height = '56px';
      ring.style.borderColor = 'var(--gold)';
    });
    el.addEventListener('mouseleave', () => {
      ring.style.width = '36px';
      ring.style.height = '36px';
      ring.style.borderColor = 'rgba(201,168,76,0.6)';
    });
  });
})();

/* ============================================================
   3. PARTICULES (désactivé car #particles absent)
   ============================================================ */
// (function initParticles() { ... })(); // commenté

/* ============================================================
   4. HEADER — scroll
   ============================================================ */
(function initHeader() {
  const header = document.getElementById('siteHeader');
  if (!header) return;
  function onScroll() {
    header.classList.toggle('scrolled', window.scrollY > 80);
    updateActiveNav();
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();
  function updateActiveNav() {
    const sections = document.querySelectorAll('section[id]');
    const links = document.querySelectorAll('.nav-link');
    let current = '';
    sections.forEach(section => {
      const top = section.offsetTop - 120;
      if (window.scrollY >= top) current = '#' + section.id;
    });
    links.forEach(link => link.classList.toggle('active', link.getAttribute('href') === current));
  }
})();

/* ============================================================
   5. MENU BURGER (mobile)
   ============================================================ */
(function initBurger() {
  const btn = document.getElementById('burgerBtn');
  const menu = document.getElementById('navMenu');
  if (!btn || !menu) return;
  btn.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
    const spans = btn.querySelectorAll('span');
    if (open) {
      spans[0].style.transform = 'rotate(45deg) translate(5px,5px)';
      spans[1].style.opacity = '0';
      spans[2].style.transform = 'rotate(-45deg) translate(5px,-5px)';
    } else {
      spans.forEach(s => { s.style.transform = ''; s.style.opacity = ''; });
    }
  });
  menu.querySelectorAll('.nav-link').forEach(link => {
    link.addEventListener('click', () => {
      menu.classList.remove('open');
      btn.querySelectorAll('span').forEach(s => { s.style.transform = ''; s.style.opacity = ''; });
    });
  });
})();

/* ============================================================
   6. BARRE DE RECHERCHE
   ============================================================ */
(function initSearch() {
  const btn = document.getElementById('btnSearch');
  const bar = document.getElementById('searchBar');
  const input = document.getElementById('searchInput');
  if (!btn || !bar) return;
  let isOpen = false;
  btn.addEventListener('click', () => {
    isOpen = !isOpen;
    bar.classList.toggle('open', isOpen);
    if (isOpen && input) setTimeout(() => input.focus(), 350);
  });
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && isOpen) { isOpen = false; bar.classList.remove('open'); } });
  if (input) {
    input.addEventListener('keydown', (e) => {
      if (e.key === 'Enter' && input.value.trim()) {
        showToast(`Recherche : « ${input.value.trim()} »`);
        input.value = '';
        isOpen = false;
        bar.classList.remove('open');
      }
    });
  }
})();

/* ============================================================
   7. FILTRES CATALOGUE
   ============================================================ */
(function initFilters() {
  const buttons = document.querySelectorAll('.filter-btn');
  const cards = document.querySelectorAll('.book-card');
  if (!buttons.length) return;
  buttons.forEach(btn => {
    btn.addEventListener('click', () => {
      buttons.forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      const filter = btn.dataset.filter;
      cards.forEach((card, i) => {
        const match = filter === 'all' || card.dataset.category === filter;
        if (match) {
          card.classList.remove('hidden');
          card.style.opacity = '0';
          card.style.transform = 'translateY(20px)';
          setTimeout(() => {
            card.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
          }, i * 50);
        } else {
          card.classList.add('hidden');
        }
      });
    });
  });
})();

/* ============================================================
   8. COMPTEURS ANIMÉS
   ============================================================ */
(function initCounters() {
  const counters = document.querySelectorAll('.stat-num[data-target]');
  if (!counters.length) return;
  let started = false;
  function startCounters() {
    if (started) return;
    started = true;
    counters.forEach(el => {
      const target = parseInt(el.dataset.target, 10);
      const duration = 2000;
      const step = 16;
      const steps = duration / step;
      const increment = target / steps;
      let current = 0;
      const timer = setInterval(() => {
        current += increment;
        if (current >= target) {
          current = target;
          clearInterval(timer);
        }
        el.textContent = Math.floor(current).toLocaleString('fr-FR');
      }, step);
    });
  }
  const heroStats = document.querySelector('.hero-stats');
  if (heroStats) {
    const obs = new IntersectionObserver((entries) => {
      if (entries[0].isIntersecting) { setTimeout(startCounters, 800); obs.disconnect(); }
    }, { threshold: 0.5 });
    obs.observe(heroStats);
  }
})();

/* ============================================================
   9. REVEAL ON SCROLL
   ============================================================ */
function triggerRevealInView() {
  const reveals = document.querySelectorAll('.reveal-up, .reveal-left, .reveal-right');
  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry, i) => {
      if (entry.isIntersecting) {
        const siblings = Array.from(entry.target.parentElement.children).filter(c => c.classList.contains('reveal-up') || c.classList.contains('reveal-left') || c.classList.contains('reveal-right'));
        const idx = siblings.indexOf(entry.target);
        const delay = Math.min(idx * 80, 400);
        setTimeout(() => entry.target.classList.add('revealed'), delay);
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
  reveals.forEach(el => observer.observe(el));
}

/* ============================================================
   10. BACK TO TOP
   ============================================================ */
(function initBackToTop() {
  const btn = document.getElementById('backToTop');
  if (!btn) return;
  window.addEventListener('scroll', () => { btn.classList.toggle('visible', window.scrollY > 500); });
  btn.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
})();

/* ============================================================
   11. NEWSLETTER & CONTACT (sécurisés)
   ============================================================ */
function showToast(message, duration = 3500) {
  const toast = document.getElementById('toast');
  if (!toast) return;
  toast.textContent = message;
  toast.classList.add('visible');
  setTimeout(() => toast.classList.remove('visible'), duration);
}
(function initNewsletter() {
  const form = document.getElementById('newsletterForm');
  if (form) {
    form.addEventListener('submit', (e) => {
      e.preventDefault();
      const input = form.querySelector('input[type="email"]');
      if (input && input.value) { showToast('✓ Merci ! Vous êtes abonné(e).'); input.value = ''; }
    });
  }
})();

/* ============================================================
   12. STATUT D'OUVERTURE
   ============================================================ */
(function initOpenStatus() {
  const dot = document.querySelector('.status-dot');
  const text = document.getElementById('statusText');
  if (!dot || !text) return;
  const now = new Date();
  const day = now.getDay();
  const hour = now.getHours() + now.getMinutes() / 60;
  let open = false, closes = '';
  if (day >= 1 && day <= 5) open = (hour >= 8 && hour < 22) ? (closes = '22h00') : false;
  else open = (hour >= 10 && hour < 18) ? (closes = '18h00') : false;
  if (open) { dot.classList.add('open'); dot.classList.remove('closed'); text.textContent = `Ouvert • Ferme à ${closes}`; }
  else { dot.classList.remove('open'); dot.classList.add('closed'); text.textContent = 'Fermé actuellement'; }
})();

/* ============================================================
   13. SMOOTH SCROLL
   ============================================================ */
(function initSmoothScroll() {
  document.querySelectorAll('a[href^="#"]').forEach(link => {
    link.addEventListener('click', (e) => {
      const target = document.querySelector(link.getAttribute('href'));
      if (target) { e.preventDefault(); const top = target.getBoundingClientRect().top + window.scrollY - 80; window.scrollTo({ top, behavior: 'smooth' }); }
    });
  });
})();

/* ============================================================
   14. PARALLAXE HERO
   ============================================================ */
(function initParallax() {
  const img = document.querySelector('.hero-img');
  if (img) {
    window.addEventListener('scroll', () => { if (window.scrollY < window.innerHeight * 1.5) img.style.transform = `scale(1.05) translateY(${window.scrollY * 0.25}px)`; });
  }
})();

/* ============================================================
   15. TILT EFFECT (livres)
   ============================================================ */
(function initTilt() {
  document.querySelectorAll('.book-card').forEach(card => {
    card.addEventListener('mousemove', (e) => {
      const rect = card.getBoundingClientRect();
      const x = (e.clientX - rect.left) / rect.width - 0.5;
      const y = (e.clientY - rect.top) / rect.height - 0.5;
      const rotateX = y * -8, rotateY = x * 8;
      card.style.transform = `perspective(600px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-6px)`;
    });
    card.addEventListener('mouseleave', () => card.style.transform = '');
  });
})();

/* ============================================================
   16. ORNAMENT BAND PAUSE
   ============================================================ */
(function initOrnamentBand() {
  const band = document.querySelector('.ornament-inner');
  if (band) {
    band.addEventListener('mouseenter', () => band.style.animationPlayState = 'paused');
    band.addEventListener('mouseleave', () => band.style.animationPlayState = 'running');
  }
})();

/* ============================================================
   17. DROPDOWN UTILISATEUR
   ============================================================ */
(function initUserDropdown() {
  const dropdown = document.getElementById('userDropdown');
  if (dropdown) {
    dropdown.addEventListener('click', (e) => { e.stopPropagation(); dropdown.classList.toggle('active'); });
    document.addEventListener('click', () => dropdown.classList.remove('active'));
  }
})();

/* ============================================================
   18. INIT FINALE
   ============================================================ */
document.addEventListener('DOMContentLoaded', () => {
  triggerRevealInView();
  console.log('%c✦ Bibliouniv', 'color: #C9A84C; font-size: 18px; font-weight: bold;');
});