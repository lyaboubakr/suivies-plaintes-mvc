@extends('layouts.app')

@section('title', 'Vue d’ensemble')

@push('head-scripts')
    <script src="{{ asset('assets/chart.umd.min.js') }}" defer></script>
@endpush

@section('content')
    @php
        $statusValues = ['En attente', 'En cours de traitement', 'Escaladée', 'Résolue', 'Fermée / Rejetée'];
        $statusClass = [
            'En attente' => 'pending',
            'En cours de traitement' => 'processing',
            'Escaladée' => 'escalated',
            'Résolue' => 'resolved',
            'Fermée / Rejetée' => 'closed',
        ];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">VOTRE ACTIVITÉ</span>
            <h1>Bonjour {{ explode(' ', auth()->user()->name)[0] }} <span class="wave">✦</span></h1>
            <p>{{ $isRequester ? 'Suivez l’avancement des réclamations que vous avez créées.' : 'Voici le suivi de vos réclamations et des priorités du moment.' }}</p>
        </div>
        <a class="button button-primary" href="{{ route('complaints.create') }}"><span>＋</span> Nouvelle réclamation</a>
    </div>

    @if (!empty($overdueCount))
        <a href="{{ route('notifications') }}" class="sla-banner">
            <span class="sla-symbol">!</span>
            <span>
                <strong>{{ $overdueCount }} alerte{{ $overdueCount > 1 ? 's' : '' }} SLA à traiter</strong>
                <small>Des réclamations critiques ou en attente ont besoin de votre attention.</small>
            </span>
            <b>Voir les alertes →</b>
        </a>
    @endif

    <div class="kpi-grid">
        <article class="kpi-card">
            <div class="kpi-top"><span>Total des réclamations</span><span class="kpi-icon kpi-teal">▤</span></div>
            <strong class="kpi-value">{{ number_format($dashboardData['total'], 0, ',', ' ') }}</strong>
            <small>Sur la période sélectionnée</small>
        </article>
        <article class="kpi-card">
            <div class="kpi-top"><span>Taux de résolution</span><span class="kpi-icon kpi-green">✓</span></div>
            <strong class="kpi-value">{{ $dashboardData['resolutionRate'] }}<small>%</small></strong>
            <small>Tickets résolus sur la période</small>
        </article>
        <article class="kpi-card">
            <div class="kpi-top"><span>Temps moyen de traitement</span><span class="kpi-icon kpi-blue">◷</span></div>
            <strong class="kpi-value">
                {{ $dashboardData['averageHours'] === null ? '—' : $dashboardData['averageHours'] }}
                <small>{{ $dashboardData['averageHours'] === null ? '' : ' h' }}</small>
            </strong>
            <small>Du dépôt à la résolution</small>
        </article>
        <article class="kpi-card">
            <div class="kpi-top"><span>Urgentes en attente</span><span class="kpi-icon kpi-orange">⚑</span></div>
            <strong class="kpi-value">{{ $dashboardData['urgent'] }}</strong>
            <small>Priorité haute ou critique</small>
        </article>
    </div>

    <div class="dashboard-grid">
        <section class="panel chart-panel">
            <div class="panel-heading">
                <div><h2>Volume des réclamations</h2><p>Suivez l’évolution des tickets reçus.</p></div>
                <div class="period-tabs">
                    @foreach (['daily' => 'Jour', 'weekly' => 'Semaine', 'monthly' => 'Mois'] as $key => $label)
                        <a class="{{ $dashboardData['period'] === $key ? 'selected' : '' }}" href="{{ route('dashboard', ['period' => $key]) }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            <div class="chart-container">
                <canvas id="trendChart" aria-label="Évolution du volume des réclamations"></canvas>
            </div>
        </section>

        <section class="panel chart-panel">
            <div class="panel-heading">
                <div><h2>Répartition par statut</h2><p>État actuel des tickets de la période.</p></div>
            </div>
            <div class="donut-wrap">
                <div class="donut-chart">
                    <canvas id="statusChart" aria-label="Répartition des réclamations par statut"></canvas>
                </div>
                <div class="chart-legend">
                    @foreach ($statusValues as $status)
                        <div>
                            <i class="legend-{{ $statusClass[$status] }}"></i>
                            <span>{{ $status }}</span>
                            <strong>{{ (int)$dashboardData['statuses'][$status] }}</strong>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>

        @if ($isAdmin)
            <section class="panel chart-panel performance-panel">
                <div class="panel-heading">
                    <div><h2>Performance par agent</h2><p>Tickets résolus par membre de l’équipe.</p></div>
                    <a class="text-link" href="{{ route('users.index') }}">Gérer l’équipe →</a>
                </div>
                <div class="chart-container performance-chart">
                    <canvas id="performanceChart" aria-label="Performance par agent"></canvas>
                </div>
            </section>
        @endif
    </div>

    <section class="panel recent-panel">
        <div class="panel-heading">
            <div><h2>Réclamations récentes</h2><p>Les derniers tickets créés ou mis à jour.</p></div>
            <a class="text-link" href="{{ route('complaints.index') }}">Toutes les réclamations →</a>
        </div>
        <x-ticket-table :rows="$recentComplaints" :showAgent="$isAdmin" />
    </section>
@endsection

@push('body-scripts')
    <script>
        window.jrDashboard = @json($dashboardData);
    </script>
@endpush
