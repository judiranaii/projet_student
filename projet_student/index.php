<?php
// Page de connexion (réservée à l'administrateur)
session_start();
require_once 'config/database.php';
require_once 'includes/fonctions.php';

// Déjà connecté : on va directement au tableau de bord
if (isset($_SESSION['admin_id'])) {
    header('Location: views/accueil.php');
    exit;
}

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM admin WHERE email = ?');
    $stmt->execute([$email]);
    $admin = $stmt->fetch();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['nom'] = $admin['name'];
        $_SESSION['email'] = $admin['email'];
        header('Location: views/accueil.php');
        exit;
    } else {
        $erreur = 'E-mail ou mot de passe incorrect.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - <?= h(NOM_ETABLISSEMENT) ?></title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-body">

<div class="decor">
    <span class="orb orb1"></span><span class="orb orb2"></span><span class="orb orb3"></span>
</div>

<div class="login-card">
    <div class="login-logo"><span class="icone i-graduation"></span></div>
    <h2><?= h(NOM_ETABLISSEMENT) ?></h2>
    <p class="muted">Espace réservé à l'administrateur</p>

    <?php if ($erreur): ?>
        <div class="erreur"><?= htmlspecialchars($erreur) ?></div>
    <?php endif; ?>

    <form method="post">
    <?= champ_csrf() ?>
        <label>Adresse e-mail
            <input type="email" name="email" required>
        </label>
        <label>Mot de passe
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn-large">Se connecter</button>
    </form>
</div>

</body>
</html>
