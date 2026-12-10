<?php
require dirname(__DIR__) . '/src/web.php';

if (utilisateur_courant(db()) !== null) {
    rediriger('index.php');
}

$titre = 'Connexion';
$css = 'css/connexion.css';
$sansBarre = true;
require dirname(__DIR__) . '/src/vues/entete.php';
?>
<div class="stk-accueil">
  <div class="text-center">
    <div class="stk-logo" aria-hidden="true">
      <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <rect x="3" y="12" width="4" height="8" rx="1"/><rect x="10" y="8" width="4" height="12" rx="1"/><path d="M17 8l4-4M17 4h4v4"/>
      </svg>
    </div>
    <h1 class="stk-titre">Stock<span class="bleu">ly</span></h1>
    <p class="text-secondary mb-0">Votre espace professionnel</p>
  </div>

  <div class="text-center mt-4">
    <h2 class="h3 fw-bold mb-1">Bienvenue !</h2>
    <p class="text-secondary mb-0">Choisissez votre profil pour vous connecter.</p>
  </div>

  <div class="stk-separateur">Vos espaces</div>

  <a class="stk-role" href="connexion.php?profil=administrateur">
    <div class="stk-role-icone">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/></svg>
    </div>
    <div class="stk-role-texte"><h2>Administrateur</h2><p>Paramètres et gestion des comptes</p></div>
    <span class="stk-chevron" aria-hidden="true">&rsaquo;</span>
  </a>
  <a class="stk-role" href="connexion.php?profil=responsable">
    <div class="stk-role-icone">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-3.5 2.7-6 6-6s6 2.5 6 6M15 15c2.8 0 5 2 5 4.5"/></svg>
    </div>
    <div class="stk-role-texte"><h2>Responsable</h2><p>Produits, stocks, achats et statistiques</p></div>
    <span class="stk-chevron" aria-hidden="true">&rsaquo;</span>
  </a>
  <a class="stk-role" href="connexion.php?profil=vendeur">
    <div class="stk-role-icone">
      <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.5 12h11L21 7H6"/></svg>
    </div>
    <div class="stk-role-texte"><h2>Vendeur</h2><p>Ventes et consultation de vos ventes</p></div>
    <span class="stk-chevron" aria-hidden="true">&rsaquo;</span>
  </a>

  <div class="stk-securise">
    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    Accès sécurisé
  </div>
</div>
<?php require dirname(__DIR__) . '/src/vues/pied.php'; ?>
