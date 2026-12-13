<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Отпуск, отменённый или сокращённый из-за увольнения, возвращается, если заявление отозвали. */
    public function up(): void
    {
        Schema::table('concedii', function (Blueprint $t) {
            $t->foreignId('plecare_id')->nullable()->constrained('plecari')->nullOnDelete();
            $t->json('inainte_plecare')->nullable(); // stare, sfarsit, zile, platit
        });
    }

    public function down(): void
    {
        Schema::table('concedii', function (Blueprint $t) {
            $t->dropConstrainedForeignId('plecare_id');
            $t->dropColumn('inainte_plecare');
        });
    }
};
