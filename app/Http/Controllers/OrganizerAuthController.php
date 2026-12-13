<?php

namespace App\Http\Controllers;

use App\Models\Organizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OrganizerAuthController extends Controller
{
    public function form()
    {
        return view('login');
    }

    public function login(Request $r)
    {
        $data = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $o = Organizer::where('email', $data['email'])->first();
        if (! $o || ! Hash::check($data['password'], $o->password_hash)) {
            return back()->withErrors(['email' => 'Email or password not correct'])->onlyInput('email');
        }
        $r->session()->regenerate();
        $r->session()->put('organizer_id', $o->id);

        return redirect('/events');
    }

    public function logout(Request $r)
    {
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/login')->header('Cache-Control', 'no-store');
    }
}
