<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = RouteServiceProvider::HOME;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    protected function attemptLogin(Request $request)
    {
        $field = filter_var($request->input('login'), FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        $credentials = [
            $field => $request->input('login'),
            'password' => $request->input('password'),
            'is_active' => 1,
        ];

        // Attempt login
        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // Check if email is verified for parent accounts
            if ($user->Profile == 1 && !$user->email_verified_at) {
                Auth::logout();
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'login' => ['Your email address is not verified. Please check your email for verification instructions.'],
                ]);
            }

            return true;
        }

        return false;
    }

    protected function validateLogin(Request $request)
    {
        $request->validate([
            'login' => 'required|string',
            'password' => 'required|string',
        ]);
    }

    protected function sendFailedLoginResponse(Request $request)
    {
        throw ValidationException::withMessages([
            'login' => [trans('auth.failed')],
        ]);
    }

    /**
     * 🔹 Redirect user after successful login based on Super_Admin value.
     */
    protected function authenticated(Request $request, $user)
    {
        if ($user->Super_Admin == 1) {
            // Client Admin user
            return redirect()->route('client-admin.dashboard.index');
        }

        // Regular Parent user
        return redirect()->route('parent.dashboard.index');
    }

    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->Super_Admin
                ? redirect()->route('client-admin.dashboard.index')
                : redirect()->route('parent.dashboard.index');
        }

        return view('auth.login');
    }
}
