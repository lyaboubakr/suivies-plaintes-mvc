@extends('layouts.app')

@section('title', 'Catégories & urgences')

@section('content')
    @php
        $categoriesDesc = [
            'Technique' => 'Incident applicatif, accès, intégration ou fonctionnement.',
            'Facturation' => 'Paiement, facture, tarif ou question de compte.',
            'Qualité de service' => 'Accueil, accompagnement ou qualité de la réponse.',
            'Livraison' => 'Retard, suivi, réception ou problème logistique.',
            'Autre' => 'Demande ne correspondant pas aux catégories ci-dessus.'
        ];
        $prioritiesDesc = [
            'Basse' => 'Demande informative, sans impact opérationnel.',
            'Moyenne' => 'Gêne limitée, traitement dans le délai habituel.',
            'Haute' => 'Impact notable nécessitant une prise en charge rapide.',
            'Critique' => 'Service bloqué ou impact important : traiter en priorité.'
        ];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">CLASSIFICATION</span>
            <h1>Catégories & niveaux d’urgence</h1>
            <p>Une classification cohérente facilite le triage et le suivi.</p>
        </div>
    </div>

    <div class="category-grid">
        @foreach ($categoriesDesc as $category => $description)
            <article class="panel category-card">
                <span class="category-mark">{{ mb_substr($category, 0, 1, 'UTF-8') }}</span>
                <div>
                    <h2>{{ $category }}</h2>
                    <p>{{ $description }}</p>
                </div>
            </article>
        @endforeach
    </div>

    <section class="panel priority-guide">
        <div class="panel-heading">
            <div>
                <h2>Guide de priorité</h2>
                <p>Les tickets critiques en attente déclenchent immédiatement une alerte SLA.</p>
            </div>
        </div>
        <div class="priority-guide-grid">
            @foreach ($prioritiesDesc as $priority => $description)
                <div>
                    <span class="priority priority-{{ strtolower($priority) }}"><i></i>{{ $priority }}</span>
                    <p>{{ $description }}</p>
                </div>
            @endforeach
        </div>
    </section>
@endsection
