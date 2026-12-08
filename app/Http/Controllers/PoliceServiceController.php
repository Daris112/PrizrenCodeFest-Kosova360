<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PoliceServiceController extends Controller
{
    public function index(): View
    {
        return view('police.index');
    }

    public function safety(): View
    {
        return view('police.safety');
    }

    public function resources(): View
    {
        return view('police.resources');
    }
}
