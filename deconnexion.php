<?php
session_start();

if (isset($_GET['confirmer'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
    header('Location: connexion.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Déconnexion</title>
    <link rel="stylesheet" href="deconnexion.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

    <div class="container">

        <div class="icon-circle">
            <i class="fa-solid fa-right-from-bracket"></i>
        </div>

        <h1>Déconnexion</h1>
        <p>Êtes-vous sûr de vouloir vous déconnecter de votre compte ?</p>

        <div class="btn-group">
            <a href="deconnexion.php?confirmer=1" class="btn btn-confirm">
                <i class="fa-solid fa-check"></i> Oui, me déconnecter
            </a>
            <a href="dashboard_inscription.php" class="btn btn-cancel">
                <i class="fa-solid fa-xmark"></i> Annuler
            </a>
        </div>

        <div class="footer-text">
            <i class="fa-solid fa-shield-halved"></i>
            Votre session sera fermée en toute sécurité
        </div>

    </div>

</body>
</html>
