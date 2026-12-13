<?php
/**
 * @var array $e
 * @var array $erreurs
 * @var array $departements
 * @var array $niveaux
 * @var array $interets_possibles
 */
// Champs du formulaire étudiant (utilisé par ajouter.php et modifier.php)
// Variables attendues : $e, $erreurs, $departements, $niveaux, $interets_possibles

// Parcours de chaque département, envoyés au JavaScript
$parcours_js = [];
foreach ($departements as $id => $d) {
    $parcours_js[$id] = [];
    foreach ($d['parcours'] as $id_parcours => $nom_parcours) {
        $parcours_js[$id][] = ['id' => $id_parcours, 'nom' => $nom_parcours];
    }
}
?>
<div class="grid">
    <label>Nom *
        <input type="text" name="nom" value="<?= h($e['nom']) ?>">
        <?= err($erreurs, 'nom') ?>
    </label>

    <label>Prénom
        <input type="text" name="prenom" value="<?= h($e['prenom']) ?>">
        <?= err($erreurs, 'prenom') ?>
    </label>

    <label>E-mail
        <input type="email" name="email" value="<?= h($e['email']) ?>">
        <?= err($erreurs, 'email') ?>
    </label>

    <label>Téléphone
        <input type="tel" name="telephone" value="<?= h($e['telephone']) ?>" placeholder="8 à 15 chiffres">
        <?= err($erreurs, 'telephone') ?>
    </label>

    <label>Date de naissance *
        <input type="date" name="date_naissance" max="<?= date('Y-m-d') ?>" value="<?= h($e['date_naissance']) ?>">
        <?= err($erreurs, 'date_naissance') ?>
    </label>

    <label>Lieu de naissance
        <input type="text" name="lieu_naissance" value="<?= h($e['lieu_naissance']) ?>">
        <?= err($erreurs, 'lieu_naissance') ?>
    </label>

    <!-- Le CIN apparaît seulement si l'étudiant a 18 ans ou plus -->
    <div id="bloc-cin">
        <label>Numéro CIN * (12 chiffres)
            <input type="text" name="cin" value="<?= h($e['cin']) ?>" inputmode="numeric" placeholder="Ex : 101 231 456 789">
        </label>
        <?= err($erreurs, 'cin') ?>
    </div>

    <fieldset>
        <legend>Sexe *</legend>
        <label class="inline"><input type="radio" name="sexe" value="M" <?= $e['sexe'] === 'M' ? 'checked' : '' ?>> Masculin</label>
        <label class="inline"><input type="radio" name="sexe" value="F" <?= $e['sexe'] === 'F' ? 'checked' : '' ?>> Féminin</label>
        <?= err($erreurs, 'sexe') ?>
    </fieldset>

    <div>
        <label>Nationalité *
            <select name="nat_choix" id="nat_choix">
                <option value="malagasy" <?= $e['nat_choix'] === 'malagasy' ? 'selected' : '' ?>>Malagasy</option>
                <option value="autre" <?= $e['nat_choix'] === 'autre' ? 'selected' : '' ?>>Autre (à écrire)</option>
            </select>
        </label>
        <input type="text" name="nat_autre" id="nat_autre" placeholder="Écrivez la nationalité" value="<?= h($e['nat_autre']) ?>">
        <?= err($erreurs, 'nationalite') ?>
        <?= err($erreurs, 'nat_autre') ?>
    </div>

    <label>Département *
        <select name="departement_id" id="departement">
            <?php foreach ($departements as $id => $d): ?>
                <option value="<?= $id ?>" <?= (int) $e['departement_id'] === $id ? 'selected' : '' ?>><?= h($d['nom']) ?></option>
            <?php endforeach; ?>
        </select>
        <?= err($erreurs, 'departement_id') ?>
    </label>

    <label>Parcours *
        <select name="parcours_id" id="parcours"></select>
        <?= err($erreurs, 'parcours_id') ?>
    </label>

    <label>Niveau *
        <select name="niveau">
            <?php foreach ($niveaux as $n): ?>
                <option value="<?= $n ?>" <?= $e['niveau'] === $n ? 'selected' : '' ?>><?= $n ?></option>
            <?php endforeach; ?>
        </select>
        <?= err($erreurs, 'niveau') ?>
    </label>

    <label>Adresse
        <input type="text" name="adresse" value="<?= h($e['adresse']) ?>">
        <?= err($erreurs, 'adresse') ?>
    </label>

    <label>Ville
        <input type="text" name="ville" value="<?= h($e['ville']) ?>">
        <?= err($erreurs, 'ville') ?>
    </label>

    <label>Code postal
        <input type="text" name="code_postal" value="<?= h($e['code_postal']) ?>" inputmode="numeric" placeholder="Ex : 101">
        <?= err($erreurs, 'code_postal') ?>
    </label>

    <label>Contact d'urgence (nom et numéro)
        <input type="text" name="contact_urgence" value="<?= h($e['contact_urgence']) ?>" placeholder="Ex : Mme Rakoto 0340000000">
        <?= err($erreurs, 'contact_urgence') ?>
    </label>

    <fieldset>
        <legend>Centres d'intérêt</legend>
        <?php foreach ($interets_possibles as $cle => $libelle): ?>
            <label class="inline">
                <input type="checkbox" name="interets[]" value="<?= $cle ?>" <?= in_array($cle, $e['interets']) ? 'checked' : '' ?>>
                <?= $libelle ?>
            </label>
        <?php endforeach; ?>
    </fieldset>
