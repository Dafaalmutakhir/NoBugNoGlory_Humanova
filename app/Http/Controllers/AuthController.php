<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function createRegistration(): View
    {
        return view('auth.register');
    }

    public function storeRegistration(Request $request): RedirectResponse
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'participant',
            ]);
        } catch (QueryException $exception) {
            $driverCode = $exception->errorInfo[1] ?? null;
            $isDuplicateEmail = $driverCode === 1062
                || (($exception->errorInfo[0] ?? null) === '23000'
                    && str_contains($exception->getMessage(), 'users.email'));

            if (! $isDuplicateEmail) {
                throw $exception;
            }

            return back()
                ->withErrors(['email' => 'Email tersebut sudah digunakan.'])
                ->withInput($request->except(['password', 'password_confirmation']));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('war-cuti.method.create')
            ->with('status', 'Akun peserta berhasil dibuat. Selamat mengikuti War Cuti.');
    }

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'remember' => ['sometimes', 'boolean'],
        ]);
        $validated['email'] = Str::lower($validated['email']);

        if (! Auth::attempt([
            'email' => $validated['email'],
            'password' => $validated['password'],
        ], $validated['remember'] ?? false)) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->withInput($request->only('email'));
        }

        $user = $request->user();
        if ($user instanceof User && $user->role === 'admin') {
            $request->session()->regenerate();

            return redirect()->route('admin.dashboard');
        }

        $isParticipant = $user instanceof User && $user->role === 'participant';
        $isActiveEmployee = $user instanceof User
            && $user->role === 'karyawan'
            && $user->karyawan()->where('status', 'aktif')->exists();

        if (! $isParticipant && ! $isActiveEmployee) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['email' => 'Akun ini tidak memiliki akses ke War Cuti.'])
                ->withInput($request->only('email'));
        }

        $request->session()->regenerate();

        return redirect()->route('war-cuti.method.create');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
