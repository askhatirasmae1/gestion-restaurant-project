<?php
$host = "localhost";
$user = "root";
$password = "";
$dbname = "gesrestaurant";

$conn = new mysqli($host, $user, $password, $dbname);

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = htmlspecialchars(trim($_POST["first_name"]));
    $last_name = htmlspecialchars(trim($_POST["last_name"]));
    $date = htmlspecialchars(trim($_POST["date"]));
    $time = htmlspecialchars(trim($_POST["time"]));
    $phone = htmlspecialchars(trim($_POST["phone"]));
    $guests = intval($_POST["guests"]);
    $message = htmlspecialchars(trim($_POST["message"]));

    if (empty($first_name) || empty($last_name) || empty($date) || empty($time) || empty($phone) || $guests <= 0) {
        echo "Erreur : Tous les champs sont obligatoires.";
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO reservations (first_name, last_name, date_reservation, time_reservation, phone, guests, message) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssis", $first_name, $last_name, $date, $time, $phone, $guests, $message);

    if ($stmt->execute()) {
        echo "Merci $first_name, votre réservation a été enregistrée avec succès.";
    } else {
        echo "Erreur lors de l'enregistrement : " . $stmt->error;
    }

    $stmt->close();
} else {
    echo "Erreur : méthode non autorisée.";
}

$conn->close();
?>
