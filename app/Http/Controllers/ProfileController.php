<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(): View
    {
        $user = request()->user()->loadMissing('roles');

        return view('profile.show', compact('user'));
    }
}
