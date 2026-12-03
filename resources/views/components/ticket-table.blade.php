@props(['rows', 'showAgent' => false])

@php
    $statusClass = [
        'En attente' => 'pending',
        'En cours de traitement' => 'processing',
        'Escaladée' => 'escalated',
        'Résolue' => 'resolved',
        'Fermée / Rejetée' => 'closed',
    ];
@endphp

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Ticket</th>
                <th>Sujet / Plaignant</th>
                <th>Catégorie</th>
                <th>Priorité</th>
                <th>Statut</th>
                <th>Créée le</th>
                @if ($showAgent)
                    <th>Agent</th>
                @endif
                <th></th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                @php
                    $badge = $statusClass[$row->status] ?? 'pending';
                @endphp
                <tr>
                    <td>
                        <a class="ticket-link" href="{{ route('complaints.show', $row->id) }}">
                            {{ $row->ticket_number }}
                        </a>
                    </td>
                    <td>
                        <strong>{{ $row->title }}</strong>
                        <small class="cell-sub">{{ $row->client->name ?? '' }}</small>
                    </td>
                    <td>{{ $row->category }}</td>
                    <td>
                        <span class="priority priority-{{ strtolower($row->priority) }}">
                            <i></i>{{ $row->priority }}
                        </span>
                    </td>
                    <td>
                        <span class="status-badge status-{{ $badge }}">
                            {{ $row->status }}
                        </span>
                    </td>
                    <td>{{ $row->created_at->format('d/m/Y · H:i') }}</td>
                    @if ($showAgent)
                        <td>{{ $row->assignee->name ?? 'Non assignée' }}</td>
                    @endif
                    <td>
                        <a class="icon-button" href="{{ route('complaints.show', $row->id) }}" aria-label="Ouvrir le ticket">↗</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ $showAgent ? 8 : 7 }}">
                        <div class="empty-state">
                            <span>☷</span>
                            <strong>Aucune réclamation trouvée</strong>
                            <small>Les nouveaux tickets apparaîtront ici.</small>
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
