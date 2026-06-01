<?php
session_start();

if (!isset($_SESSION['id_reset'])) {
    header('Location: mot_passe_oublie.php');
    exit();
}

$host="localhost";
$user="root";
$password="";
$dbname="nahaclan";
$pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);

$message = "";
$succes = false;

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['new_password'])){
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    $user_id = $_SESSION['id_reset'];

    if($new_password === $confirm_password){
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET mdp=? WHERE id=?";
        $smt = $pdo->prepare($sql);
        
        if($smt->execute([$hashed_password, $user_id])){
            $message = "Mot de passe réinitialisé avec succès !";
            $succes = true;
            unset($_SESSION['id_reset']);
        } else {
            $message = "Erreur lors de la mise à jour.";
        }
    } else {
        $message = "Les mots de passe ne correspondent pas.";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouveau mot de passe</title>
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #5b2d8b 0%, #9f6bff 100%);
            padding: 20px;
            min-height: 100vh;
            margin: 0;
        }
        h2 {
            text-align: center;
        }
        form {
            background: #fff;
            padding: 20px;
            border-radius: 15px;
            max-width: 400px;
            margin: 20px auto;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
              animation: fadeIn 0.5s ease-in-out;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        input {
            width: 80%;
            padding: 8px;
            margin-bottom: 15px;
            border: 1px solid #ccc;
            border-radius: 10px;
        }
        input:focus {
            border-color: #5d1f86;
            outline: none;
            box-shadow: 0 0 5px rgba(93, 31, 134, 0.5);
        }
        button {
            background-color: #5d1f86;
            color: white;
            padding: 10px 15px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 16px;
            margin: auto;
            display: block;
        }
        button:hover {
            transform: translateY(-2px);
            background-color: #7a3fbf;
            box-shadow: 0 4px 15px rgba(122, 63, 191, 0.3);
        }

        @keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

        /* ===== MODAL ===== */
        .modal-overlay {
            display: none; /* caché par défaut */
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.show {
            display: flex; /* visible quand la classe "show" est présente */
        }
        .modal-box {
            background: #fff;
            border-radius: 15px;
            padding: 30px 40px;
            max-width: 380px;
            width: 90%;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            animation: popIn 0.3s ease;
        }
        @keyframes popIn {
            from { transform: scale(0.8); opacity: 0; }
            to   { transform: scale(1);   opacity: 1; }
        }
        .modal-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
        .modal-icon.erreur { color: #e74c3c; }
        .modal-icon.succes { color: #2ecc71; }

        .modal-box h3 {
            margin: 0 0 10px;
            color: #333;
        }
        .modal-box p {
            color: #555;
            margin-bottom: 20px;
        }
        .modal-btn {
            background-color: #5d1f86;
            color: white;
            padding: 10px 25px;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            font-size: 15px;
            text-decoration: none;
            display: inline-block;
        }
        .modal-btn:hover {
            background-color: #7a3fbf;
        }
    </style>
</head>
<body>
    <h2>Définir un nouveau mot de passe</h2>

    <!-- MODAL (affiché si un message existe) -->
    <?php if($message): ?>
    <div class="modal-overlay show" id="modal">
        <div class="modal-box">
            <div class="modal-icon <?= $succes ? 'succes' : 'erreur' ?>">
                <?php if($succes): ?>
                    <i class="fa-solid fa-circle-check"></i>
                <?php else: ?>
                    <i class="fa-solid fa-triangle-exclamation"></i>
                <?php endif; ?>
            </div>
            <h3><?= $succes ? 'Succès !' : 'Erreur' ?></h3>
            <p><?= htmlspecialchars($message) ?></p>

            <?php if($succes): ?>
                <!-- Succès : bouton vers la connexion -->
                <a href="connexion.php" class="modal-btn">Se connecter</a>
            <?php else: ?>
                <!-- Erreur : fermer le modal pour réessayer -->
                <button class="modal-btn" onclick="fermerModal()">Réessayer</button>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- FORMULAIRE (masqué en cas de succès) -->
    <?php if(!$succes): ?>
    <form method="POST">
        <label>Nouveau mot de passe :</label>
        <input type="password" name="new_password" required><br>

        <label>Confirmez le mot de passe :</label>
        <input type="password" name="confirm_password" required><br>

        <button type="submit">Enregistrer</button>
    </form>
    <?php endif; ?>

    <script>
        function fermerModal() {
            document.getElementById('modal').classList.remove('show');
        }
    </script>
</body>
</html>