<?php

namespace App\Modules\FreshRadar\Collectors;

interface Collector
{
    /**
     * Holt Daten der Quelle und liefert normalisierte Beobachtungen.
     * Bei Abruf- oder Formatfehler eine Exception werfen (kein Ersatzwert, keine 0).
     *
     * @return list<array{subject_type:string,subject_key:string,metric:string,period:string,value:?float,status?:string,gap_reason?:?string,valid_until?:?\DateTimeInterface,payload?:array}>
     */
    public function collect(): array;
}
