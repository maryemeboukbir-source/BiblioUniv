<?php
require_once __DIR__ . '/config.php';

// ========== LIVRES STATIQUES (3 livres, images locales) ==========
$livres = [
    [
        'titre' => 'La psychologie de l\'argent',
        'auteur' => 'Morgan Housel',
        'categorie' => 'Psychologie / Finance',
        'disponible' => 1,
        'couverture' => BASE_URL . 'images/livre 1.jpeg'  // renommez le fichier sans espace
    ],
    [
        'titre' => 'Les maladies de l\'âme',
        'auteur' => 'Anas Ahmad Karzūn',
        'categorie' => 'Spiritualité / Développement personnel',
        'disponible' => 1,
        'couverture' => BASE_URL . 'images/livre2.jpeg'
    ],
    [
        'titre' => 'Je dirai malgré tout que cette vie fut belle',
        'auteur' => 'Jean d\'Ormesson',
        'categorie' => 'Littérature / Mémoires',
        'disponible' => 1,
        'couverture' => BASE_URL . 'images/livre3.jpeg'
    ]
];

// Catégories statiques
$categories = [
    ['categorie' => 'Littérature', 'total' => 40],
    ['categorie' => 'Sciences', 'total' => 70],
    ['categorie' => 'Droit', 'total' => 21],
    ['categorie' => 'Arts & Culture', 'total' => 18],
    ['categorie' => 'Philosophie', 'total' => 80],
    ['categorie' => 'Histoire', 'total' => 36],
    ['categorie' => 'Informatique', 'total' => 23],
    ['categorie' => 'Architecture', 'total' => 12],
];

$estConnecte = isset($_SESSION['user']) && is_array($_SESSION['user']);
$catalogueUrl = '#';
if ($estConnecte) {
    $role = strtolower(trim($_SESSION['user']['role'] ?? 'etudiant'));
    if (in_array($role, ['admin', 'bibliothecaire'])) {
        $catalogueUrl = BASE_URL . 'pages/admin/livres.php';
    } else {
        $catalogueUrl = BASE_URL . 'pages/etudiant/catalogue.php';
    }
} else {
    $catalogueUrl = BASE_URL . 'pages/login.php';
}

$contactFlash = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nom'], $_POST['email'], $_POST['contenu'])) {
    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contenu = trim($_POST['contenu'] ?? '');
    if ($nom === '' || $email === '' || $contenu === '') {
        $contactFlash = ['type' => 'err', 'text' => 'Veuillez remplir tous les champs.'];
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $contactFlash = ['type' => 'err', 'text' => 'Adresse e-mail invalide.'];
    } elseif (strlen($nom) > 255) {
        $contactFlash = ['type' => 'err', 'text' => 'Le nom est trop long.'];
    } elseif (strlen($contenu) > 10000) {
        $contactFlash = ['type' => 'err', 'text' => 'Le message est trop long (10 000 caractères max).'];
    } else {
        try {
            $stmt = $pdo->prepare('INSERT INTO contact_messages (nom, email, contenu) VALUES (?, ?, ?)');
            $stmt->execute([$nom, $email, $contenu]);
            header('Location: ' . BASE_URL . 'index.php?contact=envoye#contact', true, 302);
            exit;
        } catch (Throwable $e) {
            error_log('contact_messages INSERT: ' . $e->getMessage());
            $contactFlash = ['type' => 'err', 'text' => 'Envoi impossible pour le moment. Réessayez plus tard.'];
        }
    }
}
if (isset($_GET['contact']) && $_GET['contact'] === 'envoye') {
    $contactFlash = ['type' => 'ok', 'text' => 'Votre message a bien été envoyé. Nous vous répondrons dans les meilleurs délais.'];
}

// Charger le CSS spécifique à l'accueil
$extra_css = ['css/home.css'];
include 'includes/header.php';
?>

<!-- POLICES supplémentaires -->
<link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,600;1,300;1,400&family=Cinzel:wght@400;500;600&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

