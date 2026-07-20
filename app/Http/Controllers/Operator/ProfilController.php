<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns_Profil;

class ProfilController extends Controller
{
    use Concerns_Profil;
    protected function profilView(): string { return 'operator.profil.edit'; }
}
