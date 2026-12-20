<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // textul propriu al administratorului pentru o pagină locală; paginile există și fără rând aici
        Schema::create('local_pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 64)->unique();
            $t->text('note_ro')->nullable();
            $t->text('note_ru')->nullable();
            $t->boolean('is_published')->default(true);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('local_pages');
    }
};
