<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

// Cartes statistiques
$total        = (int) $pdo->query('SELECT COUNT(*) FROM etudiants WHERE deleted_at IS NULL')->fetchColumn();
$nb_dep       = (int) $pdo->query('SELECT COUNT(*) FROM departements')->fetchColumn();
$nb_corbeille = (int) $pdo->query('SELECT COUNT(*) FROM etudiants WHERE deleted_at IS NOT NULL')->fetchColumn();
$ce_mois      = (int) $pdo->query('SELECT COUNT(*) FROM etudiants WHERE deleted_at IS NULL
                                   AND MONTH(created_at) = MONTH(CURDATE()) AND YEAR(created_at) = YEAR(CURDATE())')->fetchColumn();

// 6 derniers étudiants inscrits
$derniers = $pdo->query('SELECT e.*, d.nom AS departement, p.nom AS parcours
                         FROM etudiants e JOIN departements d ON d.id = e.departement_id
                         JOIN parcours p ON p.id = e.parcours_id
                         WHERE e.deleted_at IS NULL
                         ORDER BY e.id DESC LIMIT 6')->fetchAll();

$titre = 'Tableau de bord - ' . NOM_ETABLISSEMENT;
$page = 'accueil';
include '../includes/header.php';
?>

<!-- Message de bienvenue -->
<section class="hero">
    <div>
        <h1>Bonjour, <?= h($_SESSION['nom']) ?></h1>
        <p>Bienvenue sur votre tableau de bord. Voici un aperçu de vos étudiants.</p>
    </div>
    <a href="ajouter.php" class="btn btn-blanc"><span class="icone i-plus"></span>Ajouter un étudiant</a>
</section>

<!-- Cartes statistiques -->
<div class="stats">
    <div class="stat">
        <div class="stat-icone fond-azur"><span class="icone i-etudiants"></span></div>
        <div><div class="valeur"><?= $total ?></div><div class="etiquette-stat">Étudiants inscrits</div></div>
    </div>
    <div class="stat">
        <div class="stat-icone fond-ocean"><span class="icone i-departement"></span></div>
        <div><div class="valeur"><?= $nb_dep ?></div><div class="etiquette-stat">Départements</div></div>
    </div>
    <div class="stat">
        <div class="stat-icone fond-nuit"><span class="icone i-ajouter"></span></div>
        <div><div class="valeur"><?= $ce_mois ?></div><div class="etiquette-stat">Inscrits ce mois-ci</div></div>
    </div>
    <div class="stat">
        <div class="stat-icone fond-pastel"><span class="icone i-corbeille"></span></div>
        <div><div class="valeur"><?= $nb_corbeille ?></div><div class="etiquette-stat">Dans la corbeille</div></div>
    </div>
</div>

<!-- Dernières inscriptions -->
<div class="card">
    <div class="entete-carte">
        <h3>Dernières inscriptions</h3>
        <a href="liste.php" class="lien">Voir tous les étudiants</a>
    </div>
    <?php if (count($derniers) === 0): ?>
        <p class="muted">Aucun étudiant pour le moment.</p>
    <?php else: ?>
        <div class="table-scroll">
            <table>
                <tr>
                    <th>Étudiant</th>
                    <th>Matricule</th>
                    <th>Département</th>
                    <th>Parcours</th>
                    <th>Niveau</th>
                </tr>
                <?php foreach ($derniers as $d): ?>
                <tr>
                    <td>
                        <a href="detail.php?id=<?= $d['id'] ?>" class="dernier">
                            <?= avatar($d, 'petit') ?>
                            <strong><?= h($d['nom'] . ' ' . $d['prenom']) ?></strong>
                        </a>
                    </td>
                    <td><span class="badge"><?= h($d['matricule']) ?></span></td>
                    <td><?= h($d['departement']) ?></td>
                    <td><?= h($d['parcours']) ?></td>
                    <td><?= h($d['niveau']) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
