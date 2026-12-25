<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function loginForm(Request $request)
    {
        if ($request->user()) return redirect($request->user()->homePath());
        return Inertia::render('auth/login', ['redirect' => $request->query('redirect')]);
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $user = User::where('email', $data['email'])->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        if (!$user->is_active) {
            return back()->withErrors(['email' => 'Your account is inactive. Please contact the library.'])->onlyInput('email');
        }
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $redirect = $request->input('redirect');
        if ($redirect && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return redirect($redirect);
        }
        return redirect($user->homePath());
    }

    public function registerForm(Request $request)
    {
        if ($request->user()) return redirect($request->user()->homePath());
        return Inertia::render('auth/register', ['redirect' => $request->query('redirect')]);
    }

    /** Public registration is for students only. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'email' => 'required|email|max:160|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = User::create([
            'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'] ?? null,
            'password' => $data['password'], 'role' => 'student', 'is_active' => true,
        ]);
        Auth::login($user);
        $request->session()->regenerate();
        $redirect = $request->input('redirect');
        if ($redirect && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return redirect($redirect);
        }
        return redirect('/account')->with('success', 'Welcome to StudyFlow. Your student account is ready.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
