<?php

namespace App\Hr\Procese;

use App\Hr\Ceas;
use App\Models\Angajat;
use App\Models\Sarcina;
use Illuminate\Support\Facades\DB;

/** Всё, что приложение делает само по датам. Повторный запуск в тот же день ничего не дублирует. */
final class Automatizari
{
    public function __construct(
        private Ceas $ceas,
        private Registru $registru,
        private ProcesAngajare $angajari,
        private ProcesConcediu $concedii,
        private ProcesPlecare $plecari,
    ) {}

    public function ruleaza(): void
    {
        DB::transaction(function () {
            $this->angajari->zilnic();
            $this->concedii->zilnic();
            $this->plecari->zilnic();
            $this->amintiri();
        });
    }

    /** Одно напоминание накануне срока и одно после просрочки. */
    private function amintiri(): void
    {
        $azi = $this->ceas->azi();
        foreach (Sarcina::with('angajat')->deschise()->whereDate('termen', '<=', $azi->addDay())->get() as $s) {
            $catre = $s->angajat
                ?? Angajat::where('rol', $s->rol)->where('stare', 'activ')->orderBy('id')->first()
                ?? $this->registru->director();
            if (! $catre) {
                continue;
            }
            $intarziata = $s->termen->lt($azi);
            $this->registru->mesaj($catre, ($intarziata ? 'Termen depășit: ' : 'Termen apropiat: ').$s->titlu,
                "Termen: {$s->termen->format('d.m.Y')}.", ($intarziata ? 'intarziata' : 'amintire').":{$s->id}");
        }
    }
}
