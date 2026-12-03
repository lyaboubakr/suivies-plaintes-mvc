@extends('layouts.app')

@section('title', 'Rapports')

@section('content')
    @php
        $statusValues = ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'];
        $priorityValues = ['Basse', 'Moyenne', 'Haute', 'Critique'];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">ANALYSE & EXPORT</span>
            <h1>Rapports</h1>
            <p>Filtrez les réclamations et exportez les données au format Excel / CSV.</p>
        </div>
        <a class="button button-outline" href="{{ route('reports.export', request()->query()) }}">↓ Exporter CSV</a>
    </div>

    <section class="panel filter-panel">
        <form class="filter-form" method="get" action="{{ route('reports') }}">
            <label class="search-field">
                <span>⌕</span>
                <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Ticket, sujet, nom ou téléphone">
            </label>

            <select name="status">
                <option value="">Tous les statuts</option>
                @foreach ($statusValues as $status)
                    <option value="{{ $status }}" {{ $filters['status'] === $status ? 'selected' : '' }}>{{ $status }}</option>
                @endforeach
            </select>

            <select name="priority">
                <option value="">Toutes les priorités</option>
                @foreach ($priorityValues as $priority)
                    <option value="{{ $priority }}" {{ $filters['priority'] === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                @endforeach
            </select>

            <input type="date" name="from" value="{{ $filters['from'] }}" aria-label="Date de début">
            <input type="date" name="to" value="{{ $filters['to'] }}" aria-label="Date de fin">

            <select name="agent">
                <option value="">Tous les agents</option>
                @foreach ($agents as $agent)
                    <option value="{{ $agent->id }}" {{ $filters['agent'] === (string)$agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                @endforeach
            </select>

            <button class="button button-primary button-compact" type="submit">Filtrer</button>
            <a class="button button-quiet button-compact" href="{{ route('reports') }}">Effacer</a>
        </form>
    </section>

    <div class="report-summary">
        <span><strong>{{ $complaints->count() }}</strong> tickets (maximum 200 affichés)</span>
        <button type="button" class="button button-outline button-compact" data-print-report>Imprimer / PDF</button>
    </div>

    <section class="panel table-panel">
        <x-ticket-table :rows="$complaints" :showAgent="true" />
    </section>
@endsection
