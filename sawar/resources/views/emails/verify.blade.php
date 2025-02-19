<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérifiez votre email</title>
</head>
<body>
    <h2>Bienvenue sur notre site !</h2>
    <p>Merci de vous être inscrit. Pour activer votre compte, cliquez sur le lien ci-dessous :</p>
    <a href="{{ url('/verify/' . $token) }}">Vérifier mon email</a>
    <p>Si vous n'avez pas créé de compte, ignorez cet email.</p>
</body>
</html>
