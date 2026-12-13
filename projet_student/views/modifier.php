<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';
require_once '../includes/listes.php';

// Vérifier l'identifiant
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: liste.php');
    exit;
}
$id = (int) $_GET['id'];

// Récupérer l'étudiant (pas ceux de la corbeille)
$stmt = $pdo->prepare('SELECT * FROM etudiants WHERE id = ? AND deleted_at IS NULL');
$stmt->execute([$id]);
$etudiant = $stmt->fetch();

if (!$etudiant) {
    header('Location: liste.php');
    exit;
}

$departements = charger_departements($pdo);
$erreurs = [];

// Valeurs affichées dans le formulaire (celles de la base au départ)
$e = [
    'nom'             => $etudiant['nom'],
    'prenom'          => $etudiant['prenom'] ?? '',
    'email'           => $etudiant['email'] ?? '',
    'telephone'       => $etudiant['telephone'] ?? '',
    'date_naissance'  => $etudiant['date_naissance'],
    'lieu_naissance'  => $etudiant['lieu_naissance'] ?? '',
    'sexe'            => $etudiant['sexe'],
    'nat_choix'       => $etudiant['nationalite'] === 'Malagasy' ? 'malagasy' : 'autre',
    'nat_autre'       => $etudiant['nationalite'] === 'Malagasy' ? '' : $etudiant['nationalite'],
    'departement_id'  => (int) $etudiant['departement_id'],
    'parcours_id'     => (int) $etudiant['parcours_id'],
    'niveau'          => $etudiant['niveau'],
    'adresse'         => $etudiant['adresse'] ?? '',
    'ville'           => $etudiant['ville'] ?? '',
    'contact_urgence' => $etudiant['contact_urgence'] ?? '',
    'code_postal'     => $etudiant['code_postal'] ?? '',
    'cin'             => $etudiant['cin'] ?? '',
    'interets'        => $etudiant['interets'] ? explode(',', $etudiant['interets']) : [],
    'newsletter'      => (int) $etudiant['newsletter']
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $e = lire_formulaire($_POST, $interets_possibles);
    $erreurs = valider_etudiant($e, $departements, $niveaux);

    // E-mail déjà utilisé par un AUTRE étudiant ?
    if ($e['email'] !== '' && !isset($erreurs['email'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE email = ? AND id != ?');
        $stmt->execute([$e['email'], $id]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs['email'] = 'Cet e-mail existe déjà.';
        }
    }

    // CIN déjà utilisé par un AUTRE étudiant ?
    $cin = cin_a_enregistrer($e);
    if ($cin !== null && !isset($erreurs['cin'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE cin = ? AND id != ?');
        $stmt->execute([$cin, $id]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs['cin'] = 'Ce numéro CIN existe déjà.';
        }
    }

    // Nouvelle photo (facultative)
    $nouvelle_photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $msg = '';
        $nouvelle_photo = envoyer_photo($_FILES['photo'], $msg);
        if ($msg !== '') {
            $erreurs['photo'] = $msg;
        }
    }

    if (empty($erreurs)) {
        // Photo : remplacée, retirée ou conservée
        $photo_finale = $etudiant['photo'];
        if ($nouvelle_photo !== '') {
            supprimer_photo($etudiant['photo']);
            $photo_finale = $nouvelle_photo;
        } elseif (isset($_POST['retirer_photo'])) {
            supprimer_photo($etudiant['photo']);
            $photo_finale = null;
        }

        // Si le département change, un nouveau matricule est généré
        $matricule = $etudiant['matricule'];
        if ($e['departement_id'] !== (int) $etudiant['departement_id']) {
            $matricule = generer_matricule($pdo, $e['departement_id']);
        }

        $sql = 'UPDATE etudiants SET
                    matricule = ?, nom = ?, prenom = ?, email = ?, telephone = ?, date_naissance = ?,
                    lieu_naissance = ?, sexe = ?, nationalite = ?, cin = ?, departement_id = ?, parcours_id = ?,
                    niveau = ?, adresse = ?, ville = ?, code_postal = ?, contact_urgence = ?, interets = ?,
                    newsletter = ?, photo = ?
                WHERE id = ?';
        $pdo->prepare($sql)->execute([
            $matricule, $e['nom'], vide_en_null($e['prenom']), vide_en_null($e['email']),
            vide_en_null($e['telephone']), $e['date_naissance'], vide_en_null($e['lieu_naissance']),
            $e['sexe'], nationalite_finale($e), cin_a_enregistrer($e), $e['departement_id'], $e['parcours_id'],
            $e['niveau'], vide_en_null($e['adresse']), vide_en_null($e['ville']), vide_en_null($e['code_postal']),
            vide_en_null($e['contact_urgence']), implode(',', $e['interets']),
            $e['newsletter'], $photo_finale,
            $id
        ]);
        message_flash('success', 'Étudiant modifié', 'Les modifications sont enregistrées.');
        header('Location: liste.php');
        exit;
    } else {
        supprimer_photo($nouvelle_photo);
        message_flash('warning', 'Modification impossible', 'Veuillez corriger les erreurs indiquées.');
    }
}

$titre = 'Modifier un étudiant';
$page = 'etudiants';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Modifier un étudiant</h1>
    <a href="liste.php" class="btn btn-gris"><span class="icone i-retour"></span> Retour à la liste</a>
</div>

<?php if ($erreurs): ?>
    <div class="erreur">
        <strong>Veuillez corriger les erreurs :</strong>
        <ul>
            <?php foreach ($erreurs as $msg): ?>
                <li><?= h($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card">
    <p class="info">
        <span class="icone i-info"></span> Matricule actuel : <strong><?= h($etudiant['matricule']) ?></strong>
        (un nouveau matricule est généré si vous changez de département).
    </p>

    <form method="post" enctype="multipart/form-data" novalidate>
    <?= champ_csrf() ?>

        <div class="photo-actuelle">
            <?= avatar($etudiant, 'grand') ?>
            <div>
                <label>Changer la photo (laisser vide pour garder l'actuelle)
                    <input type="file" name="photo" accept="image/*">
                    <?= err($erreurs, 'photo') ?>
                </label>
                <?php if (!empty($etudiant['photo'])): ?>
                    <label class="inline"><input type="checkbox" name="retirer_photo"> Retirer la photo</label>
                <?php endif; ?>
            </div>
        </div>
        <br>

        <?php include '../includes/formulaire.php'; ?>

        <div class="boutons">
            <button type="submit" class="btn">Enregistrer les modifications</button>
            <a href="liste.php" class="btn btn-gris">Annuler</a>
        </div>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
