@extends('layouts.app')

@section('title', 'Nouvelle réclamation')

@section('content')
    @php
        $isAdmin = (auth()->user()->role === 'super_admin');
        $isRequester = (auth()->user()->role === 'requester');
        $categories = ['Technique', 'Facturation', 'Qualité de service', 'Livraison', 'Autre'];
        $priorityValues = ['Basse', 'Moyenne', 'Haute', 'Critique'];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">CENTRE DE SUIVI</span>
            <h1>Nouvelle réclamation</h1>
            <p>Enregistrez le besoin du client et ouvrez un ticket de suivi.</p>
        </div>
        <a class="button button-outline" href="{{ route('complaints.index') }}">← Retour aux réclamations</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="panel form-panel" method="post" action="{{ route('complaints.store') }}">
        @csrf

        <div class="form-section">
            <h2>Informations du plaignant</h2>
            <p>Le numéro de téléphone permet de retrouver son historique.</p>
            <div class="form-grid">
                <div class="field">
                    <label for="client_name">Nom complet <em>*</em></label>
                    <input id="client_name" name="client_name" value="{{ old('client_name') }}" required maxlength="160" placeholder="Nom du client">
                </div>
                <div class="field">
                    <label for="client_phone">Téléphone <em>*</em></label>
                    <input id="client_phone" name="client_phone" value="{{ old('client_phone') }}" required maxlength="40" placeholder="+221 77 000 00 00">
                </div>
                <div class="field">
                    <label for="organization">Entreprise / projet</label>
                    <input id="organization" name="organization" value="{{ old('organization') }}" maxlength="160" placeholder="Nom de l’organisation (facultatif)">
                </div>
                <div class="field">
                    <label for="client_email">E-mail</label>
                    <input id="client_email" name="client_email" type="email" value="{{ old('client_email') }}" maxlength="190" placeholder="client@exemple.sn">
                </div>
            </div>
        </div>

        <div class="form-section">
            <h2>Détails de la réclamation</h2>
            <p>{{ $isRequester ? 'Votre demande sera enregistrée en attente et sa priorité sera définie par l’équipe.' : 'Un ticket sera créé avec un identifiant unique.' }}</p>
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Sujet <em>*</em></label>
                    <input id="title" name="title" value="{{ old('title') }}" required maxlength="180" placeholder="Résumez le problème en quelques mots">
                </div>
                <div class="field">
                    <label for="category">Catégorie <em>*</em></label>
                    <select id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" {{ old('category') === $category ? 'selected' : '' }}>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                @unless ($isRequester)
                <div class="field">
                    <label for="priority">Niveau d’urgence <em>*</em></label>
                    <select id="priority" name="priority" required>
                        @foreach ($priorityValues as $priority)
                            <option value="{{ $priority }}" {{ (old('priority', 'Moyenne') === $priority) ? 'selected' : '' }}>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>
                @endunless
                <div class="field field-wide">
                    <label for="description">Description <em>*</em></label>
                    <textarea id="description" name="description" rows="5" required maxlength="10000" placeholder="Décrivez les faits, le contexte et les attentes du client.">{{ old('description') }}</textarea>
                </div>

                @if ($isAdmin)
                    <div class="field">
                        <label for="assigned_to">Assigner à</label>
                        <select id="assigned_to" name="assigned_to">
                            <option value="">En attente d’assignation</option>
                            @foreach ($agents as $agent)
                                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-quiet" href="{{ route('complaints.index') }}">Annuler</a>
            <button type="submit" class="button button-primary">Créer le ticket <span>→</span></button>
        </div>
    </form>
@endsection
