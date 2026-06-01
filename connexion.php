<?php
session_start();

if (isset($_SESSION['id'])) {
    header('Location: dashboard_inscription.php');
    exit();
}

$bdd = new PDO('mysql:host=localhost;dbname=nahaclan;charset=utf8;', 'root', '');
$erreur = "";

if (isset($_POST['envoi'])) {
    if (!empty($_POST['pseudo']) && !empty($_POST['mdp'])) {

        $pseudo = htmlspecialchars($_POST['pseudo']);
        $mdp = $_POST['mdp']; // Récupérer le mot de passe

        $recuperer = $bdd->prepare('SELECT * FROM users WHERE pseudo = ?');
        $recuperer->execute([$pseudo]);
        $user = $recuperer->fetch(); //  Un seul fetch()
   // Vérifie si l'utilisateur existe
            // Vérification du mot de passe (adapter selon ton stockage)
        if ($user) { 
            if (password_verify($mdp, $user['mdp'])) {
                $_SESSION['pseudo'] = $user['pseudo'];
                $_SESSION['id']     = $user['id'];
                header('Location: dashboard_inscription.php');
                exit();
            } else {
                $erreur = "Votre mot de passe ou pseudo est invalide.";
            }
        } else {
            $erreur = "Votre mot de passe ou pseudo est invalide.";
        }

    } else {
        $erreur = "Veuillez remplir tous les champs.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulaire de connexion</title>
    <link rel="stylesheet" href="connexion.css"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
</head>
<body>

    <!-- Modale -->
    <?php if(!empty($erreur)) { ?>
    <div class="modal-overlay show" id="errorModal">
        <div class="modal-box">
            <div class="modal-icon">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h2>Erreur de connexion</h2>
            <p><?php echo $erreur; ?></p>
            <button class="modal-btn" onclick="fermerModal()">Réessayer</button>
        </div>
    </div>
    <?php } ?>

    <div class="container">
        <!-- Login Form -->
        <div class="form-box login">
            <form action="connexion.php" method="POST">
                <h1>Se connecter</h1>
                <div class="input-box">
                    <input type="text" placeholder="Nom d'utilisateur" name="pseudo">
                    <i class="fa-solid fa-circle-user"></i>
                </div>
                <div class="input-box">
                    <input type="password" placeholder="Mot de passe" name="mdp">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <div class="forgot-link">
                    <a href="mot_passe_oublie.php">Mot de passe oublié ?</a>
                </div>
                <button type="submit" name="envoi" class="btn">Se connecter</button>
                <p>Nos liens sociaux</p>
                <div class="social-icons">
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
                    <a href="#"><i class="fa-brands fa-twitter"></i></a>
                    <a href="#"><i class="fa-brands fa-google"></i></a>
                    <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
                </div>
            </form>
        </div>
        <!-- Toggle Box -->
        <div class="toggle-box">
            <div class="toggle-panel toggle-left">
                <h1>Bienvenue !</h1>
                <p>Sur la page de gestion des inscriptions du groupe scolaire Nahaclan</p>
            </div>
        </div>
    </div>

    <script src="connexion.js"></script>
</body>
</html>