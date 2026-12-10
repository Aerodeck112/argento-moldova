<?php

use App\Models\HomeBlock;
use Illuminate\Database\Migrations\Migration;

/** Instalările existente: titlul simplu devine slider și apare blocul configuratorului. */
return new class extends Migration
{
    public function up(): void
    {
        if (HomeBlock::query()->count() === 0 || HomeBlock::query()->whereIn('type', ['slider', 'configurator'])->exists()) {
            return;
        }
        $hero = HomeBlock::query()->where('type', 'hero')->orderBy('position')->first();
        $at = $hero?->position ?? -1;
        HomeBlock::query()->where('position', '>', $at)->increment('position', 1);
        if ($hero) {
            $slides = HomeBlock::defaultSlides();
            $slides[0]['title'] = $hero->title ?: $slides[0]['title'];
            $slides[0]['text'] = $hero->data['text'] ?? $slides[0]['text'];
            $hero->update(['type' => 'slider', 'title' => 'Slider prima pagină', 'data' => ['slides' => $slides]]);
        } else {
            HomeBlock::query()->create(['type' => 'slider', 'title' => 'Slider prima pagină', 'data' => ['slides' => HomeBlock::defaultSlides()], 'position' => 0]);
            $at = 0;
        }
        HomeBlock::query()->create(['type' => 'configurator', 'title' => 'Găsește piesa după dimensiune', 'position' => $at + 1,
            'data' => ['text' => 'Alege tipul, diametrul și lungimea. Desenul se schimbă odată cu dimensiunea, iar dedesubt apar variantele din catalog, cu cod și preț.']]);
    }

    public function down(): void
    {
        HomeBlock::query()->where('type', 'configurator')->delete();
    }
};
