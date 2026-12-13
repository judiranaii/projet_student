<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

// Vérifie les champs d'un département (ajout ou modification) et retourne la liste des erreurs
// $id = 0 pour un nouveau département, sinon l'id du département modifié
function valider_departement($pdo, $nom, $prefixe, $liste, $id)
{
    $erreurs = [];

    if ($nom === '') {
        $erreurs[] = 'Le nom du département est obligatoire.';
    } elseif (mb_strlen($nom) > 100) {
        $erreurs[] = 'Le nom est trop long (100 caractères maximum).';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM departements WHERE nom = ? AND id != ?');
        $stmt->execute([$nom, $id]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = 'Ce département existe déjà.';
        }
    }

    if ($prefixe < 10000 || $prefixe % 10000 !== 0) {
        $erreurs[] = 'Le début du matricule doit être un multiple de 10000 (ex : 50000).';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM departements WHERE prefixe = ? AND id != ?');
        $stmt->execute([$prefixe, $id]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs[] = 'Ce début de matricule est déjà utilisé par un autre département.';
        }
    }

    if (count($liste) === 0) {
        $erreurs[] = 'Indiquez au moins un parcours.';
    } else {
        foreach ($liste as $p) {
            if (mb_strlen($p) > 50) {
                $erreurs[] = 'Un parcours ne doit pas dépasser 50 caractères.';
                break;
            }
        }
    }

    // En modification : un parcours utilisé par des étudiants ne peut pas être retiré
    if ($id > 0) {
        $stmt = $pdo->prepare('SELECT DISTINCT p.nom
                               FROM parcours p JOIN etudiants e ON e.parcours_id = p.id
                               WHERE p.departement_id = ?');
        $stmt->execute([$id]);
        foreach ($stmt->fetchAll() as $ligne) {
            if (!in_array($ligne['nom'], $liste)) {
                $erreurs[] = 'Le parcours « ' . $ligne['nom'] . ' » est utilisé par des étudiants : il ne peut pas être retiré.';
            }
        }
    }

    return $erreurs;
}

// Parcours de chaque département : [id_departement => [id_parcours => nom]]
$parcours_par_dep = [];
foreach (charger_departements($pdo) as $dep) {
    $parcours_par_dep[$dep['id']] = $dep['parcours'];
}

$erreurs = [];
$id_modif = 0;              // 0 = formulaire d'ajout, sinon id du département en cours de modification
$nb_etudiants_modif = 0;    // nombre d'étudiants du département modifié

// Valeurs du formulaire (ajout : le prochain début de matricule libre est proposé)
$nom = '';
$prefixe = (int) $pdo->query('SELECT MAX(prefixe) FROM departements')->fetchColumn() + 10000;
$parcours_texte = '';

// Modification demandée (lien "Modifier" ou formulaire de modification envoyé)
if (isset($_GET['modifier']) && is_numeric($_GET['modifier'])) {
    $id_modif = (int) $_GET['modifier'];
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'modifier') {
    $id_modif = (int) ($_POST['id'] ?? 0);
}

if ($id_modif > 0) {
    $stmt = $pdo->prepare('SELECT * FROM departements WHERE id = ?');
    $stmt->execute([$id_modif]);
    $departement = $stmt->fetch();
    if (!$departement) {
        header('Location: departements.php');
        exit;
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE departement_id = ?');
    $stmt->execute([$id_modif]);
    $nb_etudiants_modif = (int) $stmt->fetchColumn();

    // Le formulaire est rempli avec les valeurs actuelles
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        $nom = $departement['nom'];
        $prefixe = (int) $departement['prefixe'];
        $parcours_texte = implode(', ', $parcours_par_dep[$id_modif] ?? []);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- Ajouter ou modifier un département -----
    if ($action === 'ajouter' || $action === 'modifier') {
        $nom = trim($_POST['nom'] ?? '');
        $prefixe = (int) ($_POST['prefixe'] ?? 0);
        $parcours_texte = trim($_POST['parcours'] ?? '');

        // Si le département a déjà des étudiants, son début de matricule ne change pas
        if ($id_modif > 0 && $nb_etudiants_modif > 0) {
            $prefixe = (int) $departement['prefixe'];
        }

        // Liste des parcours : séparés par des virgules, sans doublon
        $liste = [];
        foreach (array_filter(array_map('trim', explode(',', $parcours_texte)), 'strlen') as $p) {
            $liste[mb_strtolower($p)] = $p;   // pas de doublon, même avec une casse différente
        }
        $liste = array_values($liste);

        $erreurs = valider_departement($pdo, $nom, $prefixe, $liste, $id_modif);

        if (empty($erreurs)) {
            $pdo->beginTransaction();
            if ($action === 'modifier') {
                $pdo->prepare('UPDATE departements SET nom = ?, prefixe = ? WHERE id = ?')
                    ->execute([$nom, $prefixe, $id_modif]);
                $id_dep = $id_modif;

                // Parcours retirés de la liste : on les supprime (la validation a vérifié qu'ils sont inutilisés)
                foreach ($parcours_par_dep[$id_dep] ?? [] as $id_parcours => $nom_parcours) {
                    if (!in_array($nom_parcours, $liste)) {
                        $pdo->prepare('DELETE FROM parcours WHERE id = ?')->execute([$id_parcours]);
                    }
                }
                $deja = $parcours_par_dep[$id_dep] ?? [];
                message_flash('success', 'Département modifié', 'Les modifications sont enregistrées.');
            } else {
                $pdo->prepare('INSERT INTO departements (nom, prefixe) VALUES (?, ?)')
                    ->execute([$nom, $prefixe]);
                $id_dep = (int) $pdo->lastInsertId();
                $deja = [];
                message_flash('success', 'Département enregistré', 'Le département a été ajouté.');
            }

            // Nouveaux parcours : on les ajoute dans la table parcours
            foreach ($liste as $nom_parcours) {
                if (!in_array($nom_parcours, $deja)) {
                    $pdo->prepare('INSERT INTO parcours (nom, departement_id) VALUES (?, ?)')
                        ->execute([$nom_parcours, $id_dep]);
                }
            }
            $pdo->commit();
            header('Location: departements.php');
            exit;
        }
        message_flash('warning', 'Enregistrement impossible', 'Veuillez corriger les erreurs indiquées.');
    }

    // ----- Supprimer un département (seulement s'il est vide) -----
    if ($action === 'supprimer' && isset($_POST['id']) && is_numeric($_POST['id'])) {
        $id = (int) $_POST['id'];
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE departement_id = ?');
        $stmt->execute([$id]);
        if ($stmt->fetchColumn() > 0) {
            message_flash('warning', 'Suppression impossible', 'Ce département contient des étudiants (corbeille comprise).');
        } else {
            $pdo->prepare('DELETE FROM departements WHERE id = ?')->execute([$id]);
            message_flash('success', 'Département supprimé', 'Le département a été supprimé définitivement.');
            header('Location: departements.php');
            exit;
        }
    }
}

// Liste des départements avec le nombre d'étudiants (corbeille comprise)
$liste_departements = $pdo->query('SELECT d.*, COUNT(e.id) AS total
                                   FROM departements d
                                   LEFT JOIN etudiants e ON e.departement_id = d.id
                                   GROUP BY d.id, d.nom, d.prefixe
                                   ORDER BY d.prefixe')->fetchAll();

$titre = 'Départements - Gestion Etudiant';
$page = 'departements';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Départements</h1>
</div>

<?php if ($erreurs): ?>
    <div class="erreur">
        <ul>
            <?php foreach ($erreurs as $msg): ?>
                <li><?= h($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <h3><?= $id_modif > 0 ? 'Modifier le département' : 'Insérer un département' ?></h3>

    <form method="post" action="departements.php">
        <?= champ_csrf() ?>
        <input type="hidden" name="action" value="<?= $id_modif > 0 ? 'modifier' : 'ajouter' ?>">
        <input type="hidden" name="id" value="<?= $id_modif ?>">

        <div class="grid">
            <label>Nom du département *
                <input type="text" name="nom" value="<?= h($nom) ?>" placeholder="Ex : Tourisme">
            </label>
            <label>Début des matricules *
                <input type="number" name="prefixe" value="<?= h($prefixe) ?>" step="10000" min="10000"
                       <?= $nb_etudiants_modif > 0 ? 'readonly' : '' ?>>
                <?php if ($nb_etudiants_modif > 0): ?>
                    <small class="muted">Non modifiable : ce département contient déjà des étudiants.</small>
                <?php endif; ?>
            </label>
            <label>Parcours * (séparés par une virgule)
                <input type="text" name="parcours" value="<?= h($parcours_texte) ?>" placeholder="Ex : Hôtellerie, Guide touristique">
            </label>
        </div>
        <div class="boutons">
            <button type="submit" class="btn"><?= $id_modif > 0 ? 'Enregistrer les modifications' : 'Ajouter le département' ?></button>
            <?php if ($id_modif > 0): ?>
                <a href="departements.php" class="btn btn-gris">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <h3>Liste des départements</h3>
    <div class="table-scroll">
        <table>
            <tr>
                <th>Département</th>
                <th>Début matricule</th>
                <th>Parcours</th>
                <th>Étudiants</th>
                <th>Actions</th>
            </tr>
            <?php foreach ($liste_departements as $d): ?>
            <tr>
                <td><strong><?= h($d['nom']) ?></strong></td>
                <td><span class="badge"><?= h($d['prefixe']) ?></span></td>
                <td><?= h(implode(', ', $parcours_par_dep[$d['id']] ?? [])) ?></td>
                <td><?= $d['total'] ?></td>
                <td class="actions">
                    <a href="departements.php?modifier=<?= $d['id'] ?>" class="btn btn-petit">Modifier</a>
                    <?php if ($d['total'] == 0): ?>
                        <button type="button" class="btn btn-petit btn-rouge"
                                onclick="confirmerSuppression(<?= $d['id'] ?>, '<?= h(addslashes($d['nom'])) ?>')">Supprimer</button>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<form id="form-supprimer" method="post" action="departements.php">
    <?= champ_csrf() ?>
    <input type="hidden" name="action" value="supprimer">
    <input type="hidden" name="id" id="id-supprimer">
</form>

<script>
function confirmerSuppression(id, nom) {
    Swal.fire({
        title: 'Supprimer le département ?',
        text: nom + ' sera supprimé définitivement.',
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
