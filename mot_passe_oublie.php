<?php
session_start();
$host="localhost";
$user="root";
$password="";
$dbname="nahaclan";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

$erreur = "";

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pseudo = trim($_POST['pseudo']);
    $email = trim($_POST['email']);

    if(!empty($pseudo) && !empty($email)){
        // Correction de "FOM" en "FROM"
        $sql="SELECT id FROM users WHERE pseudo=? AND email=?";
        $smt=$pdo->prepare($sql);
        $smt->execute([$pseudo, $email]);
        $user=$smt->fetch(PDO::FETCH_ASSOC);

        if($user){
            $_SESSION['id_reset'] = $user['id']; // Utilisation d'un nom de session spécifique
            header('Location: reinitialisation.php');
            exit();
        } else {
            $erreur = "Le pseudo ou l'email est incorrect";
        }
    } else {
        $erreur = "Veuillez remplir tous les champs";
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mot de passe oublié</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css"/>
    <style>
       body {
    font-family: 'Poppins', sans-serif;
    background: linear-gradient(135deg, #5b2d8b 0%, #9f6bff 100%);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}
.container {
    text-align: center;
}

/* Titre */
h2 {
    color: #fff;
    text-align: center;
    margin-bottom: 20px;
}

/* Formulaire */
form {
    background: #fff;
    padding: 25px;
    border-radius: 20px;
    width: 350px;
     max-width: 400px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    animation: fadeIn 0.5s ease-in-out;
}


/* Labels */
label {
    display: block;
    margin-bottom: 5px;
    font-weight: 600;
    color: #333;
}

/* Inputs */
input {
    width: 100%;
    padding: 10px;
    margin-bottom: 15px;

    border: 1px solid #ddd;
    border-radius: 12px;

    transition: all 0.3s ease;
}

input:focus {
    border-color: #7a3fbf;
    box-shadow: 0 0 8px rgba(122, 63, 191, 0.4);
    transform: scale(1.02);
    outline: none;
}

/* Bouton */
button {
    background: linear-gradient(135deg, #5d1f86, #7a3fbf);
    color: white;

    padding: 12px;
    width: 100%;

    border: none;
    border-radius: 12px;

    cursor: pointer;
    font-size: 16px;
    font-weight: 600;

    transition: all 0.3s ease;
}

/* Hover bouton */
button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(122, 63, 191, 0.4);
}
p{
    margin-top: 25px;
}

/* Animation d’apparition */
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
/* ===== MODALE ===== */
.modal-overlay {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.55);
    z-index: 9999;
    justify-content: center;
    align-items: center;
}

.modal-overlay.show {
    display: flex;
}

.modal-box {
    background: #ffffff;
    border-radius: 16px;
    padding: 40px 35px;
    width: 380px;
    max-width: 90vw;
    text-align: center;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.3);
    animation: popIn 0.3s ease;
}

@keyframes popIn {
    from { transform: scale(0.8); opacity: 0; }
    to   { transform: scale(1);   opacity: 1; }
}

.modal-icon {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    background: #f2e6ff;
    display: flex;
    justify-content: center;
    align-items: center;
    margin: 0 auto 20px;
}

.modal-icon i {
    font-size: 28px;
    color: #7b3fe4;
}

.modal-box h2 {
    font-size: 22px;
    color: #4b216f;
    margin-bottom: 12px;
    font-weight: 600;
}

.modal-box p {
    font-size: 15px;
    color: #666;
    line-height: 1.6;
    margin-bottom: 28px;
}

.modal-btn {
    background: linear-gradient(135deg, #7b3fe4, #9f6bff);
    color: #fff;
    border: none;
    padding: 13px 40px;
    border-radius: 25px;
    font-size: 15px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
    font-family: 'Poppins', sans-serif;
}

.modal-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(123, 63, 228, 0.45);
}
    </style>
</head>
<body>
    <div class="container">
    <h1>Récupération de compte</h1>
    <?php if($erreur): ?>
        <div class="modal-overlay show">
            <div class="modal-box">
                <div class="modal-icon">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <h2>Erreur de récupération</h2>
                <p><?php echo $erreur; ?></p>
                <button class="modal-btn" onclick="fermerModal()">Réessayer</button>
            </div>
        </div>
    <?php endif; ?>
    <form action="mot_passe_oublie.php" method="POST">
        <label>Votre pseudo :</label><br>
        <input type="text" name="pseudo" required><br><br>
        
        <label>Votre e-mail :</label><br>
        <input type="email" name="email" required><br><br>
        
        <button type="submit">Vérifier mes informations</button>
        <p><a href="connexion.php">Retour à la connexion</a></p>
    </form>
    </div>
</body>
<script>
    function fermerModal() {
        document.querySelector('.modal-overlay').classList.remove('show');
    }
</script>
</html>