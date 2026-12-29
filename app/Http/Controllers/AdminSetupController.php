<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminSetupController extends Controller
{
    public function login(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('pages.login', [
            'adminSetupAvailable' => $this->isSetupAvailable(),
        ]);
    }

    public function create(): View
    {
        abort_unless($this->isSetupAvailable(), 404);

        return view('pages.admin-setup');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->isSetupAvailable(), 404);

        $expectedSecret = $this->setupSecret();
        $providedSecret = $request->request->get('setup_secret');

        if ($expectedSecret === null || ! is_string($providedSecret) || ! hash_equals($expectedSecret, $providedSecret)) {
            throw ValidationException::withMessages([
                'setup_secret' => 'O código de configuração é inválido.',
            ]);
        }

        $name = $request->input('name');
        if (is_string($name)) {
            $request->merge(['name' => trim($name)]);
        }

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => mb_strtolower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        try {
            $created = Cache::lock('admin-setup-initial-administrator', 30)->block(5, function () use ($validated): bool {
                return DB::transaction(function () use ($validated): bool {
                    if (User::query()->where('perfil', 'admin')->exists()) {
                        return false;
                    }

                    $administrator = new User([
                        'name' => $validated['name'],
                        'email' => $validated['email'],
                        'password' => $validated['password'],
                    ]);
                    $administrator->perfil = 'admin';
                    $administrator->save();

                    return true;
                });
            });
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages([
                'setup_secret' => 'A configuração já está em andamento. Aguarde alguns segundos e tente novamente.',
            ]);
        }

        abort_unless($created, 404);

        if (Auth::check()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return redirect()->route('login')
            ->with('status', 'Administrador criado. Entre com seu e-mail e senha.');
    }

    private function isSetupAvailable(): bool
    {
        return $this->setupSecret() !== null
            && ! User::query()->where('perfil', 'admin')->exists();
    }

    private function setupSecret(): ?string
    {
        $secret = config('auth.admin_setup_secret');

        return is_string($secret) && strlen($secret) >= 32 ? $secret : null;
    }
}
