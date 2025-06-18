<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Création de mot de passe</title>
</head>
<body>
    <p>Bonjour {{ $user->prenom }},</p>

    <p>Bienvenue sur notre plateforme. Cliquez sur le bouton ci-dessous pour définir votre mot de passe :</p>

    <p>
        <a href="{{ $url }}" style="background-color:#1e87f0;color:white;padding:10px 20px;text-decoration:none;border-radius:4px;">
            Créer mon mot de passe
        </a>
    </p>

    <p>Ce lien est personnel et expirera dans un certain délai.</p>

    <p>À très vite,<br>L’équipe</p>
</body>
</html>
