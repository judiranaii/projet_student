<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';
require_once '../includes/listes.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: liste.php');
    exit;
}

$stmt = $pdo->prepare('SELECT e.*, d.nom AS departement, p.nom AS parcours
                       FROM etudiants e JOIN departements d ON d.id = e.departement_id
                         JOIN parcours p ON p.id = e.parcours_id
                       WHERE e.id = ? AND e.deleted_at IS NULL');
$stmt->execute([(int) $_GET['id']]);
$e = $stmt->fetch();

if (!$e) {
    header('Location: liste.php');
    exit;
}

// Affiche "Non renseigné" si le champ est vide
function valeur($texte)
{
    return $texte !== null && $texte !== '' ? h($texte) : '<span class="muted">Non renseigné</span>';
}

$age = calculer_age($e['date_naissance']);

$interets = $e['interets'] ? explode(',', $e['interets']) : [];
$noms_interets = [];
foreach ($interets as $cle) {
    $noms_interets[] = $interets_possibles[$cle] ?? $cle;
}

$titre = 'Détails de l\'étudiant';
$page = 'etudiants';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Détails de l'étudiant</h1>
    <div>
        <a href="modifier.php?id=<?= $e['id'] ?>" class="btn">Modifier</a>
        <a href="liste.php" class="btn btn-gris"><span class="icone i-retour"></span> Retour</a>
    </div>
</div>

<div class="card">
    <div class="detail-entete">
        <?= avatar($e, 'grand') ?>
        <div>
            <h2><?= h($e['nom'] . ' ' . $e['prenom']) ?></h2>
            <span class="badge">Matricule <?= h($e['matricule']) ?></span>
            <span class="badge badge-noir"><?= h($e['departement']) ?></span>
        </div>
    </div>

    <div class="detail-grid">
        <div><span class="etiquette">Parcours</span><?= valeur($e['parcours']) ?></div>
        <div><span class="etiquette">Niveau</span><?= valeur($e['niveau']) ?></div>
        <div><span class="etiquette">Sexe</span><?= $e['sexe'] === 'M' ? 'Masculin' : 'Féminin' ?></div>
        <div><span class="etiquette">Nationalité</span><?= valeur($e['nationalite']) ?></div>
        <div><span class="etiquette">Date de naissance</span><?= h(date('d/m/Y', strtotime($e['date_naissance']))) ?></div>
        <div><span class="etiquette">Âge</span><?= $age !== null ? h($age) . ' ans' : valeur('') ?></div>
        <div><span class="etiquette">Lieu de naissance</span><?= valeur($e['lieu_naissance']) ?></div>
        <div><span class="etiquette">Numéro CIN</span><?= ($age !== null && $age < 18) ? '<span class="muted">Non applicable (moins de 18 ans)</span>' : valeur($e['cin']) ?></div>
        <div><span class="etiquette">E-mail</span><?= valeur($e['email']) ?></div>
        <div><span class="etiquette">Téléphone</span><?= valeur($e['telephone']) ?></div>
        <div><span class="etiquette">Adresse</span><?= valeur($e['adresse']) ?></div>
        <div><span class="etiquette">Ville</span><?= valeur($e['ville']) ?></div>
        <div><span class="etiquette">Code postal</span><?= valeur($e['code_postal']) ?></div>
        <div><span class="etiquette">Contact d'urgence</span><?= valeur($e['contact_urgence']) ?></div>
        <div><span class="etiquette">Centres d'intérêt</span><?= valeur(implode(', ', $noms_interets)) ?></div>
        <div><span class="etiquette">Actualités</span><?= $e['newsletter'] ? 'Oui' : 'Non' ?></div>
        <div><span class="etiquette">Inscrit le</span><?= h(date('d/m/Y à H:i', strtotime($e['created_at']))) ?></div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
