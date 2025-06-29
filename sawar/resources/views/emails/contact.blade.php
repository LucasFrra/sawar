<!DOCTYPE html>
<html>
<head>
    <title>Contact Mail</title>
</head>
<body style="font-family: Arial, sans-serif; padding: 20px;">
    <div class="container">
        <h1>Nouveau message de contact</h1>
        <p><strong>Nom:</strong> {{ $data['nom'] }}</p>
        <p><strong>Prénom:</strong> {{ $data['prenom'] }}</p>
        <p><strong>Email:</strong> {{ $data['email'] }}</p>
        <p><strong>Société:</strong> {{ $data['societe'] }}</p>
        <p><strong>Message:</strong> {{ $data['message'] }}</p>
    </div>
</body>
</html>
