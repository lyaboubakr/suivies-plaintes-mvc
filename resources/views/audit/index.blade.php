@extends('layouts.app')

@section('title', 'Journal d’audit')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">TRAÇABILITÉ</span>
            <h1>Journal d’audit</h1>
            <p>Historique horodaté des actions sur les tickets et les comptes.</p>
        </div>
    </div>

    <section class="panel table-panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Date & heure</th>
                        <th>Utilisateur</th>
                        <th>Action</th>
                        <th>Ticket</th>
                        <th>Détails</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($auditRows as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('d/m/Y · H:i:s') }}</td>
                            <td>{{ $entry->user->name ?? 'Système' }}</td>
                            <td><strong>{{ $entry->action }}</strong></td>
                            <td>
                                @if ($entry->complaint)
                                    <a class="ticket-link" href="{{ route('complaints.show', $entry->complaint_id) }}">{{ $entry->complaint->ticket_number }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $entry->details }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endsection
