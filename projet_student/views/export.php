<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

// Export PDF de la liste des étudiants (avec la recherche et le filtre en cours)
//   export.php?format=pdf  -> page prête à imprimer / enregistrer en PDF
$recherche = trim($_GET['q'] ?? '');
$filtre_dep = (int) ($_GET['departement'] ?? 0);
list($where, $params) = filtre_etudiants($recherche, $filtre_dep);

$sql = 'SELECT e.*, d.nom AS departement, p.nom AS parcours
        FROM etudiants e JOIN departements d ON d.id = e.departement_id
                         JOIN parcours p ON p.id = e.parcours_id'
     . $where . ' ORDER BY d.nom, e.matricule';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll();

// =================== PDF (impression) ===================
$nom_filtre = '';
if ($filtre_dep > 0) {
    $stmt = $pdo->prepare('SELECT nom FROM departements WHERE id = ?');
    $stmt->execute([$filtre_dep]);
    $nom_filtre = (string) $stmt->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Liste des étudiants</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        body { font-family: Arial, sans-serif; color: #04202E; margin: 20px; }
        h1 { margin: 0 0 .3rem; font-size: 1.5rem; }
        .infos { color: #0F5E83; margin-bottom: 1rem; font-size: .9rem; }
        table { width: 100%; border-collapse: collapse; font-size: .85rem; }
        th { background: #04202E; color: #98D5EE; text-align: left; padding: 6px 8px; }
        td { border-bottom: 1px solid #98D5EE; padding: 6px 8px; }
        tr:nth-child(even) td { background: #E1F2FA; }
        button { padding: .6rem 1.2rem; background: #1786B4; color: #FFFFFF; border: none; border-radius: 8px; font-weight: bold; cursor: pointer; margin-bottom: 1rem; }
        @media print { button { display: none; } }
    </style>
</head>
<body>
    <button type="button" onclick="window.print()">Imprimer / Enregistrer en PDF</button>

    <h1>Liste des étudiants</h1>
    <div class="infos">
        Gestion Etudiant - édité le <?= date('d/m/Y à H:i') ?> -
        <?= count($etudiants) ?> étudiant(s)
        <?php if ($nom_filtre !== ''): ?> - Département : <?= h($nom_filtre) ?><?php endif; ?>
        <?php if ($recherche !== ''): ?> - Recherche : « <?= h($recherche) ?> »<?php endif; ?>
    </div>

    <?php if (count($etudiants) === 0): ?>
        <p>Aucun étudiant à exporter.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Matricule</th>
            <th>Nom et prénom</th>
            <th>Département</th>
            <th>Parcours</th>
            <th>Niveau</th>
            <th>E-mail</th>
            <th>Téléphone</th>
            <th>Ville</th>
        </tr>
        <?php foreach ($etudiants as $e): ?>
        <tr>
            <td><?= h($e['matricule']) ?></td>
            <td><?= h($e['nom'] . ' ' . $e['prenom']) ?></td>
            <td><?= h($e['departement']) ?></td>
            <td><?= h($e['parcours']) ?></td>
            <td><?= h($e['niveau']) ?></td>
            <td><?= h($e['email']) ?></td>
            <td><?= h($e['telephone']) ?></td>
            <td><?= h($e['ville']) ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
    <?php endif; ?>

    <script>
        // Ouvre directement la fenêtre d'impression : choisissez « Enregistrer en PDF »
        window.onload = function () { window.print(); };
    </script>
</body>
</html>