<!-- ========== HERO ========== -->
<section id="accueil">
  <div class="hero-bg">
    <img src="<?= BASE_URL ?>images/library-grand.jpg" alt="Grande bibliothèque universitaire">
    <div class="hero-overlay"></div>
  </div>
  <div class="hero-content">
    <h1 class="hero-title">La bibliothèque<br>universitaire<br><em>nouvelle génération</em></h1>
    <p class="hero-subtitle">Organisez les emprunts, explorez le catalogue et accompagnez la réussite étudiante avec une expérience fluide et raffinée.</p>
    <div class="hero-actions">
      <a href="<?= $catalogueUrl ?>" class="btn-primary">Explorer le catalogue</a>
      <a href="#process" class="btn-ghost">Comment ça marche</a>
    </div>
  </div>
  <div class="hero-scroll">Défiler</div>
</section>

<!-- ========== COLLECTIONS (livres) – classes préfixées "home-" ========== -->
<section id="collections" class="section-pad">
  <div class="container">
    <div class="section-header reveal">
      <span class="tag">Collections</span>
      <h2 class="section-title">Ouvrages <em>mis en avant</em></h2>
      <div class="divider"></div>
      <p class="section-desc">Découvrez une sélection soigneuse d'ouvrages disponibles dans nos collections universitaires.</p>
    </div>
    <div class="home-books-grid">
      <?php foreach ($livres as $index => $livre): ?>
      <article class="home-book-card reveal reveal-delay-<?= ($index+1) ?>">
        <img src="<?= htmlspecialchars($livre['couverture']) ?>" alt="<?= htmlspecialchars($livre['titre']) ?>">
        <div class="home-book-info">
          <p class="home-book-genre"><?= htmlspecialchars($livre['categorie']) ?></p>
          <h3 class="home-book-title"><?= htmlspecialchars($livre['titre']) ?></h3>
          <p class="home-book-author"><?= htmlspecialchars($livre['auteur']) ?></p>
        </div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== CATÉGORIES – classes préfixées "home-" ========== -->
<section id="categories" class="section-pad">
  <div class="container">
    <div class="section-header reveal">
      <span class="tag">Catalogue</span>
      <h2 class="section-title">Explorer par <em>catégorie</em></h2>
      <div class="divider"></div>
      <p class="section-desc">Un catalogue intelligent organisé par domaine.</p>
    </div>
    <div class="home-categories-grid">
      <?php 
      $iconesParCategorie = [
          'Littérature' => '📚', 'Sciences' => '🔬', 'Droit' => '⚖️', 
          'Arts & Culture' => '🎭', 'Philosophie' => '💡', 'Histoire' => '🌍',
          'Informatique' => '💻', 'Architecture' => '🏛️', 'general' => '📖'
      ];
      foreach ($categories as $index => $cat):
          $icone = $iconesParCategorie[$cat['categorie']] ?? '📘';
          $cible = $estConnecte 
              ? BASE_URL . 'pages/etudiant/catalogue.php?categorie=' . urlencode($cat['categorie'])
              : BASE_URL . 'pages/login.php';
      ?>
      <a href="<?= $cible ?>" class="home-cat-card reveal reveal-delay-<?= ($index % 4) + 1 ?>">
        <span class="home-cat-icon"><?= $icone ?></span>
        <div class="home-cat-name"><?= htmlspecialchars($cat['categorie']) ?></div>
        <div class="home-cat-count"><?= number_format($cat['total'], 0, ',', ' ') ?> ouvrages</div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- ========== PROCESSUS ========== -->
<section id="process" class="section-pad">
  <div class="container">
    <div class="section-header reveal">
      <span class="tag">Fonctionnement</span>
      <h2 class="section-title">Comment ça <em>marche</em></h2>
      <div class="divider"></div>
      <p class="section-desc">Quatre étapes simples pour accéder à toutes les ressources.</p>
    </div>
    <div class="steps-container">
      <div class="step reveal reveal-delay-1">
        <div class="step-num">I</div>
        <h3 class="step-title">Créer un compte</h3>
        <p class="step-desc">Inscrivez-vous avec votre adresse universitaire.</p>
      </div>
      <div class="step reveal reveal-delay-2">
        <div class="step-num">II</div>
        <h3 class="step-title">Rechercher un ouvrage</h3>
        <p class="step-desc">Parcourez le catalogue par catégorie.</p>
      </div>
      <div class="step reveal reveal-delay-3">
        <div class="step-num">III</div>
        <h3 class="step-title">Emprunter en ligne</h3>
        <p class="step-desc">Réservez depuis votre espace personnel.</p>
      </div>
      <div class="step reveal reveal-delay-4">
        <div class="step-num">IV</div>
        <h3 class="step-title">Retourner & renouveler</h3>
        <p class="step-desc">Gérez retours et prolongations en quelques clics.</p>
      </div>
    </div>
  </div>
