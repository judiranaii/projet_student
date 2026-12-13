<?php
// Nom de l'établissement (affiché dans le menu et le pied de page)
define('NOM_ETABLISSEMENT', 'Gestion Etudiant');

// ---------- Petites fonctions utilisées dans tout le projet ----------

// Protège un texte avant de l'afficher (équivalent de htmlspecialchars)
function h($texte)
{
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Transforme une chaîne vide en NULL (pour la base de données)
function vide_en_null($valeur)
{
    return $valeur === '' ? null : $valeur;
}

// Charge tous les départements : [id => ['id', 'nom', 'prefixe', 'parcours' => [id_parcours => nom]]]
// (les parcours viennent de la table parcours)
function charger_departements($pdo)
{
    $departements = [];
    $lignes = $pdo->query('SELECT * FROM departements ORDER BY nom')->fetchAll();
    foreach ($lignes as $d) {
        $d['parcours'] = [];
        $departements[$d['id']] = $d;
    }
    foreach ($pdo->query('SELECT id, nom, departement_id FROM parcours ORDER BY id')->fetchAll() as $p) {
        if (isset($departements[$p['departement_id']])) {
            $departements[$p['departement_id']]['parcours'][$p['id']] = $p['nom'];
        }
    }
    return $departements;
}

// Génère le matricule : prefixe du département, puis +1 pour chaque nouvel étudiant
// (les étudiants de la corbeille sont comptés pour ne jamais réutiliser un matricule)
function generer_matricule($pdo, $departement_id)
{
    $stmt = $pdo->prepare('SELECT prefixe FROM departements WHERE id = ?');
    $stmt->execute([$departement_id]);
    $prefixe = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT MAX(matricule) FROM etudiants WHERE departement_id = ?');
    $stmt->execute([$departement_id]);
    $max = (int) $stmt->fetchColumn();

    return $max > 0 ? $max + 1 : $prefixe;
}

// Lit les champs du formulaire étudiant et retourne un tableau propre
function lire_formulaire($post, $interets_possibles)
{
    return [
        'nom'             => trim($post['nom'] ?? ''),
        'prenom'          => trim($post['prenom'] ?? ''),
        'email'           => trim($post['email'] ?? ''),
        'telephone'       => trim($post['telephone'] ?? ''),
        'date_naissance'  => trim($post['date_naissance'] ?? ''),
        'lieu_naissance'  => trim($post['lieu_naissance'] ?? ''),
        'sexe'            => $post['sexe'] ?? '',
        'nat_choix'       => $post['nat_choix'] ?? 'malagasy',
        'nat_autre'       => trim($post['nat_autre'] ?? ''),
        'departement_id'  => (int) ($post['departement_id'] ?? 0),
        'parcours_id'     => (int) ($post['parcours_id'] ?? 0),
        'niveau'          => $post['niveau'] ?? '',
        'adresse'         => trim($post['adresse'] ?? ''),
        'ville'           => trim($post['ville'] ?? ''),
        'code_postal'     => trim($post['code_postal'] ?? ''),
        'cin'             => preg_replace('/\s+/', '', trim($post['cin'] ?? '')),
        'contact_urgence' => trim($post['contact_urgence'] ?? ''),
        'interets'        => array_values(array_intersect((array) ($post['interets'] ?? []), array_keys($interets_possibles))),
        'newsletter'      => isset($post['newsletter']) ? 1 : 0
    ];
}

// Nationalité à enregistrer : "Malagasy" ou le texte écrit par l'administrateur
function nationalite_finale($e)
{
    return $e['nat_choix'] === 'autre' ? $e['nat_autre'] : 'Malagasy';
}

// Calcule l'âge à partir de la date de naissance (retourne null si la date est invalide)
function calculer_age($date_naissance)
{
    $date = DateTime::createFromFormat('!Y-m-d', $date_naissance);
    if (!$date || $date->format('Y-m-d') !== $date_naissance) {
        return null;
    }
    return (int) (new DateTime('today'))->diff($date)->y;
}

// Le CIN n'est enregistré que pour les étudiants de 18 ans et plus (sinon NULL)
function cin_a_enregistrer($e)
{
    $age = calculer_age($e['date_naissance']);
    if ($age !== null && $age >= 18 && $e['cin'] !== '') {
        return $e['cin'];
    }
    return null;
}

// Valide les champs du formulaire étudiant (retourne le tableau d'erreurs)
function valider_etudiant($d, $departements, $niveaux)
{
    $erreurs = [];

    // Champs obligatoires : nom, date de naissance, sexe, département, parcours, niveau, nationalité
    if ($d['nom'] === '') $erreurs['nom'] = 'Le nom est obligatoire.';

    // E-mail facultatif, mais valide s'il est rempli
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
        $erreurs['email'] = "L'e-mail n'est pas valide.";
    }

    // Téléphone facultatif : 8 à 15 chiffres
    if ($d['telephone'] !== '' && !preg_match('/^[0-9]{8,15}$/', $d['telephone'])) {
        $erreurs['telephone'] = 'Le téléphone doit contenir 8 à 15 chiffres.';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $d['date_naissance']);
    if (!$date || $date->format('Y-m-d') !== $d['date_naissance']) {
        $erreurs['date_naissance'] = 'Date de naissance invalide.';
    } elseif ($date > new DateTime('today')) {
        $erreurs['date_naissance'] = 'La date ne peut pas être dans le futur.';
    }

    // CIN : obligatoire à partir de 18 ans (12 chiffres)
    $age = calculer_age($d['date_naissance']);
    if ($age !== null && $age >= 18) {
        if ($d['cin'] === '') {
            $erreurs['cin'] = 'Le numéro CIN est obligatoire à partir de 18 ans.';
        } elseif (!preg_match('/^[0-9]{12}$/', $d['cin'])) {
            $erreurs['cin'] = 'Le CIN doit contenir 12 chiffres.';
        }
    }

    // Code postal facultatif : 3 à 10 chiffres
    if ($d['code_postal'] !== '' && !preg_match('/^[0-9]{3,10}$/', $d['code_postal'])) {
        $erreurs['code_postal'] = 'Le code postal doit contenir 3 à 10 chiffres.';
    }

    if (!in_array($d['sexe'], ['M', 'F'])) $erreurs['sexe'] = 'Choisissez M ou F.';

    if (!isset($departements[$d['departement_id']])) {
        $erreurs['departement_id'] = 'Département invalide.';
    } elseif (!isset($departements[$d['departement_id']]['parcours'][$d['parcours_id']])) {
        // Le parcours doit exister ET appartenir au département choisi
        $erreurs['parcours_id'] = 'Choisissez un parcours valide.';
    }

    if (!in_array($d['niveau'], $niveaux)) $erreurs['niveau'] = 'Niveau invalide.';

    // Nationalité : si "Autre", il faut écrire laquelle
    if (!in_array($d['nat_choix'], ['malagasy', 'autre'])) {
        $erreurs['nationalite'] = 'Nationalité invalide.';
    } elseif ($d['nat_choix'] === 'autre' && $d['nat_autre'] === '') {
        $erreurs['nationalite'] = 'Écrivez la nationalité.';
    }

    // Longueurs maximales (taille des colonnes de la base)
    $longueurs = [
        'nom' => 100, 'prenom' => 100, 'email' => 150, 'lieu_naissance' => 100,
        'adresse' => 200, 'ville' => 100, 'contact_urgence' => 100, 'nat_autre' => 50
    ];
    foreach ($longueurs as $champ => $max) {
        if (mb_strlen($d[$champ]) > $max) {
            $erreurs[$champ] = "Maximum $max caractères.";
        }
    }

    return $erreurs;
}

