<?php
// Connexion à la base de données (PDO)
// Adaptez ces valeurs à votre environnement (XAMPP / WAMP / Laragon...)
$host   = 'localhost';
$dbname = 'gestion_etudiants';
$port   = 3306;      // Port de MySQL (3306 par défaut sous XAMPP)
$user   = 'root';
$pass   = '';        // Mot de passe de phpMyAdmin

try {
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die('Erreur de connexion à la base de données. Vérifiez config/database.php (port, utilisateur, mot de passe).');
}
