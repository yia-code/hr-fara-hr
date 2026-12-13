<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sarcini', function (Blueprint $t) {
            $t->string('actiune')->nullable(); // что следует из выполнения, см. ProcesSarcini
            $t->foreignId('document_id')->nullable()->constrained('documente');
            $t->timestamp('anulata_la')->nullable();
        });
        Schema::table('mesaje', function (Blueprint $t) {
            $t->string('cheie')->nullable()->unique(); // защита от повторной отправки
        });
        Schema::table('documente', function (Blueprint $t) {
            $t->timestamp('anulat_la')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('documente', fn (Blueprint $t) => $t->dropColumn('anulat_la'));
        Schema::table('mesaje', function (Blueprint $t) {
            $t->dropUnique(['cheie']);
            $t->dropColumn('cheie');
        });
        Schema::table('sarcini', function (Blueprint $t) {
            $t->dropConstrainedForeignId('document_id');
            $t->dropColumn(['actiune', 'anulata_la']);
        });
    }
};
