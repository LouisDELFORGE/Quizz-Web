<?php
if (!defined('QUIZZ_WEB_ENTRY')) {
    http_response_code(404);
    exit;
}
?>
<!doctype html>
<html lang="fr">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Accueil</title>
    <link rel="stylesheet" href="./assets/css/accueil.css" />
  </head>
  <body>
    <header>
      <ul>
        
        <li id="login"><a href="./login.html">CONNEXION</a></li>
        <li id="register"><a href="./register.html">CREER UN COMPTE</a></li>
        <li id="logout" hidden>
          <form class="site-logout-form" method="post" action="./Scripts/logout.php">
            <button class="site-logout-button" type="submit">Déconnexion</button>
          </form>
        </li>
        <a href="./index.php">
          <img src="assets/image/logo.png" alt="Logo" />
        </a>
      </ul>
    </header>
    <main class="home-page">
      <section class="home-hero">
        <div class="home-copy">
          <p class="home-eyebrow">Plateforme de quiz</p>
          <h1>QUIZZEO</h1>
          <p class="home-description">
            Creation, et partage de quizzes
          </p>
          <a class="home-action" href="./Scripts/acces_quizz.php">
            Voir mes quizzes
          </a>
        </div>
        <div class="home-visual" aria-hidden="true">
          <img src="./assets/image/anime.gif" alt="" />
        </div>
      </section>
    </main>
    <script src="./assets/js/checklogin.js" defer></script>
  </body>
</html>
