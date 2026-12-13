<?php

namespace Tests\Feature;

use App\Hr\Ceas;
use App\Hr\Validari;
use App\Models\Angajat;
use App\Models\Document;
use App\Models\Jurnal;
use App\Models\Mesaj;
use App\Models\Sarcina;
use App\Models\Setare;

class DemoTest extends ProcesTestCase
{
    public function test_datele_demo_sunt_valide(): void
    {
        foreach (Angajat::all() as $a) {
            $this->assertNull(Validari::idnp($a->idnp));
            $this->assertNull(Validari::iban($a->iban));
            $this->assertGreaterThanOrEqual(0, $a->soldConcediu(app(Ceas::class)->azi()));
        }
    }

    public function test_rularea_repetata_nu_dubleaza_nimic(): void
    {
        $this->panaLa('2026-12-22');
        $numara = fn () => [Mesaj::count(), Sarcina::count(), Jurnal::count()];
        $inainte = $numara();
        $this->artisan('hr:zilnic')->assertSuccessful();
        $this->artisan('hr:zilnic')->assertSuccessful();
        $this->assertSame($inainte, $numara());
    }

    public function test_ziua_urmatoare_doar_in_demo(): void
    {
        Setare::where('cheie', 'data_demo')->delete();
        $this->post('/ziua-urmatoare')->assertForbidden();
    }

    public function test_documentele_nu_le_vede_oricine(): void
    {
        $doc = Document::where('angajat_id', $this->om('Daria')->id)->firstOrFail();
        $this->ca('Ion')->get("/documente/{$doc->id}")->assertForbidden();
        foreach (['Daria', 'Victor', 'Maria'] as $cine) {
            $this->ca($cine)->get("/documente/{$doc->id}")->assertOk()->assertSee('Ordin de acordare');
        }
    }

    public function test_schimbarea_rolului(): void
    {
        $this->post('/rol', ['angajat_id' => $this->om('Ion')->id])->assertSessionHas('actor_id', $this->om('Ion')->id);
        $this->post('/rol', ['angajat_id' => 9999])->assertSessionHasErrors('angajat_id');
    }
}
