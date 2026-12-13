    </main>

    <footer>
        <div class="footer-contenu">
            <div>
                <strong><?= h(NOM_ETABLISSEMENT) ?></strong><br>
                Gestion simple des étudiants.
            </div>
            <div>
                <a href="accueil.php">Tableau de bord</a> |
                <a href="liste.php">Étudiants</a> |
                <a href="departements.php">Départements</a> |
                <a href="compte.php">Paramètres</a>
            </div>
            <div>Connecté : <?= h($_SESSION['email']) ?></div>
        </div>
        <div class="footer-copy">&copy; <?= date('Y') ?> <?= h(NOM_ETABLISSEMENT) ?> - PHP &amp; MySQL</div>
    </footer>

</div>

<script>
// Menu latéral sur téléphone et tablette
var sidebar = document.getElementById('sidebar');
var overlay = document.getElementById('overlay');
document.getElementById('burger').onclick = function () {
    sidebar.classList.toggle('ouvert');
    overlay.classList.toggle('visible');
};
overlay.onclick = function () {
    sidebar.classList.remove('ouvert');
    overlay.classList.remove('visible');
};

// Petit menu du profil : Gérer mon compte / Déconnexion
var dropdown = document.getElementById('dropdown');
document.getElementById('btn-user').onclick = function (event) {
    event.stopPropagation();
    dropdown.classList.toggle('visible');
};
document.onclick = function () {
    dropdown.classList.remove('visible');
};
</script>

<?php afficher_flash(); ?>

</body>
</html>
