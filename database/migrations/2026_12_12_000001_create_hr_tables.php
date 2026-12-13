<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departamente', function (Blueprint $t) {
            $t->id();
            $t->string('nume')->unique();
            $t->unsignedInteger('prezenta_minima')->default(1);
            $t->timestamps();
        });

        Schema::create('angajati', function (Blueprint $t) {
            $t->id();
            $t->foreignId('departament_id')->nullable()->constrained('departamente');
            $t->string('prenume');
            $t->string('nume');
            $t->string('rol')->default('salariat'); // director, sef, contabil, it, salariat
            $t->string('stare')->default('candidat')->index(); // candidat, activ, plecat
            $t->string('functie');
            $t->boolean('conducere')->default(false); // preaviz de o lună
            $t->boolean('necalificat')->default(false);
            $t->string('idnp', 13)->nullable()->unique();
            $t->string('email')->nullable();
            $t->string('telefon')->nullable();
            $t->string('adresa')->nullable();
            $t->string('iban', 24)->nullable();
            $t->unsignedInteger('salariu'); // lei pe lună
            $t->date('data_angajare');
            $t->date('sfarsit_proba')->nullable();
            $t->date('data_incetare')->nullable();
            $t->unsignedInteger('zile_folosite_anterior')->default(0); // înainte de aplicație
            $t->timestamps();
        });

        Schema::create('angajari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->constrained('angajati')->cascadeOnDelete();
            $t->string('token', 64)->unique(); // link personal pentru anchetă
            $t->string('stare')->default('ancheta')->index();
            $t->text('text_original')->nullable();
            $t->string('sursa_analiza')->default('formular'); // claude, local, formular
            $t->unsignedInteger('proba_luni')->nullable();
            $t->timestamp('ancheta_la')->nullable();
            $t->timestamp('semnat_la')->nullable();
            $t->timestamps();
        });

        Schema::create('concedii', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->constrained('angajati')->cascadeOnDelete();
            $t->string('tip')->default('anual'); // anual, medical, neplatit
            $t->date('inceput');
            $t->date('sfarsit');
            $t->unsignedInteger('zile'); // fără sărbători
            $t->string('stare')->default('in_asteptare')->index(); // in_asteptare, aprobat, respins, anulat
            $t->text('text_original')->nullable();
            $t->string('sursa_analiza')->default('formular');
            $t->boolean('auto_aprobat')->default(false);
            $t->foreignId('decis_de')->nullable()->constrained('angajati');
            $t->timestamp('decis_la')->nullable();
            $t->timestamp('escaladat_la')->nullable();
            $t->string('motiv')->nullable();
            $t->timestamps();
        });

        Schema::create('plecari', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->constrained('angajati')->cascadeOnDelete();
            $t->date('data_cerere');
            $t->date('ultima_zi');
            $t->decimal('zile_nefolosite', 6, 2);
            $t->decimal('compensatie', 12, 2); // estimare, confirmă contabilul
            $t->string('stare')->default('in_curs')->index(); // in_curs, retrasa, inchisa
            $t->timestamps();
        });

        Schema::create('echipamente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->constrained('angajati')->cascadeOnDelete();
            $t->string('denumire');
            $t->string('serie')->nullable();
            $t->date('predat_la')->nullable();
            $t->date('returnat_la')->nullable();
            $t->timestamps();
        });

        Schema::create('sarcini', function (Blueprint $t) {
            $t->id();
            $t->nullableMorphs('subiect'); // angajare, concediu, plecare
            $t->string('rol');
            $t->foreignId('angajat_id')->nullable()->constrained('angajati');
            $t->string('titlu');
            $t->string('temei')->nullable(); // articolul
            $t->date('termen')->nullable()->index();
            $t->timestamp('facuta_la')->nullable();
            $t->timestamps();
        });

        Schema::create('documente', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->constrained('angajati')->cascadeOnDelete();
            $t->nullableMorphs('subiect');
            $t->string('tip');
            $t->string('titlu');
            $t->longText('continut'); // HTML păstrat exact cum a fost generat
            $t->timestamp('semnat_la')->nullable();
            $t->timestamps();
        });

        Schema::create('mesaje', function (Blueprint $t) {
            $t->id();
            $t->foreignId('angajat_id')->nullable()->constrained('angajati')->nullOnDelete();
            $t->string('catre');
            $t->string('subiect');
            $t->text('corp');
            $t->timestamps();
        });

        Schema::create('jurnal', function (Blueprint $t) {
            $t->id();
            $t->nullableMorphs('subiect');
            $t->string('executant'); // AUTOMAT, OM
            $t->string('actor')->nullable();
            $t->string('descriere');
            $t->timestamps();
        });

        Schema::create('setari', function (Blueprint $t) {
            $t->string('cheie')->primary();
            $t->json('valoare')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['setari', 'jurnal', 'mesaje', 'documente', 'sarcini', 'echipamente', 'plecari', 'concedii', 'angajari', 'angajati', 'departamente'] as $tabel) {
            Schema::dropIfExists($tabel);
        }
    }
};
