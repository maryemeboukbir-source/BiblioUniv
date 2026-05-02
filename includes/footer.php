<footer class="site-footer">
  <div class="footer-top">
    <div class="container">
      <div class="footer-grid">
        <div class="footer-col">
          <h3>Bibliouniv</h3>
          <p>La bibliothèque universitaire nouvelle génération, au service de la réussite étudiante.</p>
          
        </div>
        <div class="footer-col">
          <h4>Liens utiles</h4>
          <ul>
            <li><a href="<?= BASE_URL ?>index.php#collections">Collections</a></li>
            <li><a href="<?= BASE_URL ?>index.php#categories">Catalogue</a></li>
            <li><a href="<?= BASE_URL ?>index.php#apropos">À propos</a></li>
            <li><a href="<?= BASE_URL ?>index.php#contact">Contact</a></li>
          </ul>
        </div>
       
      </div>
    </div>
  </div>
  <div class="footer-bottom">
    <div class="container">
      <p>© <?= date('Y') ?> Bibliouniv – Tous droits réservés</p>
      <div class="footer-legal">
        <a href="#">Mentions légales</a>
        <a href="#">Confidentialité</a>
        <a href="#">CGU</a>
      </div>
    </div>
  </div>
</footer>

<button class="back-to-top" id="backToTop">
  <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor">
    <path d="M18 15l-6-6-6 6"/>
  </svg>
</button>

<div class="toast" id="toast"></div>

<?php
if (isset($extra_js) && is_array($extra_js)) {
    foreach ($extra_js as $jsSrc) {
        echo '<script src="' . htmlspecialchars((string) $jsSrc, ENT_QUOTES, 'UTF-8') . '"></script>' . "\n";
    }
}
?>
<script src="<?= BASE_URL ?>js/script.js"></script>
<script>
  (function() {
    const backBtn = document.getElementById('backToTop');
    if (backBtn) {
      window.addEventListener('scroll', function() {
        if (window.scrollY > 300) {
          backBtn.classList.add('visible');
        } else {
          backBtn.classList.remove('visible');
        }
      });
      backBtn.addEventListener('click', function(e) {
        e.preventDefault();
        window.scrollTo({ top: 0, behavior: 'smooth' });
      });
    }
  })();
</script>

</body>
</html>