</div>

<label class="inline" style="margin-top:1rem">
    <input type="checkbox" name="newsletter" <?= $e['newsletter'] ? 'checked' : '' ?>> Recevoir les actualités
</label>

<script>
// 1. La liste des parcours change selon le département choisi
var parcours = <?= json_encode($parcours_js) ?>;
var parcoursActuel = <?= json_encode((int) $e['parcours_id']) ?>;

function chargerParcours() {
    var departement = document.getElementById('departement').value;
    var select = document.getElementById('parcours');
    select.innerHTML = '';
    (parcours[departement] || []).forEach(function (p) {
        var option = document.createElement('option');
        option.value = p.id;
        option.textContent = p.nom;
        if (p.id === parcoursActuel) option.selected = true;
        select.appendChild(option);
    });
}

document.getElementById('departement').addEventListener('change', function () {
    parcoursActuel = 0;
    chargerParcours();
});
chargerParcours();

// 2. Le champ "nationalité à écrire" apparaît seulement si on choisit "Autre"
function majNationalite() {
    var autre = document.getElementById('nat_choix').value === 'autre';
    document.getElementById('nat_autre').style.display = autre ? 'block' : 'none';
}
document.getElementById('nat_choix').addEventListener('change', majNationalite);
majNationalite();

// 3. Le champ CIN apparaît si l'âge (calculé avec la date de naissance) est de 18 ans ou plus
function majCin() {
    var valeur = document.querySelector('[name=date_naissance]').value;
    var bloc = document.getElementById('bloc-cin');
    if (!valeur) {
        bloc.style.display = 'none';
        return;
    }
    var p = valeur.split('-');
    var naissance = new Date(p[0], p[1] - 1, p[2]);
    var aujourdhui = new Date();
    var age = aujourdhui.getFullYear() - naissance.getFullYear();
    var mois = aujourdhui.getMonth() - naissance.getMonth();
    if (mois < 0 || (mois === 0 && aujourdhui.getDate() < naissance.getDate())) {
        age--;
    }
    bloc.style.display = age >= 18 ? 'block' : 'none';
}
document.querySelector('[name=date_naissance]').addEventListener('input', majCin);
document.querySelector('[name=date_naissance]').addEventListener('change', majCin);
majCin();
</script>