</section>

<!-- ========== TÉMOIGNAGES ========== -->
<section id="temoignages" class="section-pad">
  <div class="testi-bg">
    <img src="<?= BASE_URL ?>images/library-hero.jpg" alt="">
    <div class="testi-overlay"></div>
  </div>
  <div class="testi-content">
    <div class="container">
      <div class="section-header reveal">
        <span class="tag">Témoignages</span>
        <h2 class="section-title">Ce que disent <em>nos étudiants</em></h2>
        <div class="divider"></div>
      </div>
      <div class="testi-grid">
        <div class="testi-card reveal reveal-delay-1">
          <div class="testi-quote">"</div>
          <div class="stars">★★★★★</div>
          <p class="testi-text">Bibliouniv a transformé ma façon de faire de la recherche. Je trouve les ouvrages dont j'ai besoin en quelques secondes.</p>
          <div class="testi-author">
            <div class="testi-avatar">SA</div>
            <div>
              <div class="testi-name">Salma Amrani</div>
              <div class="testi-role">Étudiante en Droit · Master 2</div>
            </div>
          </div>
        </div>
        <div class="testi-card reveal reveal-delay-2">
          <div class="testi-quote">"</div>
          <div class="stars">★★★★★</div>
          <p class="testi-text">L'interface est élégante et intuitive. Le tableau de bord admin est remarquable.</p>
          <div class="testi-author">
            <div class="testi-avatar">KM</div>
            <div>
              <div class="testi-name">Karim Messaoudi</div>
              <div class="testi-role">Bibliothécaire principal</div>
            </div>
          </div>
        </div>
        <div class="testi-card reveal reveal-delay-3">
          <div class="testi-quote">"</div>
          <div class="stars">★★★★★</div>
          <p class="testi-text">Le système de favoris m'a fait gagner un temps précieux lors de ma thèse.</p>
          <div class="testi-author">
            <div class="testi-avatar">LB</div>
            <div>
              <div class="testi-name">Layla Benali</div>
              <div class="testi-role">Doctorante en Philosophie</div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ========== STATISTIQUES ========== -->
<section id="statistiques">
  <div class="stats-row">
    <div class="stat-cell reveal">
      <span class="stat-num" data-target="200">0</span>
      <span class="stat-label">Ouvrages au catalogue</span>
    </div>
    <div class="stat-cell reveal reveal-delay-1">
      <span class="stat-num" data-target="100">0</span>
      <span class="stat-label">Membres actifs</span>
    </div>
    <div class="stat-cell reveal reveal-delay-2">
      <span class="stat-num" data-target="12">0</span>
      <span class="stat-label">Bibliothécaires</span>
    </div>
    <div class="stat-cell reveal reveal-delay-3">
      <span class="stat-num" data-target="20">0</span>
      <span class="stat-label">Heures d'accès</span>
    </div>
  </div>
</section>

<!-- ========== À PROPOS ========== -->
<section id="apropos" class="section-pad">
  <div class="container">
    <div class="about-layout">
      <div class="about-gallery">
        <div class="gallery-img reveal">
          <img src="<?= BASE_URL ?>images/library-grand.jpg" alt="Grande salle de lecture">
        </div>
        <div class="gallery-img reveal reveal-delay-1">
          <img src="<?= BASE_URL ?>images/library-hero.jpg" alt="Rayonnages">
        </div>
        <div class="gallery-img reveal reveal-delay-2">
          <img src="<?= BASE_URL ?>images/library-reading.jpg" alt="Lecture">
        </div>
      </div>
      <div class="reveal">
        <span class="tag about-tag">À propos</span>
        <h2 class="about-title">Un espace numérique<br>pour toute<br><em>la bibliothèque</em></h2>
        <p class="about-text">Bibliouniv connecte étudiants et bibliothécaires dans un environnement unifié.</p>
        <ul class="about-features">
          <li>Catalogue intelligent</li>
          <li>Dashboard admin temps réel</li>
          <li>Espace personnel étudiant</li>
          <li>Historique et journal d'activités</li>
        </ul>
        <a href="#categories" class="btn-primary">Découvrir le catalogue</a>
      </div>
    </div>
  </div>
