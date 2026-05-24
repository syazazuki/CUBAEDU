<?php
$host = 'localhost';
$db   = 'edusync4';
$user = 'root';
$pass = ''; // Default Laragon pass is empty
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     // Ensure this variable is exactly $pdo
     $pdo = new PDO($dsn, $user, $pass, $options); 
} catch (\PDOException $e) {
     throw new \PDOException($e->getMessage(), (int)$e->getCode());
}

/**
 * Dynamic Logo Resolver Function
 * Memeriksa sama ada sekolah mempunyai logo kustom, jika tiada ia akan kembali ke uploads/edusync_logo.png
 */
function get_active_logo($pdo) {
    // Dipindahkan terus ke dalam folder uploads tanpa subfolder 'system'
    $default_company_logo = 'uploads/edusync_logo.png'; 

    try {
        $stmt = $pdo->query("SELECT logo_url FROM system_settings WHERE id = 1 LIMIT 1");
        $settings = $stmt->fetch();

        if ($settings && !empty($settings['logo_url'])) {
            // Memeriksa sama ada fail logo kustom wujud di dalam direktori
            if (file_exists(__DIR__ . '/../' . $settings['logo_url'])) {
                return $settings['logo_url'];
            }
        }
    } catch (Exception $e) {
        // Silent catch fallback jika berlaku ralat database
    }

    return $default_company_logo;
}
?>