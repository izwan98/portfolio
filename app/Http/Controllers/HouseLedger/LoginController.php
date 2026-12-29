<?php

namespace App\Http\Controllers\HouseLedger;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function show(): View
    {
        return view('house-ledger.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::guard('ledger')->attempt($credentials, remember: true)) {
            return back()->withErrors(['email' => 'That email and password do not match.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('house-ledger.month.show'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('ledger')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('house-ledger.login');
    }
}
