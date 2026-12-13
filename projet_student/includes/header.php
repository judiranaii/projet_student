<?php
// Avant d'inclure ce fichier, la page définit :
//   $titre = titre de l'onglet      $page = menu actif (voir la liste $menu ci-dessous)
$page = $page ?? '';

// Menu latéral : clé => [lien, icône, libellé]
$menu = [
    'accueil'      => ['accueil.php', 'dashboard', 'Tableau de bord'],
    'etudiants'    => ['liste.php', 'etudiants', 'Gestion des étudiants'],
    'ajouter'      => ['ajouter.php', 'ajouter', 'Ajouter un étudiant'],
    'departements' => ['departements.php', 'departement', 'Départements'],
    'corbeille'    => ['corbeille.php', 'corbeille', 'Corbeille'],
    'parametres'   => ['compte.php', 'reglages', 'Paramètres'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($titre ?? NOM_ETABLISSEMENT) ?></title>
    <link rel="stylesheet" href="../assets/style.css">
    <link rel="stylesheet" href="../assets/sweetalert/sweetalert2.min.css">
    <script src="../assets/sweetalert/sweetalert2.all.min.js"></script>
    <script>
        // Couleur des icônes des fenêtres d'alerte (palette bleue)
        window.Swal = Swal.mixin({ iconColor: '#1786B4' });

        // Avertissement avant la déconnexion (lien "Déconnexion")
        function confirmerDeconnexion(event) {
            event.preventDefault();
            var adresse = event.currentTarget.href;
            Swal.fire({
                title: 'Se déconnecter ?',
                text: 'Vous allez fermer votre session d\'administrateur.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Oui, me déconnecter',
                cancelButtonText: 'Rester connecté'
            }).then(function (result) {
                if (result.isConfirmed) {
                    window.location.href = adresse;
                }
            });
        }
    </script>
</head>
<body>

<!-- Menu latéral : réduit (icônes), s'agrandit au survol -->
<aside class="sidebar" id="sidebar">
    <a href="accueil.php" class="brand">
        <span class="logo"><span class="icone i-graduation"></span></span>
        <span class="libelle"><?= h(NOM_ETABLISSEMENT) ?></span>
    </a>
    <nav>
        <?php foreach ($menu as $cle => $item): ?>
            <a href="<?= $item[0] ?>" title="<?= h($item[2]) ?>" class="<?= $page === $cle ? 'actif' : '' ?>">
                <span class="icone i-<?= $item[1] ?>"></span>
                <span class="libelle"><?= h($item[2]) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
</aside>
<div class="overlay" id="overlay"></div>

<div class="contenu">

    <!-- Barre du haut : recherche et profil -->
    <header class="topbar">
        <button type="button" class="burger" id="burger" aria-label="Menu"><span class="icone i-menu"></span></button>

        <form method="get" action="liste.php" class="recherche-globale">
            <span class="icone i-recherche"></span>
            <input type="text" name="q" placeholder="Rechercher un étudiant (nom, matricule...)">
        </form>

        <div class="topbar-droite">
            <!-- Profil administrateur -->
            <div class="menu-deroulant">
                <button type="button" class="profil" id="btn-user" title="Mon compte">
                    <span class="bouton-rond bouton-plein"><span class="icone i-user"></span></span>
                    <span class="profil-nom"><?= h($_SESSION['nom']) ?></span>
                </button>
                <div class="dropdown" id="dropdown">
                    <div class="dropdown-info">
                        <strong><?= h($_SESSION['nom']) ?></strong><br>
                        <?= h($_SESSION['email']) ?>
                    </div>
                    <a href="compte.php"><span class="icone i-reglages"></span>Gérer mon compte</a>
                    <a href="../logout.php" onclick="confirmerDeconnexion(event)"><span class="icone i-deconnexion"></span>Déconnexion</a>
                </div>
            </div>
        </div>
    </header>

    <main>
