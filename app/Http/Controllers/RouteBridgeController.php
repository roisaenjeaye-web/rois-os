<?php

namespace App\Http\Controllers;

use App\Services\Security\OwnerSecurityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class RouteBridgeController extends Controller
{
    public function home(): RedirectResponse
    {
        return redirect()->route('dashboard');
    }

    public function internalAuthCheckOwner(Request $request, OwnerSecurityService $sec): Response
    {
        if ($request->session()->get('rois_owner_authenticated') !== true) {
            return response()->noContent(401);
        }
        if ($sec->isTwoFactorEnabled() && $request->session()->get('rois_owner_2fa_verified') !== true) {
            return response()->noContent(401);
        }

        return response()->noContent(200);
    }

    public function academic(): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => 'tasks']);
    }

    public function finance(): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => 'cashflows']);
    }

    public function life(): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => 'betta']);
    }

    public function aiCoach(): RedirectResponse
    {
        return redirect()->route('dashboard', ['tab' => 'goals']);
    }
}
