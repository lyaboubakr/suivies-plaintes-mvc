<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Mail\UserAccountCreated;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class UserController extends Controller
{
    public function index()
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        $users = User::withCount([
            'assignedComplaints as assigned_total',
            'assignedComplaints as resolved_total' => fn($q) => $q->where('status', 'Résolue'),
            'createdComplaints as created_total',
            'createdComplaints as created_resolved_total' => fn($q) => $q->where('status', 'Résolue'),
        ])->orderByDesc('role')->orderBy('name')->get();

        return view('users.index', compact('users'));
    }

    public function store(Request $request)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        $data = $request->validate([
            'name'     => 'required|string|max:120',
            'email'    => 'required|email|max:190|unique:jr_users,email',
            'password' => 'required|string|min:12|max:255',
            'role'     => 'required|in:agent,requester',
        ]);

        $user = User::create([
            'name'          => trim($data['name']),
            'email'         => trim($data['email']),
            'password_hash' => Hash::make($data['password']),
            'role'          => $data['role'],
            'is_active'     => 1,
        ]);

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => $data['role'] === 'requester' ? 'Compte demandeur créé' : 'Compte agent créé',
            'details' => "{$data['name']} ({$data['email']}, {$data['role']}).",
        ]);

        $roleLabel = $data['role'] === 'requester' ? 'demandeur' : 'agent';
        try {
            Mail::to($user->email)->send(new UserAccountCreated($user, $roleLabel));
        } catch (\Swift_TransportException $exception) {
            Log::error('Échec de l’envoi de l’e-mail de création de compte.', [
                'user_id' => $user->id,
                'email' => $user->email,
                'exception' => $exception,
            ]);
            return back()->with(
                'error',
                "Le compte {$roleLabel} de {$user->name} a été créé, mais l’e-mail n’a pas pu être envoyé. Vérifiez la configuration e-mail."
            );
        }

        return back()->with('success', "Le compte {$roleLabel} de {$user->name} a été créé et l’e-mail de bienvenue envoyé.");
    }

    public function toggle(User $user)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);

        if ($user->id === Auth::id()) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        if ($user->role === 'super_admin' && $user->is_active && User::where('role', 'super_admin')->where('is_active', 1)->count() <= 1) {
            return back()->with('error', 'Le dernier compte Super Admin actif ne peut pas être désactivé.');
        }

        $user->is_active = $user->is_active ? 0 : 1;
        $user->setRememberToken(Str::random(60));
        $user->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => $user->is_active ? 'Compte activé' : 'Compte désactivé',
            'details' => "{$user->name} ({$user->role}).",
        ]);

        return back()->with('success', "Le compte de {$user->name} a été " . ($user->is_active ? 'activé.' : 'désactivé.'));
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_if(Auth::user()->role !== 'super_admin', 403);
        abort_if(!in_array($user->role, ['agent', 'requester'], true), 403);

        $request->validate([
            'password' => 'required|string|min:12|max:255|confirmed',
        ]);

        $user->password_hash = Hash::make($request->password);
        $user->setRememberToken(Str::random(60));
        $user->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action'  => 'Mot de passe utilisateur modifié',
            'details' => "{$user->name} ({$user->email}).",
        ]);

        return back()->with('success', "Le mot de passe de {$user->name} a été modifié.");
    }
}
