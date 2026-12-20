<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class WebAuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'login' => ['bail', 'required', 'string', 'max:255'],
            'password' => ['bail', 'required', 'string'],
        ]);

        $login = trim($credentials['login']);

        $user = User::where('email', $login)
            ->orWhere('username', $login)
            ->first();

        if ($user === null || !Hash::check($credentials['password'], $user->password)) {
            return back()
                ->withErrors(['login' => 'Invalid username/email or password.'])
                ->onlyInput('login', 'remember');
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $this->issueWebApiToken($request, $user);

        return redirect()->intended('/');
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }

        return view('register');
    }

    private const RESERVED_USERNAMES = [
        'login',
        'register',
        'logout',
        'movies',
        'reviews',
        'members',
        'profile',
        'api',
        'docs',
        'sanctum',
    ];

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'username' => [
                'bail',
                'required',
                'string',
                'max:255',
                'regex:' . User::REGEX_USERNAME,
                'unique:users,username',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (in_array(strtolower((string) $value), self::RESERVED_USERNAMES, true)) {
                        $fail('This username is reserved.');
                    }
                },
            ],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['bail', 'required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'username' => $data['username'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        Auth::login($user);
        $request->session()->regenerate();
        $this->issueWebApiToken($request, $user);

        return redirect('/');
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();
        $tokenId = $request->session()->get('api_token_id');

        if ($user !== null && $tokenId) {
            $user->tokens()->whereKey($tokenId)->delete();
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function issueWebApiToken(Request $request, User $user): void
    {
        $token = $user->createToken('web-session');
        $request->session()->put('api_token', $token->plainTextToken);
        $request->session()->put('api_token_id', $token->accessToken->id);
    }
}