// Affiche le message d'erreur sous un champ
function err($erreurs, $champ)
{
    return isset($erreurs[$champ]) ? '<small class="err">' . h($erreurs[$champ]) . '</small>' : '';
}

// Affiche la photo de l'étudiant, ou ses initiales s'il n'a pas de photo
// $taille : 'petit' ou 'grand'
function avatar($etudiant, $taille = 'petit')
{
    if (!empty($etudiant['photo'])) {
        return '<img src="../uploads/' . h($etudiant['photo']) . '" alt="photo" class="avatar avatar-' . $taille . '">';
    }
    $initiales = mb_strtoupper(mb_substr($etudiant['nom'], 0, 1) . mb_substr($etudiant['prenom'] ?? '', 0, 1));
    return '<span class="avatar avatar-' . $taille . ' avatar-initiales">' . h($initiales) . '</span>';
}

// Vérifie la photo envoyée et la déplace dans le dossier uploads/
// Retourne le nom du fichier enregistré, ou '' si erreur (le message est mis dans $erreur)
function envoyer_photo($fichier, &$erreur)
{
    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $erreur = "Erreur lors de l'envoi de la photo.";
        return '';
    }

    $extension = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'])) {
        $erreur = 'La photo doit être au format JPG, PNG ou WEBP.';
        return '';
    }

    if ($fichier['size'] > 2 * 1024 * 1024) {
        $erreur = 'La photo ne doit pas dépasser 2 Mo.';
        return '';
    }

    // Vérifier que c'est bien une image
    if (!getimagesize($fichier['tmp_name'])) {
        $erreur = "Le fichier envoyé n'est pas une image.";
        return '';
    }

    $nom = uniqid('etu_') . '.' . $extension;
    move_uploaded_file($fichier['tmp_name'], __DIR__ . '/../uploads/' . $nom);
    return $nom;
}

