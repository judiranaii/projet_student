<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

$erreur_email = '';
$erreur_mdp = '';

// Récupérer l'administrateur connecté
$stmt = $pdo->prepare('SELECT * FROM admin WHERE id = ?');
$stmt->execute([$_SESSION['admin_id']]);
$admin = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- Changer l'e-mail -----
    if ($action === 'email') {
        $nouvel_email = trim($_POST['nouvel_email'] ?? '');
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';

        if (!filter_var($nouvel_email, FILTER_VALIDATE_EMAIL)) {
            $erreur_email = "L'e-mail n'est pas valide.";
        } elseif (!password_verify($mot_de_passe, $admin['password'])) {
            $erreur_email = 'Mot de passe incorrect.';
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM admin WHERE email = ? AND id != ?');
            $stmt->execute([$nouvel_email, $admin['id']]);
            if ($stmt->fetchColumn() > 0) {
                $erreur_email = 'Cet e-mail est déjà utilisé.';
            } else {
                $pdo->prepare('UPDATE admin SET email = ? WHERE id = ?')->execute([$nouvel_email, $admin['id']]);
                $_SESSION['email'] = $nouvel_email;
                $admin['email'] = $nouvel_email;
                message_flash('success', 'E-mail modifié', 'Votre nouvelle adresse e-mail est enregistrée.');
                header('Location: compte.php');
                exit;
            }
        }
    }

    // ----- Changer le mot de passe -----
    if ($action === 'mdp') {
        $ancien       = $_POST['ancien'] ?? '';
        $nouveau      = $_POST['nouveau'] ?? '';
        $confirmation = $_POST['confirmation'] ?? '';

        if (!password_verify($ancien, $admin['password'])) {
            $erreur_mdp = "L'ancien mot de passe est incorrect.";
        } elseif (strlen($nouveau) < 6) {
            $erreur_mdp = 'Le nouveau mot de passe doit contenir au moins 6 caractères.';
        } elseif ($nouveau !== $confirmation) {
            $erreur_mdp = 'La confirmation ne correspond pas au nouveau mot de passe.';
        } else {
            $hash = password_hash($nouveau, PASSWORD_DEFAULT);
            $pdo->prepare('UPDATE admin SET password = ? WHERE id = ?')->execute([$hash, $admin['id']]);
            message_flash('success', 'Mot de passe modifié', 'Utilisez-le à votre prochaine connexion.');
            header('Location: compte.php');
            exit;
        }
    }
}

$titre = 'Gérer mon compte';
$page = 'parametres';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Gérer mon compte</h1>
</div>

<div class="card">
    <h3>Informations de l'administrateur</h3>
    <p><strong>Nom :</strong> <?= h($admin['name']) ?></p>
    <p><strong>E-mail :</strong> <?= h($admin['email']) ?></p>
</div>

<div class="deux-colonnes">
    <div class="card">
        <h3>Changer l'e-mail</h3>
        <?php if ($erreur_email): ?><div class="erreur"><?= h($erreur_email) ?></div><?php endif; ?>

        <form method="post">
    <?= champ_csrf() ?>
            <input type="hidden" name="action" value="email">
            <label>Nouvel e-mail
                <input type="email" name="nouvel_email" required>
            </label>
            <label>Mot de passe actuel (pour confirmer)
                <input type="password" name="mot_de_passe" required>
            </label>
            <button type="submit" class="btn">Changer l'e-mail</button>
        </form>
    </div>

    <div class="card">
        <h3>Changer le mot de passe</h3>
        <?php if ($erreur_mdp): ?><div class="erreur"><?= h($erreur_mdp) ?></div><?php endif; ?>

        <form method="post">
    <?= champ_csrf() ?>
            <input type="hidden" name="action" value="mdp">
            <label>Ancien mot de passe
                <input type="password" name="ancien" required>
            </label>
            <label>Nouveau mot de passe (6 caractères minimum)
                <input type="password" name="nouveau" required>
            </label>
            <label>Confirmer le nouveau mot de passe
                <input type="password" name="confirmation" required>
            </label>
            <button type="submit" class="btn">Changer le mot de passe</button>
        </form>
    </div>
</div>

<div class="card">
    <a href="../logout.php" class="btn btn-rouge" onclick="confirmerDeconnexion(event)">Se déconnecter</a>
</div>

<?php include '../includes/footer.php'; ?>
