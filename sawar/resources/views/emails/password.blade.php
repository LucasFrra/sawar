<!DOCTYPE html>
<html>
<head>
    <title>Réinitialisation de Mot de Passe</title>
</head>
<body style="font-family: Arial, sans-serif; text-align: center; padding: 20px;">
<div class="container">
    <h1>Réinitialisation de votre mot de passe</h1>
    <p>Bonjour,</p>
    <p>Nous avons reçu une demande de réinitialisation de mot de passe pour votre compte. Cliquez sur le lien ci-dessous pour réinitialiser votre mot de passe :</p>
    <p>
        <a href="{{ $data['url'] }}" class="btn btn-primary">Réinitialiser le mot de passe</a>
    </p>
    <p>Si vous n'avez pas demandé de réinitialisation de mot de passe, veuillez ignorer cet email.</p>
    <p>Merci,<br>Votre équipe de support</p>
</div>
</body>
</html>
