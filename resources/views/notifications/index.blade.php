@extends('layouts.app')

@section('title', 'Notifications & SLA')

@section('content')
    <div class="page-heading">
        <div>
            <span class="eyebrow">DÉLAIS DE SERVICE</span>
            <h1>Notifications & alertes SLA</h1>
            <p>Les réclamations en attente, en cours ou escaladées de priorité haute ou critique sont signalées ici.</p>
        </div>
    </div>

    <section class="panel notification-list">
        @if ($overdue->count() > 0)
            @foreach ($overdue as $alert)
                <a class="notification-item" href="{{ route('complaints.show', $alert->id) }}">
                    <span class="notification-icon {{ $alert->priority === 'Critique' ? 'notification-critical' : '' }}">!</span>
                    <span class="notification-copy">
                        <strong>{{ $alert->ticket_number }} · {{ $alert->title }}</strong>
                        <small>{{ $alert->client->name ?? '' }} · Créée le {{ $alert->created_at->format('d/m/Y à H:i') }}</small>
                    </span>
                    <span class="priority priority-{{ strtolower($alert->priority) }}"><i></i>{{ $alert->priority }}</span>
                    <span class="status-badge status-pending">{{ $alert->status }}</span>
                    <b>→</b>
                </a>
            @endforeach
        @else
            <div class="empty-state">
                <span>✓</span>
                <strong>Tout est à jour</strong>
                <small>Aucune réclamation de priorité haute ou critique n’est en attente.</small>
            </div>
        @endif
    </section>
@endsection
