<?php

namespace Tests\Feature;

use App\Models\Angajare;
use App\Models\Angajat;
use App\Models\Setare;
use Inertia\Testing\AssertableInertia as Pagina;

class EcraneTest extends ProcesTestCase
{
    private const ECRANE = ['/azi' => 'Azi', '/concedii' => 'Concedii', '/plecari' => 'Plecari', '/oameni' => 'Oameni', '/mesaje' => 'Mesaje', '/reguli' => 'Reguli'];

    public function test_fiecare_rol_deschide_fiecare_ecran(): void
    {
        foreach (Angajat::where('stare', 'activ')->get() as $om) {
            foreach (self::ECRANE as $url => $componenta) {
                $this->ca($om->prenume)->get($url)->assertOk()
                    ->assertInertia(fn (Pagina $p) => $p->component($componenta)->where('actor.id', $om->id)->has('persoane', 9));
            }
        }
        $this->get('/')->assertRedirect('/azi');
    }

    public function test_angajarile_le_vede_doar_directorul(): void
    {
        $this->ca('Victor')->get('/angajari')->assertOk()->assertInertia(fn (Pagina $p) => $p->component('Angajari'));
        $this->ca('Ion')->get('/angajari')->assertForbidden();
    }

    public function test_datele_personale_nu_le_vede_oricine(): void
    {
        $ion = $this->om('Ion');
        $carduri = fn (string $cine) => collect($this->ca($cine)->get('/oameni')->viewData('page')['props']['oameni'])->keyBy('id');

        $this->assertSame($ion->idnp, $carduri('Maria')[$ion->id]['personal']['idnp']);
        $this->assertSame($ion->idnp, $carduri('Ion')[$ion->id]['personal']['idnp']);
        $this->assertNull($carduri('Daria')[$ion->id]['personal']);
        $this->assertSame([], $carduri('Daria')[$ion->id]['documente']);
    }

    public function test_azi_arata_sarcinile_si_jurnalul_meu(): void
    {
        $this->cere('Ion', '2026-12-21', '2026-12-30')->assertRedirect();

        $this->ca('Elena')->get('/azi')->assertInertia(fn (Pagina $p) => $p
            ->where('sarcini.0.actiune', 'decide_concediu')
            ->where('actor.sarcini', 1)
            ->where('rezumat', null));
        $this->ca('Ion')->get('/azi')->assertInertia(fn (Pagina $p) => $p
            ->has('sarcini', 0)
            ->where('jurnal.0.despre', 'Concediu · Ion Rusu'));
        // Чужие дела в журнале не видны.
        $this->ca('Olga')->get('/azi')->assertInertia(fn (Pagina $p) => $p->has('jurnal', 0));
        $this->ca('Victor')->get('/azi')->assertInertia(fn (Pagina $p) => $p->where('rezumat.concedii', 1)->where('altele', fn ($a) => collect($a)->contains('actiune', 'decide_concediu')));
    }

    public function test_concedii_de_decis_si_calendarul(): void
    {
        $this->cere('Ion', '2026-12-21', '2026-12-30');

        $this->ca('Elena')->get('/concedii')->assertInertia(fn (Pagina $p) => $p
            ->has('deDecis', 1)
            ->has('calendar.zile', 42)
            ->where('calendar.zile.11.sarbatoare', 'Crăciunul (stil nou)'));
        $this->ca('Olga')->get('/concedii')->assertInertia(fn (Pagina $p) => $p->has('deDecis', 0)->has('calendar.randuri', 2));
        $this->ca('Ion')->post('/concedii', ['tip' => 'anual', 'inceput' => '2026-12-15', 'sfarsit' => '2026-12-15'])
            ->assertSessionHas('inertia.flash_data.succes');
    }

