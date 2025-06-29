<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de votre compte</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 20px;">
<h2>Bienvenue sur notre plateforme !</h2>
<p>Merci de vous être inscrit. Voici votre code de validation :</p>

<h1 style="color: #4CAF50;">{{ $data['code'] }}</h1>

<p>Entrez ce code sur la page de validation pour activer votre compte.</p>

<p>
    <a href="{{ $data['validationLink'] }}" style="display: inline-block; margin: 10px 0; padding: 10px 20px; background-color: #4CAF50; color: white; text-decoration: none; border-radius: 5px;">
        Aller à la page de validation
    </a>
</p>

<p>Ensuite vous avez besoin de faire une demande de réinitialition de mot de passe</p>

<p>Si vous n'avez pas demandé cette inscription, ignorez cet email.</p>

<p>Merci,</p>
<p><strong>L'équipe Sawar</strong></p>
</body>
</html>
