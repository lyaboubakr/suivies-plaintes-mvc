@extends('layouts.app')

@section('title', 'Réclamations')

@section('content')
    @php
        $isAdmin = (auth()->user()->role === 'super_admin');
        $isRequester = (auth()->user()->role === 'requester');
        $statusValues = ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'];
        $priorityValues = ['Basse', 'Moyenne', 'Haute', 'Critique'];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">CENTRE DE SUIVI</span>
            <h1>Réclamations</h1>
            <p>{{ $isAdmin ? 'Vue globale des tickets et de leur prise en charge.' : ($isRequester ? 'Suivez l’avancement des réclamations que vous avez créées.' : 'Retrouvez les tickets qui vous sont assignés.') }}</p>
        </div>
        <a class="button button-primary" href="{{ route('complaints.create') }}">＋ Nouvelle réclamation</a>
    </div>

    <section class="panel filter-panel">
        <form class="filter-form" method="get" action="{{ route('complaints.index') }}">
            <label class="search-field">
                <span>⌕</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Ticket, sujet, nom ou téléphone">
            </label>

            <select name="status" aria-label="Filtrer par statut">
                <option value="">Tous les statuts</option>
                @foreach ($statusValues as $status)
                    <option value="{{ $status }}" {{ $filters['status'] === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>

            <select name="priority" aria-label="Filtrer par priorité">
                <option value="">Toutes les priorités</option>
                @foreach ($priorityValues as $priority)
                    <option value="{{ $priority }}" {{ $filters['priority'] === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                @endforeach
            </select>

            <button class="button button-primary button-compact" type="submit">Filtrer</button>
            <a class="button button-quiet button-compact" href="{{ route('complaints.index') }}">Effacer</a>
        </form>
    </section>

    <section class="panel table-panel">
        <x-ticket-table :rows="$complaints" :showAgent="$isAdmin" />
    </section>
@endsection
