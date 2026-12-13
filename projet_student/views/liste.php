<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

$departements = charger_departements($pdo);

// Recherche et filtre (facultatifs)
$recherche = trim($_GET['q'] ?? '');
$filtre_dep = (int) ($_GET['departement'] ?? 0);
list($where, $params) = filtre_etudiants($recherche, $filtre_dep);

// ----- Pagination : 10 étudiants par page -----
$par_page = 10;

$stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants e' . $where);
$stmt->execute($params);
$total = (int) $stmt->fetchColumn();

$nb_pages = max(1, (int) ceil($total / $par_page));
$page_courante = (int) ($_GET['page'] ?? 1);
$page_courante = min(max(1, $page_courante), $nb_pages);
$debut = ($page_courante - 1) * $par_page;

$sql = 'SELECT e.*, d.nom AS departement, p.nom AS parcours
        FROM etudiants e JOIN departements d ON d.id = e.departement_id
                         JOIN parcours p ON p.id = e.parcours_id'
     . $where . ' ORDER BY e.id DESC LIMIT ' . $par_page . ' OFFSET ' . $debut;
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$etudiants = $stmt->fetchAll();

// Adresse d'une page de la liste (on garde la recherche et le filtre)
function lien_page($numero, $recherche, $filtre_dep)
{
    return 'liste.php?' . http_build_query(['q' => $recherche, 'departement' => $filtre_dep, 'page' => $numero]);
}

// Adresse d'un export (on garde la recherche et le filtre)
$filtres_export = http_build_query(['q' => $recherche, 'departement' => $filtre_dep]);

$titre = 'Étudiants - Gestion Etudiant';
$page = 'etudiants';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Étudiants</h1>
    <div class="boutons-entete">
        <a href="export.php?format=pdf&<?= h($filtres_export) ?>" target="_blank" class="btn btn-noir"><span class="icone i-fichier"></span>Export PDF</a>
        <a href="ajouter.php" class="btn">+ Ajouter un étudiant</a>
    </div>
</div>

<div class="card">
    <form method="get" class="recherche">
        <input type="text" name="q" value="<?= h($recherche) ?>" placeholder="Nom, prénom, e-mail ou matricule...">
        <select name="departement">
            <option value="0">Tous les départements</option>
            <?php foreach ($departements as $id => $d): ?>
                <option value="<?= $id ?>" <?= $filtre_dep === $id ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn">Rechercher</button>
        <?php if ($recherche !== '' || $filtre_dep > 0): ?>
            <a href="liste.php" class="btn btn-gris">Effacer</a>
        <?php endif; ?>
    </form>

    <?php if ($total === 0): ?>
        <p>Aucun étudiant trouvé.</p>
    <?php else: ?>
        <p class="muted">Affichage de <?= $debut + 1 ?> à <?= $debut + count($etudiants) ?> sur <?= $total ?> étudiant(s)</p>

        <div class="table-scroll">
            <table>
                <tr>
                    <th>Photo</th>
                    <th>Matricule</th>
                    <th>Nom et prénom</th>
                    <th>Département</th>
                    <th>Parcours</th>
                    <th>Niveau</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($etudiants as $e): ?>
                <tr>
                    <td><?= avatar($e, 'petit') ?></td>
                    <td><span class="badge"><?= h($e['matricule']) ?></span></td>
                    <td><?= h($e['nom'] . ' ' . $e['prenom']) ?></td>
                    <td><?= h($e['departement']) ?></td>
                    <td><?= h($e['parcours']) ?></td>
                    <td><?= h($e['niveau']) ?></td>
                    <td class="actions">
                        <a href="detail.php?id=<?= $e['id'] ?>" class="btn btn-petit btn-noir">Voir</a>
                        <a href="modifier.php?id=<?= $e['id'] ?>" class="btn btn-petit">Modifier</a>
                        <button type="button" class="btn btn-petit btn-rouge"
                                onclick="confirmerSuppression(<?= $e['id'] ?>)">Supprimer</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>

        <?php if ($nb_pages > 1): ?>
        <!-- Pagination -->
        <div class="pagination">
            <span class="muted">Page <?= $page_courante ?> sur <?= $nb_pages ?></span>
            <div class="pages">
                <?php if ($page_courante > 1): ?>
                    <a href="<?= h(lien_page($page_courante - 1, $recherche, $filtre_dep)) ?>">&laquo; Précédent</a>
                <?php else: ?>
                    <span class="inactive">&laquo; Précédent</span>
                <?php endif; ?>

                <?php for ($n = max(1, $page_courante - 2); $n <= min($nb_pages, $page_courante + 2); $n++): ?>
                    <?php if ($n === $page_courante): ?>
                        <span class="courante"><?= $n ?></span>
                    <?php else: ?>
                        <a href="<?= h(lien_page($n, $recherche, $filtre_dep)) ?>"><?= $n ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page_courante < $nb_pages): ?>
                    <a href="<?= h(lien_page($page_courante + 1, $recherche, $filtre_dep)) ?>">Suivant &raquo;</a>
                <?php else: ?>
                    <span class="inactive">Suivant &raquo;</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Formulaire caché : envoie l'étudiant à la corbeille (POST) -->
<form id="form-supprimer" method="post" action="supprimer.php">
    <?= champ_csrf() ?>
    <input type="hidden" name="id" id="id-supprimer">
</form>

<script>
function confirmerSuppression(id) {
    Swal.fire({
        title: 'Supprimer cet étudiant ?',
        text: 'Il sera déplacé dans la corbeille. Vous pourrez le restaurer.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, supprimer',
        cancelButtonText: 'Annuler'
    }).then(function (result) {
        if (result.isConfirmed) {
            document.getElementById('id-supprimer').value = id;
            document.getElementById('form-supprimer').submit();
        }
    });
}

</script>

<?php include '../includes/footer.php'; ?>
