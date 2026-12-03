<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion | Jokalante Réclamations</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/app.css') }}">
</head>
<body class="login-page">
    <main class="login-layout">
        <section class="login-brand">
            <a class="brand brand-light" href="{{ route('login') }}">
                <img src="{{ asset('assets/jokalante-logo-v2.png') }}" alt="Jokalante" width="43" height="34">
                <span>Jokalante Réclamation</span>
            </a>
            <div class="login-intro">
                <span class="eyebrow">ESPACE DE TRAVAIL</span>
                <h1>Chaque réclamation mérite une réponse.</h1>
                <p>Un suivi clair, humain et efficace pour transformer chaque retour en une meilleure expérience.</p>
            </div>
            <div class="login-art" aria-hidden="true">
                <div class="art-card"><span class="art-dot"></span><span class="art-line wide"></span><span class="art-line"></span><span class="art-tag">Résolue</span></div>
                <div class="art-card art-card-small"><span class="art-check">✓</span><strong>Suivi transparent</strong><small>Votre équipe, en rythme</small></div>
            </div>
            <small class="login-foot">Jokalante · Service client</small>
        </section>
        <section class="login-panel">
            <div class="login-form-wrap">
                <span class="eyebrow">BON RETOUR</span>
                <h2>Connectez-vous</h2>
                <p class="muted">Accédez à votre espace de traitement des réclamations.</p>
                
                @if ($errors->any())
                    <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
                @endif

                <form method="post" action="{{ route('login.post') }}" class="form-stack">
                    @csrf
                    <label for="email">Adresse e-mail</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus maxlength="190" placeholder="nom@entreprise.sn">
                    
                    <label for="password">Mot de passe</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required maxlength="255" placeholder="Saisissez votre mot de passe">
                    
                    <label class="checkbox-row">
                        <input type="checkbox" name="remember_me" value="1">
                        <span>Se souvenir de moi pendant 30 jours</span>
                    </label>
                    
                    <button class="button button-primary button-full" type="submit">Se connecter <span aria-hidden="true">→</span></button>
                </form>
                <p class="login-note">Votre compte est créé par un Super Admin. Aucune inscription publique n'est autorisée.</p>
            </div>
        </section>
    </main>
</body>
</html>
