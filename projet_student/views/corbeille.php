<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

// Actions envoyées en POST : restaurer ou supprimer définitivement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = (int) $_POST['id'];
    $action = $_POST['action'] ?? '';

    if ($action === 'restaurer') {
        $pdo->prepare('UPDATE etudiants SET deleted_at = NULL WHERE id = ?')->execute([$id]);
        message_flash('success', 'Étudiant restauré', 'Il est de nouveau dans la liste des étudiants.');
        header('Location: corbeille.php');
        exit;
    }

    if ($action === 'supprimer') {
        // On supprime aussi la photo du dossier uploads/
        $stmt = $pdo->prepare('SELECT photo FROM etudiants WHERE id = ? AND deleted_at IS NOT NULL');
        $stmt->execute([$id]);
        $etudiant = $stmt->fetch();
        if ($etudiant) {
            supprimer_photo($etudiant['photo']);
            $pdo->prepare('DELETE FROM etudiants WHERE id = ?')->execute([$id]);
        }
        message_flash('success', 'Étudiant supprimé définitivement', 'Il ne peut plus être restauré.');
        header('Location: corbeille.php');
        exit;
    }
}

$etudiants = $pdo->query('SELECT e.*, d.nom AS departement
                          FROM etudiants e JOIN departements d ON d.id = e.departement_id
                          WHERE e.deleted_at IS NOT NULL
                          ORDER BY e.deleted_at DESC')->fetchAll();

$titre = 'Corbeille - Gestion Etudiant';
$page = 'corbeille';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Corbeille</h1>
</div>

<div class="card">
    <?php if (count($etudiants) === 0): ?>
        <p>La corbeille est vide.</p>
    <?php else: ?>
        <p class="muted"><?= count($etudiants) ?> étudiant(s) dans la corbeille</p>
        <div class="table-scroll">
            <table>
                <tr>
                    <th>Photo</th>
                    <th>Matricule</th>
                    <th>Nom et prénom</th>
                    <th>Département</th>
                    <th>Supprimé le</th>
                    <th>Actions</th>
                </tr>
                <?php foreach ($etudiants as $e): ?>
                <tr>
                    <td><?= avatar($e, 'petit') ?></td>
                    <td><span class="badge"><?= h($e['matricule']) ?></span></td>
                    <td><?= h($e['nom'] . ' ' . $e['prenom']) ?></td>
                    <td><?= h($e['departement']) ?></td>
                    <td><?= h(date('d/m/Y H:i', strtotime($e['deleted_at']))) ?></td>
                    <td class="actions">
                        <button type="button" class="btn btn-petit btn-noir"
                                onclick="envoyer('restaurer', <?= $e['id'] ?>)">Restaurer</button>
                        <button type="button" class="btn btn-petit btn-rouge"
                                onclick="confirmerSuppression(<?= $e['id'] ?>)">Supprimer définitivement</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<!-- Formulaire caché utilisé par les deux boutons -->
<form id="form-action" method="post">
    <?= champ_csrf() ?>
    <input type="hidden" name="action" id="action">
    <input type="hidden" name="id" id="id-etudiant">
</form>

<script>
function envoyer(action, id) {
    document.getElementById('action').value = action;
    document.getElementById('id-etudiant').value = id;
    document.getElementById('form-action').submit();
}

// Avertissement avant la suppression définitive
function confirmerSuppression(id) {
    Swal.fire({
        title: 'Suppression définitive',
        text: 'Cet étudiant et sa photo seront effacés pour toujours. Cette action est irréversible.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Oui, supprimer définitivement',
        cancelButtonText: 'Annuler'
    }).then(function (result) {
        if (result.isConfirmed) {
            envoyer('supprimer', id);
        }
    });
}

</script>

<?php include '../includes/footer.php'; ?>
