@extends('layouts.app')

@section('title', 'Plaignants & clients')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">HISTORIQUE CLIENT</span>
            <h1>{{ isset($selectedClient) ? $selectedClient->name : 'Plaignants & clients' }}</h1>
            <p>
                @if (isset($selectedClient))
                    {{ $selectedClient->phone }} · {{ $clientComplaints->count() }} réclamation(s)
                @else
                    Retrouvez les clients et identifiez les incidents récurrents.
                @endif
            </p>
        </div>
        @if (isset($selectedClient))
            <a class="button button-outline" href="{{ route('clients.index') }}">← Annuaire</a>
        @endif
    </div>

    <section class="panel table-panel">
        @if (isset($selectedClient))
            <x-ticket-table :rows="$clientComplaints" :showAgent="false" />
        @elseif ($clients->count() > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Téléphone</th>
                            <th>Entreprise / projet</th>
                            <th>Réclamations</th>
                            <th>Dernier contact</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($clients as $client)
                            <tr>
                                <td><strong>{{ $client->name }}</strong></td>
                                <td>{{ $client->phone }}</td>
                                <td>{{ $client->organization ?: '—' }}</td>
                                <td><span class="count-pill">{{ $client->complaints_count }}</span></td>
                                <td>{{ $client->complaints_max_created_at ? \Carbon\Carbon::parse($client->complaints_max_created_at)->format('d/m/Y') : '—' }}</td>
                                <td><a class="text-link" href="{{ route('clients.index', ['id' => $client->id]) }}">Historique →</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-state">
                <span>♙</span>
                <strong>Votre annuaire est encore vide</strong>
                <small>Les clients seront ajoutés automatiquement à la création des tickets.</small>
            </div>
        @endif
    </section>
@endsection
