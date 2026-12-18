<?php

namespace App\Services\Ai;

use Anthropic\Client;
use App\Models\Setting;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Support\Facades\Crypt;

/**
 * Acces la Claude API. Cheia stă criptată în setarea „ai”, separat de SMTP și de 1C,
 * și nu ajunge niciodată în browser: toate apelurile pleacă de pe server.
 */
class Claude
{
    public const DEFAULT_MODEL = 'claude-opus-5-5';

    public const MODELS = [
        'claude-opus-5-5' => 'Claude Opus 5.5 (recomandat)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 (mai ieftin)',
        'claude-haiku-5-5' => 'Claude Haiku 5.5 (cel mai ieftin)',
        'claude-fable-5-2' => 'Claude Fable 5.2 (cel mai capabil, cel mai scump)',
    ];

    /** Modelele pentru care cerem reluarea automată pe un model de rezervă la un refuz de politică. */
    private const WITH_FALLBACK = ['claude-opus-5-5', 'claude-sonnet-5-5', 'claude-fable-5-2'];

    public static function settings(): array
    {
        return (array) Setting::get('ai', []);
    }

    public static function apiKey(): ?string
    {
        $enc = self::settings()['api_key'] ?? null;
        if (! $enc) {
            return null;
        }
        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable) {
            return null;
        }
    }

    public static function configured(): bool
    {
        return self::apiKey() !== null;
    }

    public static function model(): string
    {
        $m = self::settings()['model'] ?? null;

        return isset(self::MODELS[$m]) ? $m : self::DEFAULT_MODEL;
    }

    public function client(float $timeoutSeconds): Client
    {
        $key = self::apiKey() ?? throw new \RuntimeException('Cheia Claude API nu este configurată.');
        // testele leagă „ai.http” la un client HTTP simulat
        $http = app()->bound('ai.http') ? app('ai.http') : new GuzzleClient(['timeout' => $timeoutSeconds, 'connect_timeout' => 10]);

        return new Client(apiKey: $key, requestOptions: ['transporter' => $http, 'maxRetries' => 1]);
    }

    /** Parametrii comuni ai unei cereri; reluarea la refuz se cere doar pe modelele care o acceptă. */
    public function base(): array
    {
        $model = self::model();
        $p = ['model' => $model];
        if (in_array($model, self::WITH_FALLBACK, true)) {
            $p['betas'][] = 'server-side-fallback-2026-07-01';
            $p['fallbacks'] = 'default';
        }

        return $p;
    }
}
