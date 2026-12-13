<?php
/** @var array $niveaux */
/** @var array $interets_possibles */

require_once '../includes/verifier.php';
require_once '../config/database.php';
require_once '../includes/listes.php';

$departements = charger_departements($pdo);
$aucun_departement = empty($departements);
$erreurs = [];

// Valeurs par défaut du formulaire
$e = [
    'nom' => '', 'prenom' => '', 'email' => '', 'telephone' => '',
    'date_naissance' => '', 'lieu_naissance' => '', 'sexe' => '',
    'nat_choix' => 'malagasy', 'nat_autre' => '',
    'departement_id' => (int) array_key_first($departements), 'parcours_id' => 0, 'niveau' => 'L1',
    'adresse' => '', 'ville' => '', 'code_postal' => '', 'contact_urgence' => '', 'cin' => '',
    'interets' => [], 'newsletter' => 0
];

if (!$aucun_departement && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $e = lire_formulaire($_POST, $interets_possibles);
    $erreurs = valider_etudiant($e, $departements, $niveaux);

    // E-mail déjà utilisé
    if ($e['email'] !== '' && !isset($erreurs['email'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE email = ?');
        $stmt->execute([$e['email']]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs['email'] = 'Cet e-mail existe déjà.';
        }
    }

    // CIN déjà utilisé ?
    $cin = cin_a_enregistrer($e);
    if ($cin !== null && !isset($erreurs['cin'])) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM etudiants WHERE cin = ?');
        $stmt->execute([$cin]);
        if ($stmt->fetchColumn() > 0) {
            $erreurs['cin'] = 'Ce numéro CIN existe déjà.';
        }
    }

    // Photo facultative
    $nom_photo = '';
    if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $msg = '';
        $nom_photo = envoyer_photo($_FILES['photo'], $msg);
        if ($msg !== '') {
            $erreurs['photo'] = $msg;
        }
    }

    // Matricule
    if (empty($erreurs)) {
        $matricule = generer_matricule($pdo, $e['departement_id']);

        
        $sql = 'INSERT INTO etudiants
                (matricule, nom, prenom, email, telephone, date_naissance, lieu_naissance, sexe, nationalite, cin,
                 departement_id, parcours_id, niveau, adresse, ville, code_postal, contact_urgence, interets, newsletter, photo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        $pdo->prepare($sql)->execute([
            $matricule, $e['nom'], vide_en_null($e['prenom']), vide_en_null($e['email']),
            vide_en_null($e['telephone']), $e['date_naissance'], vide_en_null($e['lieu_naissance']),
            $e['sexe'], nationalite_finale($e), cin_a_enregistrer($e),
            $e['departement_id'], $e['parcours_id'], $e['niveau'],
            vide_en_null($e['adresse']), vide_en_null($e['ville']), vide_en_null($e['code_postal']),
            vide_en_null($e['contact_urgence']),
            implode(',', $e['interets']), $e['newsletter'],
            vide_en_null($nom_photo)
        ]);
        message_flash('success', 'Étudiant enregistré', 'Matricule : ' . $matricule);
        header('Location: liste.php');
        exit;
    } else {
        // Erreur : on supprime la photo qui vient d'être envoyée
        supprimer_photo($nom_photo);
        message_flash('warning', 'Enregistrement impossible', 'Veuillez corriger les erreurs indiquées.');
    }
}

$titre = 'Ajouter un étudiant';
$page = 'ajouter';
include '../includes/header.php';
?>

<div class="entete-page">
    <h1>Ajouter un étudiant</h1>
    <a href="liste.php" class="btn btn-gris"><span class="icone i-retour"></span> Retour à la liste</a>
</div>

<?php if ($aucun_departement): ?>
    <div class="card">
        <p>Aucun département n'existe encore. Créez d'abord un département pour pouvoir ajouter des étudiants.</p>
        <a href="departements.php" class="btn">Aller aux départements</a>
    </div>
<?php else: ?>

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
        <p class="info"><span class="icone i-info"></span> Le matricule est généré automatiquement selon le département.</p>

        <form method="post" enctype="multipart/form-data" novalidate>
    <?= champ_csrf() ?>

            <label>Photo de profil (facultative - JPG, PNG ou WEBP, 2 Mo max)
                <input type="file" name="photo" accept="image/*">
                <?= err($erreurs, 'photo') ?>
            </label>
            <br>

            <?php include '../includes/formulaire.php'; ?>

            <div class="boutons">
                <button type="submit" class="btn">Enregistrer</button>
                <a href="liste.php" class="btn btn-gris">Annuler</a>
            </div>
        </form>
    </div>

<?php endif; ?>

<?php include '../includes/footer.php'; ?>
