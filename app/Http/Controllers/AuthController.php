<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('rois_owner_authenticated') === true) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => ['required', 'string', 'max:64'],
            'password' => ['required', 'string'],
        ]);

        $ownerUsername = mb_strtolower(trim((string) config('services.rois.owner_username')));
        $ownerPassword = (string) config('services.rois.owner_password');

        if (
            $ownerUsername === ''
            || $ownerPassword === ''
            || ! hash_equals($ownerUsername, mb_strtolower(trim($credentials['username'])))
            || ! hash_equals($ownerPassword, $credentials['password'])
        ) {
            return back()
                ->withInput($request->only('username'))
                ->withErrors(['username' => 'Username atau password owner tidak sesuai.']);
        }

        $request->session()->regenerate();
        $request->session()->put('rois_owner_authenticated', true);
        $request->session()->put('rois_owner_username', $ownerUsername);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