    public function test_plecari(): void
    {
        $this->ca('Victor')->post('/plecari', ['angajat_id' => $this->om('Vlad')->id, 'data_cerere' => '2026-12-14'])->assertRedirect();

        $this->ca('Vlad')->get('/plecari')->assertInertia(fn (Pagina $p) => $p
            ->has('dosare', 1)
            ->where('dosare.0.poateRetrage', true)
            ->has('dosare.0.documente', 4)
            ->has('poatePleca', 0));
        $this->ca('Olga')->get('/plecari')->assertInertia(fn (Pagina $p) => $p->has('dosare', 0)->has('poatePleca', 1));
        $this->ca('Victor')->get('/plecari')->assertInertia(fn (Pagina $p) => $p
            ->where('dosare.0.compensatie', fn ($v) => $v > 0)
            ->where('dosare.0.calcul', '32 luni lucrate × 28 / 12 − 66 zile folosite')
            ->where('dosare.0.suma_confirmata', false));
        $this->ca('Daria')->get('/plecari')->assertInertia(fn (Pagina $p) => $p->has('dosare', 0));
    }

    public function test_ancheta_fara_rol(): void
    {
        $this->ca('Victor')->post('/angajari', [
            'prenume' => 'Ana', 'nume' => 'Sandu', 'functie' => 'Programator', 'salariu' => 18000, 'data_angajare' => '2026-12-21',
        ])->assertRedirect();
        $token = Angajare::latest('id')->value('token');

        $this->get("/ancheta/{$token}")->assertOk()->assertInertia(fn (Pagina $p) => $p
            ->component('Ancheta')->where('trimisa', false)->where('prenume', 'Ana')->where('actor', null));
        $this->get('/ancheta/gresit')->assertNotFound();
        $this->ca('Victor')->get('/angajari')->assertInertia(fn (Pagina $p) => $p->where('dosare.0.link', url("/ancheta/{$token}")));
    }

    public function test_directorul_schimba_regulile(): void
    {
        $pagina = $this->ca('Victor')->get('/reguli')->viewData('page')['props'];
        $norme = collect($pagina['norme'])->pluck('valoare', 'cheie')->all();
        $firma = $pagina['setari'];
        $this->assertSame('Nistru Demo SRL', $pagina['firma'], 'numele firmei din antet nu e suprascris');

        $this->ca('Ion')->post('/reguli', ['norme' => $norme, 'firma' => $firma])->assertForbidden();

        $firma['auto_aprobare_zile_max'] = 5;
        $this->ca('Victor')->post('/reguli', ['norme' => [...$norme, 'preaviz_zile' => 21], 'firma' => $firma])->assertSessionHasNoErrors();
        $this->assertSame(21, Setare::find('preaviz_zile')->valoare);
        $this->assertSame(5, Setare::find('auto_aprobare_zile_max')->valoare);
        $this->assertNull(Setare::find('concediu_zile_an'), 'valorile implicite nu se salvează');

        // Înapoi la implicit: setarea dispare.
        $firma['auto_aprobare_zile_max'] = 3;
        $this->ca('Victor')->post('/reguli', ['norme' => $norme, 'firma' => $firma]);
        $this->assertNull(Setare::find('preaviz_zile'));
        $this->assertNull(Setare::find('auto_aprobare_zile_max'));

        $this->ca('Victor')->post('/reguli', ['norme' => $norme, 'firma' => [...$firma, 'idno' => '1000000000000']])->assertSessionHasErrors('firma.idno');
        $this->ca('Victor')->post('/reguli', ['norme' => [...$norme, 'concediu_zile_an' => 0], 'firma' => $firma])->assertSessionHasErrors('norme.concediu_zile_an');
    }

    public function test_ziua_urmatoare_spune_ce_a_facut(): void
    {
        $this->ca('Victor')->post('/ziua-urmatoare')->assertSessionHas('inertia.flash_data.succes', fn ($t) => str_starts_with($t, 'Azi este 15.12.2026.'));
    }

    public function test_schimbarea_rolului_nu_lasa_pe_un_ecran_interzis(): void
    {
        $ion = $this->om('Ion')->id;
        $this->ca('Victor')->from('/angajari')->post('/rol', ['angajat_id' => $ion])->assertRedirect('/azi');
        $this->ca('Victor')->from('/concedii')->post('/rol', ['angajat_id' => $ion])->assertRedirect('/concedii');
        $this->ca('Ion')->from('/angajari')->post('/rol', ['angajat_id' => $this->om('Victor')->id])->assertRedirect('/angajari');
    }
}
