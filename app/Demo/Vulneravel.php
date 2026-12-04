<?php

namespace App\Demo;

use Illuminate\Support\Facades\DB;

// DEMONSTRAÇÃO: código vulnerável de propósito (SQL Injection).
// O Semgrep deve classificar como CRITICAL e bloquear a esteira.
class Vulneravel
{
    public function buscar(string $email)
    {
        return DB::select("select * from users where email = '$email'");
    }
}
