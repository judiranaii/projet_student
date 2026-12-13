<?php
// Démarre la session et bloque l'accès si l'administrateur n'est pas connecté
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../index.php');
    exit;
}
require_once __DIR__ . '/fonctions.php';

// Toutes les pages protégées vérifient le jeton CSRF quand un formulaire est envoyé en POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifier_csrf();
}
