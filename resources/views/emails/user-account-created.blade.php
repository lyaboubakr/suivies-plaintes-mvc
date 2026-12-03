<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Votre compte Jokalante est créé</title>
</head>
<body>
    <h1>Bienvenue sur Jokalante, {{ $userName }} !</h1>
    <p>Votre compte {{ $roleLabel }} a été créé.</p>
    <p>Vous pouvez vous connecter à votre espace avec l’adresse e-mail communiquée à votre administrateur.</p>
    <p><a href="{{ $loginUrl }}">Accéder à Jokalante</a></p>
    <p>Pour obtenir votre mot de passe provisoire ou en cas de difficulté, contactez votre administrateur.</p>
    <p>Jokalante · Service client</p>
</body>
</html>
