<?php

namespace App\Modules\FreshRadar\Collectors;

class StatistikGhpiCollector extends StatistikAustriaCollector
{
    public function __construct()
    {
        parent::__construct('statistik_ghpi');
    }
}
