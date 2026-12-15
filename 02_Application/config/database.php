<?php
// =====================================================================
//  Connexion à la base de données (MySQL / MariaDB de XAMPP)
//  Modifiez DB_USER / DB_PASS selon votre configuration locale.
// =====================================================================

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'gestion_ecole');
define('DB_USER', 'root');
define('DB_PASS', 'VOTRE_MOT_DE_PASSE');   // mot de passe de votre MySQL local

define('NOM_APPLICATION', 'Scolaris');

date_default_timezone_set('Africa/Lome');

function db(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit("Impossible de se connecter à la base de données « gestion_ecole ». "
                . "Vérifiez que MySQL est démarré et que la base a été importée (script gestion_ecole.sql).");
        }
    }

    return $pdo;
}
