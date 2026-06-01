<?php
require_once 'config.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom_complet = nettoyer($_POST['nom_complet']);
    $nom_utilisateur = nettoyer($_POST['nom_utilisateur']);
    $email = nettoyer($_POST['email']);
    $telephone = nettoyer($_POST['telephone']);
    $classe_niveau = nettoyer($_POST['classe_niveau']);
    $mot_de_passe = $_POST['mot_de_passe'];
    $confirmer_mot_de_passe = $_POST['confirmer_mot_de_passe'];
    
    // Validation des champs
    if (empty($nom_complet) || empty($nom_utilisateur) || empty($email) || 
        empty($telephone) || empty($classe_niveau) || empty($mot_de_passe)) {
        $erreur = "Tous les champs sont obligatoires.";
    } elseif ($mot_de_passe !== $confirmer_mot_de_passe) {
        $erreur = "Les mots de passe ne correspondent pas.";
    } elseif (strlen($mot_de_passe) < 6) {
        $erreur = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreur = "L'adresse email n'est pas valide.";
    } else {
        try {
            // Vérifier si le nom d'utilisateur existe déjà
            $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE nom_utilisateur = ?");
            $stmt->execute([$nom_utilisateur]);
            if ($stmt->fetch()) {
                $erreur = "Ce nom d'utilisateur est déjà utilisé.";
            } else {
                // Vérifier si l'email existe déjà
                $stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetch()) {
                    $erreur = "Cette adresse email est déjà utilisée.";
                } else {
                    // Hasher le mot de passe
                    $mot_de_passe_hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);
                    
                    // Insérer le nouvel utilisateur
                    $stmt = $conn->prepare("INSERT INTO utilisateurs (nom_complet, nom_utilisateur, email, telephone, classe_niveau, mot_de_passe) VALUES (?, ?, ?, ?, ?, ?)");
                    
                    if ($stmt->execute([$nom_complet, $nom_utilisateur, $email, $telephone, $classe_niveau, $mot_de_passe_hash])) {
                        // Rediriger vers la page de connexion avec un message de succès
                        header('Location: connexion.php?inscription=success');
                        exit();
                    } else {
                        $erreur = "Une erreur est survenue lors de l'inscription.";
                    }
                }
            }
        } catch(PDOException $e) {
            $erreur = "Une erreur est survenue. Veuillez réessayer.";
            error_log($e->getMessage());
        }
    }
    
    // Si erreur, rediriger avec le message d'erreur
    if (!empty($erreur)) {
        $_SESSION['erreur_inscription'] = $erreur;
        header('Location: connexion.php?mode=inscription');
        exit();
    }
}