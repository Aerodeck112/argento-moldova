<?php

use App\Models\HomeBlock;
use Illuminate\Database\Migrations\Migration;

/** Instalările existente primesc șirul „Produse noi” după categorii, iar configuratorul coboară sub ele. */
return new class extends Migration
{
    public function up(): void
    {
        if (HomeBlock::query()->count() === 0 || HomeBlock::query()->where('type', 'new_products')->exists()) {
            return;
        }
        $at = HomeBlock::query()->where('type', 'categories')->value('position') ?? HomeBlock::query()->max('position');
        HomeBlock::query()->where('position', '>', $at)->increment('position', 1);
        HomeBlock::query()->create(['type' => 'new_products', 'title' => 'Produse noi în catalog', 'position' => $at + 1]);
        // ordinea de magazin: categoriile și produsele noi înaintea configuratorului
        if ($cfg = HomeBlock::query()->where('type', 'configurator')->where('position', '<', $at)->first()) {
            HomeBlock::query()->where('position', '>', $at + 1)->increment('position', 1);
            $cfg->update(['position' => $at + 2]);
        }
    }

    public function down(): void
    {
        HomeBlock::query()->where('type', 'new_products')->delete();
    }
};