// Supprime une photo du dossier uploads/
function supprimer_photo($nom)
{
    if (!$nom) {
        return;
    }
    $chemin = __DIR__ . '/../uploads/' . $nom;
    if (file_exists($chemin)) {
        unlink($chemin);
    }
}

// ---------- Protection CSRF (jeton de sécurité des formulaires) ----------

// Retourne le jeton de la session (il est créé la première fois)
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Champ caché à mettre dans chaque formulaire POST
function champ_csrf()
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

// Vérifie le jeton reçu en POST (bloque la requête s'il est absent ou faux)
function verifier_csrf()
{
    // Fichier trop gros : PHP vide $_POST, on affiche un message clair
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        die('<p style="font-family:Arial">Le fichier envoyé est trop volumineux. <a href="javascript:history.back()">Retour</a></p>');
    }

    $recu = $_POST['csrf_token'] ?? '';
    if (!is_string($recu) || !hash_equals(csrf_token(), $recu)) {
        http_response_code(403);
        die('<p style="font-family:Arial">Requête refusée : jeton de sécurité invalide ou expiré. '
            . '<a href="javascript:history.back()">Retour</a> puis rechargez la page.</p>');
    }
}

// ---------- Recherche des étudiants (liste et exports) ----------

// Retourne [morceau SQL, paramètres] pour la recherche et le filtre par département
function filtre_etudiants($recherche, $departement_id)
{
    $sql = ' WHERE e.deleted_at IS NULL';
    $params = [];

    if ($recherche !== '') {
        $sql .= ' AND (e.nom LIKE ? OR e.prenom LIKE ? OR e.email LIKE ? OR e.matricule LIKE ?)';
        $mot = '%' . $recherche . '%';
        $params = [$mot, $mot, $mot, $mot];
    }
    if ($departement_id > 0) {
        $sql .= ' AND e.departement_id = ?';
        $params[] = $departement_id;
    }
    return [$sql, $params];
}


// ---------- Messages en pop-up ----------

// Prépare un message qui s'affichera en pop-up sur la prochaine page affichée
// $type : 'success', 'warning' ou 'info'
function message_flash($type, $titre, $texte = '')
{
    $_SESSION['flash'] = ['type' => $type, 'titre' => $titre, 'texte' => $texte];
}

// Affiche le pop-up prévu (appelé dans includes/footer.php), puis l'oublie
function afficher_flash()
{
    if (!isset($_SESSION['flash'])) {
        return;
    }
    $m = $_SESSION['flash'];
    unset($_SESSION['flash']);

    $options = [
        'icon' => $m['type'],
        'title' => $m['titre'],
        'text' => $m['texte'],
        'timer' => 3500,
        'timerProgressBar' => true,
        'confirmButtonText' => 'OK'
    ];
    echo '<script>Swal.fire(' . json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ');</script>' . "\n";
}
