<?php
/**
 * Construiește arhiva de actualizare dintre două arhive de instalare și o semnează.
 *   php scripts/build-update.php keygen <fișier-cheie-privată>
 *   php scripts/build-update.php build <vechi.zip> <nou.zip> <fișier-cheie-privată> <ieșire.zip>
 * Cheia privată rămâne la dezvoltator, în afara depozitului și a serverului; pe server se pune numai cheia publică.
 */
if (($argv[1] ?? '') === 'keygen') {
    $kp = sodium_crypto_sign_keypair();
    file_put_contents($argv[2], base64_encode(sodium_crypto_sign_secretkey($kp)));
    chmod($argv[2], 0600);
    echo 'ARGENTO_UPDATE_PUBLIC_KEY='.base64_encode(sodium_crypto_sign_publickey($kp)).PHP_EOL;
    exit(0);
}
[, , $old, $new, $keyFile, $outFile] = $argv + array_fill(0, 6, null);
if (! $outFile) {
    fwrite(STDERR, "Utilizare: build <vechi.zip> <nou.zip> <cheie> <ieșire.zip>\n");
    exit(2);
}
$read = function (string $zipPath): array {
    $z = new ZipArchive;
    $z->open($zipPath) === true or exit("Nu pot deschide {$zipPath}\n");
    $files = [];
    foreach (explode("\n", trim($z->getFromName('argento/MANIFEST.sha256'))) as $line) {
        [$sha, $path] = preg_split('/\s+/', $line, 2);
        $files[preg_replace('#^\./#', '', $path)] = $sha;
    }

    return [$z, $files, trim($z->getFromName('argento/VERSION'))];
};
[$zo, $fo, $vo] = $read($old);
[$zn, $fn, $vn] = $read($new);
$skip = fn (string $p) => $p === '.env' || preg_match('#^(storage/|public/media/|bootstrap/cache/)#', $p);
$out = new ZipArchive;
@unlink($outFile);
$out->open($outFile, ZipArchive::CREATE);
$files = [];
foreach ($fn as $path => $sha) {
    if (! $skip($path) && ($fo[$path] ?? null) !== $sha) {
        $data = $zn->getFromName('argento/'.$path);
        hash('sha256', $data) === $sha or exit("Sumă de control greșită în arhiva nouă: {$path}\n");
        $out->addFromString('files/'.$path, $data);
        $files[$path] = $sha;
    }
}
$delete = array_values(array_filter(array_keys(array_diff_key($fo, $fn)), fn ($p) => ! $skip($p)));
$json = json_encode(['version' => $vn, 'from' => $vo, 'built_at' => gmdate('c'), 'files' => $files, 'delete' => $delete], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$out->addFromString('update.json', $json);
$out->addFromString('update.sig', base64_encode(sodium_crypto_sign_detached($json, base64_decode(trim(file_get_contents($keyFile))))));
$out->close();
echo "Actualizare {$vo} → {$vn}: ".count($files).' fișiere, '.count($delete).' de șters · '.$outFile.' · sha256 '.hash_file('sha256', $outFile).PHP_EOL;
