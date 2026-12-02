<?php
declare(strict_types=1);

$host = '127.0.0.1';
$port = 8099;
$baseUrl = "http://{$host}:{$port}";
$docRoot = dirname(__DIR__) . '/public';

if (!is_dir($docRoot)) {
    fwrite(STDERR, "ÉCHEC : Le dossier public/ est introuvable ({$docRoot}).\n");
    exit(1);
}

$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];

$cmd = sprintf('php -S %s:%d -t %s', escapeshellarg($host), $port, escapeshellarg($docRoot));
$process = proc_open($cmd, $descriptors, $pipes, dirname(__DIR__));

if (!is_resource($process)) {
    fwrite(STDERR, "ÉCHEC : Impossible de démarrer le serveur PHP de test.\n");
    exit(1);
}

$ready = false;
for ($i = 0; $i < 30; $i++) {
    $fp = @fsockopen($host, $port, $errno, $errstr, 0.2);
    if (is_resource($fp)) {
        fclose($fp);
        $ready = true;
        break;
    }
    usleep(100_000);
}

if (!$ready) {
    proc_terminate($process);
    proc_close($process);
    fwrite(STDERR, "ÉCHEC : Le serveur de test n'a pas démarré à temps.\n");
    exit(1);
}

try {

    $path = '/index.php?route=form';
    $url = $baseUrl . $path;
    $typesAttendus = ['laptop', 'ecran', 'smartphone', 'accessoire'];


    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => 5,
    ]);
    $body = curl_exec($ch);
    $curlError = curl_error($ch);
    $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException("Erreur HTTP/cURL : {$curlError}");
    }

 
    if ($statusCode !== 200) {
        throw new RuntimeException("Code HTTP attendu : 200, obtenu : {$statusCode}");
    }

    if (!str_contains($body, 'AssetFlow') || !str_contains($body, "Date d'achat")) {
        throw new RuntimeException("Le contenu attendu du formulaire AssetFlow est absent.");
    }

    foreach ($typesAttendus as $type) {
        if (!str_contains($body, $type)) {
            throw new RuntimeException("Le type d'équipement attendu '{$type}' est absent du formulaire.");
        }
    }

    echo "OK : Test fonctionnel HTTP réussi ({$url} -> HTTP {$statusCode}, types vérifiés).\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, "ÉCHEC : " . $e->getMessage() . "\n");
    exit(1);
} finally {
    foreach ($pipes as $pipe) {
        if (is_resource($pipe)) {
            fclose($pipe);
        }
    }
    proc_terminate($process);
    proc_close($process);
}
