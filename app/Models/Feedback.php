<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Rückmeldung eines Nutzers (Idee, Problem, Frage). */
class Feedback extends Model
{
    protected $table = 'feedback';

    protected $guarded = [];

    public const KINDS = ['idea' => 'Idee', 'problem' => 'Problem', 'question' => 'Frage'];
}
