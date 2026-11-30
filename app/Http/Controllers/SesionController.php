<?php
 
namespace App\Http\Controllers;
 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
 
class SesionController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }
 
    public function store(Request $request)
    {
        $credenciales = $request->validate([
            'email'    => ['required', 'email'],
            'password' => ['required'],
        ], [
            'email.required'    => 'Escribe tu correo electrónico.',
            'email.email'       => 'El correo no tiene un formato válido.',
            'password.required' => 'Escribe tu contraseña.',
        ]);
 
        if (! Auth::attempt($credenciales, $request->boolean('recordar'))) {
            return back()
                ->withErrors(['email' => 'Correo o contraseña incorrectos.'])
                ->onlyInput('email');
        }
 
        $request->session()->regenerate();
 
        return redirect()->intended(route('inicio'));
    }
 
    public function destroy(Request $request)
    {
        Auth::logout();
 
        $request->session()->invalidate();
        $request->session()->regenerateToken();
 
        return redirect()->route('login');
    }
}
