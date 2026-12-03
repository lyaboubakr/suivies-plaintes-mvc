@extends('layouts.app')

@section('title', 'Équipe')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">ADMINISTRATION</span>
            <h1>Gestion de l’équipe</h1>
            <p>Créez des comptes agents ou demandeurs, gérez leurs accès et modifiez leurs mots de passe.</p>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <div class="team-grid">
        <section class="panel team-list">
            <div class="panel-heading">
                <div><h2>Membres de l’équipe</h2><p>{{ $users->count() }} compte(s)</p></div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Membre</th>
                            <th>Rôle</th>
                            <th>Tickets</th>
                            <th>Résolus</th>
                            <th>Accès</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $member)
                            <tr>
                                <td>
                                    <strong>{{ $member->name }}</strong>
                                    <small class="cell-sub">{{ $member->email }}</small>
                                </td>
                                <td>{{ $member->role === 'super_admin' ? 'Super Admin' : ($member->role === 'requester' ? 'Demandeur' : 'Agent') }}</td>
                                <td>{{ $member->role === 'requester' ? $member->created_total : $member->assigned_total }}</td>
                                <td>{{ $member->role === 'requester' ? $member->created_resolved_total : $member->resolved_total }}</td>
                                <td>
                                    <span class="user-state {{ $member->is_active ? 'is-active' : 'is-inactive' }}">
                                        {{ $member->is_active ? 'Actif' : 'Désactivé' }}
                                    </span>
                                </td>
                                <td class="team-actions">
                                    @if ($member->id !== auth()->id())
                                        <form method="post" action="{{ route('users.toggle', $member->id) }}">
                                            @csrf
                                            <button class="text-button" type="submit">{{ $member->is_active ? 'Désactiver' : 'Activer' }}</button>
                                        </form>
                                    @else
                                        <small>Vous</small>
                                    @endif

                                    @if (in_array($member->role, ['agent', 'requester'], true))
                                        <details class="password-reset">
                                            <summary>Changer le mot de passe</summary>
                                            <form method="post" action="{{ route('users.resetPassword', $member->id) }}" class="form-stack">
                                                @csrf
                                                <label>Nouveau mot de passe</label>
                                                <input name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                                                <label>Confirmer le mot de passe</label>
                                                <input name="password_confirmation" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                                                <button type="submit" class="button button-primary button-full">Enregistrer</button>
                                            </form>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel create-user-panel">
            <h2>Ajouter un utilisateur</h2>
            <p>Le mot de passe provisoire doit contenir au moins 12 caractères.</p>
            <form method="post" action="{{ route('users.store') }}" class="form-stack">
                @csrf
                <label for="user_name">Nom complet</label>
                <input id="user_name" name="name" required maxlength="120">
                <label for="user_email">E-mail professionnel</label>
                <input id="user_email" name="email" type="email" required maxlength="190">
                <label for="user_role">Type de compte</label>
                <select id="user_role" name="role" required>
                    <option value="agent" {{ old('role', 'agent') === 'agent' ? 'selected' : '' }}>Agent de traitement</option>
                    <option value="requester" {{ old('role') === 'requester' ? 'selected' : '' }}>Demandeur (création et suivi de ses réclamations)</option>
                </select>
                <label for="user_password">Mot de passe provisoire</label>
                <input id="user_password" name="password" type="password" required minlength="12" maxlength="255" autocomplete="new-password">
                <button type="submit" class="button button-primary button-full">Créer le compte</button>
            </form>
        </section>
    </div>
@endsection