</section>

<!-- ========== CONTACT ========== -->
<section id="contact" class="section-pad">
  <div class="contact-bg">
    <img src="<?= BASE_URL ?>images/library-reading.jpg" alt="">
    <div class="contact-bg-overlay"></div>
  </div>
  <div class="contact-inner">
    <div class="container">
      <div class="section-header reveal">
        <span class="tag">Contact</span>
        <h2 class="section-title">Parlez-nous de votre <em>besoin</em></h2>
        <div class="divider"></div>
      </div>
      <div class="contact-layout">
        <div class="contact-info-side reveal">
          <div class="contact-detail">
            <div class="contact-icon">📍</div>
            <div>
              <div class="contact-info-label">Adresse</div>
              <div class="contact-info-value">Campus Universitaire, Bloc Bibliothèque</div>
            </div>
          </div>
          <div class="contact-detail">
            <div class="contact-icon">📞</div>
            <div>
              <div class="contact-info-label">Téléphone</div>
              <div class="contact-info-value">+212 5 00 00 00 00</div>
            </div>
          </div>
          <div class="contact-detail">
            <div class="contact-icon">✉️</div>
            <div>
              <div class="contact-info-label">Email</div>
              <div class="contact-info-value">contact@bibliouniv.ma</div>
            </div>
          </div>
        </div>
        <div class="reveal reveal-delay-2">
          <?php if ($contactFlash): ?>
            <div class="contact-flash <?= $contactFlash['type'] === 'ok' ? 'ok' : 'err' ?>">
              <?= htmlspecialchars($contactFlash['text']) ?>
            </div>
          <?php endif; ?>
          <form method="post" class="contact-form">
            <div class="form-row">
              <div class="form-field">
                <label for="contact_nom">Nom</label>
                <input id="contact_nom" name="nom" type="text" required>
              </div>
              <div class="form-field">
                <label for="contact_email">Email</label>
                <input id="contact_email" name="email" type="email" required>
              </div>
            </div>
            <div class="form-field">
              <label for="contact_msg">Message</label>
              <textarea id="contact_msg" name="contenu" rows="5" required></textarea>
            </div>
            <button type="submit" class="btn-primary">Envoyer</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ========== SCRIPTS ========== -->
<script>
  (function() {
    const revealEls = document.querySelectorAll('.reveal');
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          e.target.classList.add('visible');
          observer.unobserve(e.target);
        }
      });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    revealEls.forEach(el => observer.observe(el));

    function animateCounter(el) {
      const target = parseInt(el.dataset.target);
      const duration = 1800;
      const start = performance.now();
      const update = (now) => {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        const ease = 1 - Math.pow(1 - progress, 3);
        let current = Math.round(ease * target);
        if (target >= 1000) {
          current = current >= 10000 ? Math.round(current/1000) + ' k' : current.toLocaleString('fr-FR');
          if (progress >= 1) {
            el.textContent = target >= 10000 ? Math.round(target/1000) + ' k' : target.toLocaleString('fr-FR');
            return;
          }
        }
        el.textContent = current;
        if (progress < 1) requestAnimationFrame(update);
        else if (target < 1000) el.textContent = target;
      };
      requestAnimationFrame(update);
    }

    const counterObserver = new IntersectionObserver((entries) => {
      entries.forEach(e => {
        if (e.isIntersecting) {
          animateCounter(e.target);
          counterObserver.unobserve(e.target);
        }
      });
    }, { threshold: 0.5 });
    document.querySelectorAll('.stat-num[data-target]').forEach(el => counterObserver.observe(el));

    document.querySelectorAll('a[href^="#"]:not([href="#"])').forEach(a => {
      a.addEventListener('click', e => {
        const targetId = a.getAttribute('href');
        if (targetId && targetId !== '#') {
          const target = document.querySelector(targetId);
          if (target) {
            e.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
          }
        }
      });
    });
  })();
</script>

<?php include 'includes/footer.php'; ?>