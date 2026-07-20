<?php
namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;

class LogController extends Controller
{
    public function index()
    {
        return view('operator.log-activity.index', [
            'logsDb' => LogAktivitas::with('user')->latest()->paginate(25),
        ]);
    }
}
