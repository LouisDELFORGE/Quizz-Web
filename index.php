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
    <main>
      <section class="case1">
        <h1>QUIZZEO</h1>
      </section>
        <section class="case2">
          <h2>Accedez à vos quizz</h2>
      <p><a href="./Scripts/acces_quizz.php">acces a vos quizz </a></p>
    </section>
    </main>
    <script src="./Scripts/checklogin.js"></script>
  </body>
</html>
