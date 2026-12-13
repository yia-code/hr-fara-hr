<?php

namespace App\Hr\Procese;

use App\Hr\Ceas;
use App\Hr\Refuz;
use App\Models\Angajat;
use App\Models\Plecare;
use App\Models\Sarcina;
use Illuminate\Support\Facades\DB;

/** Человек отметил задачу выполненной; здесь же всё, что из этого следует. */
final class ProcesSarcini
{
    public function __construct(
        private Ceas $ceas,
        private Registru $registru,
        private ProcesAngajare $angajari,
        private ProcesPlecare $plecari,
    ) {}

    /** @param  ?float  $suma  исправленная компенсация, только для confirma_suma */
    public function finalizeaza(Sarcina $s, Angajat $actor, ?float $suma = null): void
    {
        Refuz::daca($actor->stare !== 'activ' || ! $s->poateFinaliza($actor), 'Această sarcină este a altcuiva.');
        Refuz::daca($s->actiune === 'decide_concediu', 'Aprobă sau respinge cererea de concediu.');

        DB::transaction(function () use ($s, $actor, $suma) {
            $s->refresh();
            Refuz::daca(! $s->esteDeschisa(), 'Sarcina este deja închisă.');
            $subiect = $s->subiect;
            Refuz::daca($s->actiune === 'achita' && $this->registru->sarciniDeschise($subiect)->where('actiune', 'confirma_suma')->exists(),
                'Mai întâi confirmă suma compensației.');

            $s->update(['facuta_la' => $this->ceas->acum()]);
            $s->document?->update(['semnat_la' => $this->ceas->acum()]);
            $this->registru->om($subiect, $actor, "A făcut: {$s->titlu}");

            match ($s->actiune) {
                'semneaza_contract' => $this->angajari->contractSemnat($subiect),
                'preda_echipament' => $subiect->angajat->echipamente()->whereNull('predat_la')->update(['predat_la' => $this->ceas->azi()]),
                'primeste_echipament' => $subiect->angajat->echipamente()->whereNull('returnat_la')->update(['returnat_la' => $this->ceas->azi()]),
                'confirma_suma' => $this->confirmaSuma($subiect, $actor, $suma),
                default => null,
            };

            if ($subiect instanceof Plecare) {
                $this->plecari->incearcaInchidere($subiect);
            }
        });
    }

    private function confirmaSuma(Plecare $p, Angajat $actor, ?float $suma): void
    {
        if ($suma === null || abs($suma - $p->compensatie) < 0.005) {
            return;
        }
        $vechi = number_format($p->compensatie, 2, ',', ' ');
        $p->update(['compensatie' => $suma]);
        $this->registru->om($p, $actor, "A corectat compensația: {$vechi} -> ".number_format($suma, 2, ',', ' ').' lei');
    }
}
