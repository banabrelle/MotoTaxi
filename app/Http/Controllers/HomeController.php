<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Page d'accueil publique ; un utilisateur connecté est envoyé vers son espace. */
class HomeController extends Controller
{
    public function __invoke(Request $request)
    {
        if ($request->user()) {
            return redirect($request->user()->homeRoute());
        }

        return view('home');
    }
}
