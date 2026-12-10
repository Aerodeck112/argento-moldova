<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            // Limită de expunere orientativă, stabilită de Argento. NULL = fără limită setată. Nu blochează: avertizează la aprobare.
            $t->unsignedBigInteger('credit_limit_minor')->nullable()->after('pickup_wholesale');
        });
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $t) => $t->dropColumn('credit_limit_minor'));
    }
};
