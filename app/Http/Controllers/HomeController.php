<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $classes = Classe::with('coach')->where('start', '>', now())->orderBy('start')->take(3)->get();

        return view('welcome', compact('classes'));
    }
}
