<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Services\Updater;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class UpdaterTest extends TestCase
{
    use DatabaseMigrations; // restaurarea recreează tabelele, deci nu poate rula într-o tranzacție

    private string $root;

    private string $secret;

    private string $public;

    protected function setUp(): void
    {
        parent::setUp();
        $this->root = sys_get_temp_dir().'/argento-upd-'.bin2hex(random_bytes(5));
        mkdir($this->root.'/app', 0770, true);
        mkdir($this->root.'/storage/app', 0770, true);
        mkdir($this->root.'/bootstrap/cache', 0770, true);
        file_put_contents($this->root.'/VERSION', "1.0.0\n");
        file_put_contents($this->root.'/app/A.php', 'vechi');
        file_put_contents($this->root.'/app/Sters.php', 'de sters');
        $kp = sodium_crypto_sign_keypair();
        $this->secret = sodium_crypto_sign_secretkey($kp);
        $this->public = base64_encode(sodium_crypto_sign_publickey($kp));
    }

    protected function tearDown(): void
    {
        @unlink(storage_path('framework/down'));
        File::deleteDirectory($this->root);
        parent::tearDown();
    }

    private function package(array $files, array $over = [], ?string $signWith = null, ?\Closure $tamper = null): string
    {
        $path = $this->root.'/update-'.bin2hex(random_bytes(3)).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);
        $hashes = [];
        foreach ($files as $name => $content) {
            $zip->addFromString('files/'.$name, $content);
            $hashes[$name] = hash('sha256', $content);
        }
        $json = json_encode(array_merge(['version' => '1.0.1', 'from' => '1.0.0', 'files' => $hashes, 'delete' => ['app/Sters.php']], $over));
        $zip->addFromString('update.json', $tamper ? $tamper($json) : $json);
        $zip->addFromString('update.sig', base64_encode(sodium_crypto_sign_detached($json, $signWith ?? $this->secret)));
        $zip->close();

        return $path;
    }

    private function updater(): Updater
    {
        return new Updater($this->root, $this->public);
    }

    public function test_actualizarea_semnata_inlocuieste_fisierele_si_pastreaza_o_copie_restaurabila(): void
    {
        Setting::put('proba', ['inainte' => true]);
        $r = $this->updater()->apply($this->package(['VERSION' => "1.0.1\n", 'app/A.php' => 'nou', 'app/B.php' => 'adaugat']));
        $this->assertSame('1.0.1', $r['version']);
        $this->assertSame('nou', file_get_contents($this->root.'/app/A.php'));
        $this->assertFileExists($this->root.'/app/B.php');
        $this->assertFileDoesNotExist($this->root.'/app/Sters.php');
        $this->assertFileDoesNotExist(storage_path('framework/down'));

        // revenire: fișiere și baza de date ca înainte de actualizare
        Setting::put('proba', ['dupa' => true]);
        $back = $this->updater()->restore($this->root.'/storage/app/backups/'.$r['backup']);
        $this->assertSame('1.0.0', $back['version']);
        $this->assertSame('vechi', file_get_contents($this->root.'/app/A.php'));
        $this->assertSame('de sters', file_get_contents($this->root.'/app/Sters.php'));
        $this->assertFileDoesNotExist($this->root.'/app/B.php');
        $this->assertSame("1.0.0\n", file_get_contents($this->root.'/VERSION'));
        $this->assertSame(['inainte' => true], Setting::query()->find('proba')->value);
    }

    public function test_arhiva_nesemnata_corect_sau_modificata_este_respinsa_fara_nicio_schimbare(): void
    {
        $other = sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair());
        $cases = [
            'altă cheie' => $this->package(['VERSION' => "1.0.1\n", 'app/A.php' => 'rau'], [], $other),
            'manifest modificat după semnare' => $this->package(['VERSION' => "1.0.1\n", 'app/A.php' => 'rau'], [], null, fn ($j) => str_replace('1.0.1', '9.9.9', $j)),
            'versiune de pornire greșită' => $this->package(['VERSION' => "1.0.1\n"], ['from' => '0.9.0']),
            'versiune mai veche' => $this->package(['VERSION' => "0.5.0\n"], ['version' => '0.5.0']),
            'scrie în .env' => $this->package(['.env' => 'APP_KEY=furat']),
            'iese din rădăcină' => $this->package(['../afara.php' => 'x']),
            'scrie în storage' => $this->package(['storage/app/x.php' => 'x']),
        ];
        foreach ($cases as $name => $zip) {
            try {
                $this->updater()->apply($zip);
                $this->fail("Cazul „{$name}” trebuia respins.");
            } catch (\RuntimeException) {
            }
            $this->assertSame('vechi', file_get_contents($this->root.'/app/A.php'), $name);
            $this->assertSame("1.0.0\n", file_get_contents($this->root.'/VERSION'), $name);
        }
        $this->assertFileDoesNotExist($this->root.'/.env');
        $this->assertFileDoesNotExist(dirname($this->root).'/afara.php');
        $this->assertSame([], glob($this->root.'/storage/app/backups/*') ?: [], 'Respingerea are loc înainte de orice copie sau modificare.');
    }

    public function test_fisier_alterat_in_arhiva_este_detectat_prin_suma_de_control(): void
    {
        $zipPath = $this->package(['VERSION' => "1.0.1\n", 'app/A.php' => 'nou']);
        $zip = new ZipArchive;
        $zip->open($zipPath);
        $zip->addFromString('files/app/A.php', 'cod strecurat');
        $zip->close();
        $this->expectExceptionMessage('alterat');
        $this->updater()->apply($zipPath);
    }

    public function test_esecul_in_timpul_aplicarii_revine_automat_la_starea_anterioara(): void
    {
        // manifestul anunță 1.0.1, dar fișierul VERSION din arhivă spune altceva: verificarea finală eșuează după copierea fișierelor
        try {
            $this->updater()->apply($this->package(['VERSION' => "7.7.7\n", 'app/A.php' => 'nou', 'app/B.php' => 'adaugat']));
            $this->fail('Trebuia să eșueze.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('anulată', $e->getMessage());
        }
        $this->assertSame('vechi', file_get_contents($this->root.'/app/A.php'));
        $this->assertSame("1.0.0\n", file_get_contents($this->root.'/VERSION'));
        $this->assertFileDoesNotExist($this->root.'/app/B.php');
        $this->assertFileExists($this->root.'/app/Sters.php');
        $this->assertFileDoesNotExist(storage_path('framework/down'), 'Site-ul iese din mentenanță și după eșec.');
    }
}
