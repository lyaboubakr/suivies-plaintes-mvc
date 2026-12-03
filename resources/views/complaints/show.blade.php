@extends('layouts.app')

@section('title', 'Détail du ticket')

@section('content')
    @php
        $user = auth()->user();
        $isAdmin = ($user->role === 'super_admin');
        $isRequester = ($user->role === 'requester');
        $statusValues = ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'];
        $statusClass = [
            'En attente' => 'pending',
            'En cours de traitement' => 'processing',
            'Escaladée' => 'escalated',
            'Résolue' => 'resolved',
            'Fermée / Rejetée' => 'closed',
        ];
        $badge = $statusClass[$complaint->status] ?? 'pending';
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">TICKET · {{ $complaint->ticket_number }}</span>
            <h1>{{ $complaint->title }}</h1>
            <p>Créé le {{ $complaint->created_at->format('d/m/Y à H:i') }} par {{ $complaint->creator->name ?? 'Système' }}</p>
        </div>
        <a class="button button-outline" href="{{ route('complaints.index') }}">← Toutes les réclamations</a>
    </div>

    <div class="detail-grid">
        <div class="detail-main">
            <!-- Description -->
            <section class="panel detail-card">
                <div class="detail-status-row">
                    <span class="status-badge status-{{ $badge }}">{{ $complaint->status }}</span>
                    <span class="priority priority-{{ strtolower($complaint->priority) }}"><i></i>{{ $complaint->priority }} priorité</span>
                </div>
                <h2>Description du problème</h2>
                <p class="preserve-lines">{{ $complaint->description }}</p>

                @if ($complaint->closed_reason)
                    @unless ($isRequester)
                    <div class="closure-reason">
                        <strong>Motif de clôture / rejet</strong>
                        <p>{{ $complaint->closed_reason }}</p>
                    </div>
                    @endunless
                @endif
            </section>

            <!-- Notes internes -->
            @unless ($isRequester)
            <section class="panel detail-card">
                <div class="panel-heading">
                    <div><h2>Notes de suivi</h2><p>Commentaires internes visibles uniquement par l’équipe.</p></div>
                </div>
                <form class="note-form" method="post" action="{{ route('complaints.addNote', $complaint->id) }}">
                    @csrf
                    <textarea name="note" rows="3" maxlength="5000" required placeholder="Ajouter une note ou une action réalisée…"></textarea>
                    <button type="submit" class="button button-primary button-compact">Ajouter une note</button>
                </form>

                @if ($complaint->notes->count() > 0)
                    <div class="note-list">
                        @foreach ($complaint->notes as $note)
                            <article class="note-item">
                                <span class="avatar avatar-small">{{ strtoupper(substr($note->user->name ?? 'U', 0, 1)) }}</span>
                                <div>
                                    <div class="note-meta">
                                        <strong>{{ $note->user->name ?? 'Utilisateur' }}</strong>
                                        <time>{{ $note->created_at->format('d/m/Y · H:i') }}</time>
                                    </div>
                                    <p class="preserve-lines">{{ $note->note }}</p>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="muted empty-inline">Aucune note pour le moment.</p>
                @endif
            </section>
            @endunless

            <!-- Historique d'audit -->
            @unless ($isRequester)
            <section class="panel detail-card">
                <div class="panel-heading">
                    <div><h2>Historique du ticket</h2><p>Actions horodatées et commentaires internes.</p></div>
                </div>
                <div class="timeline">
                    @foreach ($complaint->logs as $entry)
                        <div class="timeline-item">
                            <span class="timeline-dot"></span>
                            <div>
                                <strong>{{ $entry->action }}</strong>
                                <p>{{ $entry->details }}</p>
                                <small>{{ $entry->user->name ?? 'Système' }} · {{ $entry->created_at->format('d/m/Y · H:i') }}</small>
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
            @endunless
        </div>

        <!-- Colonne latérale -->
        <aside class="detail-side">
            <section class="panel detail-card">
                <h2>Informations client</h2>
                <a class="client-name-link" href="{{ route('clients.index', ['id' => $complaint->client_id]) }}">
                    {{ $complaint->client->name ?? '' }} ↗
                </a>
                <p class="side-info">{{ $complaint->client->phone ?? '' }}</p>
                @if (!empty($complaint->client->email))
                    <p class="side-info">{{ $complaint->client->email }}</p>
                @endif
                @if (!empty($complaint->client->organization))
                    <p class="side-info">{{ $complaint->client->organization }}</p>
                @endif
                <hr>
                <div class="side-label">Catégorie</div>
                <strong>{{ $complaint->category }}</strong>
                @unless ($isRequester)
                    <div class="side-label spaced">Agent responsable</div>
                    <strong>{{ $complaint->assignee->name ?? 'Non assignée' }}</strong>
                @endunless
            </section>

            @if (!$isRequester && ($isAdmin || $complaint->assigned_to === null || $complaint->assigned_to === $user->id))
                <section class="panel detail-card">
                    <h2>Mettre à jour</h2>
                    <form method="post" action="{{ route('complaints.updateStatus', $complaint->id) }}" class="form-stack compact-stack">
                        @csrf
                        <label for="new_status">Statut</label>
                        <select id="new_status" name="status">
                            @foreach ($statusValues as $status)
                                <option value="{{ $status }}" {{ $complaint->status === $status ? 'selected' : '' }}>{{ $status }}</option>
                            @endforeach
                        </select>

                        <label for="closed_reason">Motif de fermeture / rejet</label>
                        <textarea id="closed_reason" name="closed_reason" rows="3" maxlength="2000" placeholder="Obligatoire pour fermer ou rejeter">{{ $complaint->closed_reason }}</textarea>

                        <button type="submit" class="button button-primary button-full">Enregistrer le statut</button>
                    </form>

                    @if ($isAdmin)
                        <form method="post" action="{{ route('complaints.assign', $complaint->id) }}" class="assign-form">
                            @csrf
                            <label for="assigned_to_detail">Réassigner</label>
                            <select id="assigned_to_detail" name="assigned_to">
                                <option value="">Aucun agent</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" {{ $complaint->assigned_to === $agent->id ? 'selected' : '' }}>{{ $agent->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="button button-outline button-full">Mettre à jour l’assignation</button>
                        </form>
                    @endif
                </section>
            @endif
        </aside>
    </div>
@endsection
