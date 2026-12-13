<?php
require_once '../includes/verifier.php';
require_once '../config/database.php';

// Appelé en POST depuis liste.php : envoie l'étudiant dans la corbeille
// (il n'est pas effacé, on remplit seulement la colonne deleted_at)
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['id']) || !is_numeric($_POST['id'])) {
    header('Location: liste.php');
    exit;
}

$pdo->prepare('UPDATE etudiants SET deleted_at = NOW() WHERE id = ?')->execute([(int) $_POST['id']]);

message_flash('success', 'Étudiant supprimé', 'Il a été déplacé dans la corbeille.');
header('Location: liste.php');
exit;
