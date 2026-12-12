<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Rules\StudentEmail;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $email = $request->input('email');
        $nimNip = $request->input('nim_nip');

        $request->merge([
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
            'nim_nip' => is_string($nimNip) ? trim($nimNip) : $nimNip,
        ]);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                new StudentEmail,
                'unique:'.User::class,
            ],
            'nim_nip' => ['required', 'string', 'max:30'],
            'password' => [
                'required',
                'confirmed',
                Rules\Password::min(5)
                    ->max(18)
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'nim_nip.required' => 'NPM / NIM wajib diisi.',
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'nim_nip' => $request->nim_nip,
            'password' => Hash::make($request->password),
        ]);

        $user->assignRole(Role::findOrCreate('User', 'web'));

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
