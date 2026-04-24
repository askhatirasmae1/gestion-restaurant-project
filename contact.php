<?php
// Connexion à la base de données
$host = "localhost";
$user = "root";
$password = "";  
$dbname = "gesrestaurant";

$conn = new mysqli($host, $user, $password, $dbname);

// Vérification de la connexion
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // Sécurisation des données
    $name = htmlspecialchars(trim($_POST["name"]));
    $email = htmlspecialchars(trim($_POST["email"]));
    $subject = htmlspecialchars(trim($_POST["subject"]));
    $message = htmlspecialchars(trim($_POST["message"]));

    // Validation basique
    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        echo "Erreur : Tous les champs sont obligatoires.";
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "Erreur : Adresse email invalide.";
        exit;
    }

    // Requête préparée pour éviter les injections SQL
    $stmt = $conn->prepare("INSERT INTO messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $subject, $message);

    if ($stmt->execute()) {
        echo "Merci $name, votre message a été envoyé avec succès.";
    } else {
        echo "Erreur lors de l'enregistrement : " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Erreur : méthode non autorisée.";
}

$conn->close();
?>
