<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah.']);
        }

        $request->session()->regenerate();
        ActivityLog::record('LOGIN', 'Autentikasi', 'Login ke aplikasi');

        // Notifikasi singkat hanya pada login pertama tiap hari (Asia/Jakarta).
        $user = $request->user();
        $notificationService = app(NotificationService::class);

        if ($notificationService->shouldShowDaily($user)) {
            $notifications = $notificationService->forUser($user);
            $notificationService->markDailyShown($user);

            if ($notifications !== []) {
                $request->session()->flash('daily_notifications', $notifications);
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        ActivityLog::record('LOGOUT', 'Autentikasi', 'Logout dari aplikasi');

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
