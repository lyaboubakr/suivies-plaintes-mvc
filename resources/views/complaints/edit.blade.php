@extends('layouts.app')

@section('title', 'Modifier le ticket')

@section('content')
    @php
        $categories = ['Technique', 'Facturation', 'Qualité de service', 'Livraison', 'Autre'];
        $priorityValues = ['Basse', 'Moyenne', 'Haute', 'Critique'];
    @endphp

    <div class="page-heading">
        <div>
            <span class="eyebrow">MODIFICATION · {{ $complaint->ticket_number }}</span>
            <h1>Modifier la réclamation</h1>
            <p>Client concerné : <strong>{{ $complaint->client->name ?? '' }}</strong> ({{ $complaint->client->phone ?? '' }})</p>
        </div>
        <a class="button button-outline" href="{{ route('complaints.show', $complaint->id) }}">← Retour au ticket</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
    @endif

    <form class="panel form-panel" method="post" action="{{ route('complaints.update', $complaint->id) }}">
        @csrf
        @method('PUT')

        <div class="form-section">
            <h2>Détails de la réclamation</h2>
            <p>Toute modification sera enregistrée dans le journal d'audit.</p>
            <div class="form-grid">
                <div class="field field-wide">
                    <label for="title">Sujet <em>*</em></label>
                    <input id="title" name="title" value="{{ old('title', $complaint->title) }}" required maxlength="180">
                </div>

                <div class="field">
                    <label for="category">Catégorie <em>*</em></label>
                    <select id="category" name="category" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category }}" {{ old('category', $complaint->category) === $category ? 'selected' : '' }}>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="priority">Niveau d’urgence <em>*</em></label>
                    <select id="priority" name="priority" required>
                        @foreach ($priorityValues as $priority)
                            <option value="{{ $priority }}" {{ old('priority', $complaint->priority) === $priority ? 'selected' : '' }}>{{ $priority }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field field-wide">
                    <label for="description">Description <em>*</em></label>
                    <textarea id="description" name="description" rows="6" required maxlength="10000">{{ old('description', $complaint->description) }}</textarea>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <a class="button button-quiet" href="{{ route('complaints.show', $complaint->id) }}">Annuler</a>
            <button type="submit" class="button button-primary">💾 Enregistrer les modifications</button>
        </div>
    </form>
@endsection
