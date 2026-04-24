<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// Connexion à la base de données
$servername = "localhost";
$username = "root"; // À modifier selon votre configuration
$password = ""; // À modifier selon votre configuration
$dbname = "gesrestaurant";

// Création de la connexion
$conn = new mysqli($servername, $username, $password);

// Vérification de la connexion
if ($conn->connect_error) {
    die("La connexion a échoué: " . $conn->connect_error);
}

// Création de la base de données si elle n'existe pas
$sql = "CREATE DATABASE IF NOT EXISTS $dbname";
if ($conn->query($sql) === FALSE) {
    echo "Erreur lors de la création de la base de données: " . $conn->error;
}

// Sélection de la base de données
$conn->select_db($dbname);

// Création de la table clients si elle n'existe pas
$sql = "CREATE TABLE IF NOT EXISTS clients (
    id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prenom VARCHAR(50) NOT NULL,
    nom VARCHAR(50) NOT NULL,
    pays VARCHAR(50) NOT NULL,
    adresse VARCHAR(100) NOT NULL,
    ville VARCHAR(50) NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    email VARCHAR(50) NOT NULL,
    date_commande TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if ($conn->query($sql) === FALSE) {
    echo "Erreur lors de la création de la table: " . $conn->error;
}

// Traitement du formulaire
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Récupération des données du formulaire avec validation
    $prenom = htmlspecialchars($_POST['firstname']);
    $nom = htmlspecialchars($_POST['lastname']);
    $pays = htmlspecialchars($_POST['country']);
    $adresse = htmlspecialchars($_POST['streetaddress']);
    $ville = htmlspecialchars($_POST['towncity']);
    $telephone = htmlspecialchars($_POST['phone']);
    $email = htmlspecialchars($_POST['email']);
    
    // Préparation de la requête SQL pour éviter les injections SQL
    $stmt = $conn->prepare("INSERT INTO clients (prenom, nom, pays, adresse, ville, telephone, email) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $prenom, $nom, $pays, $adresse, $ville, $telephone, $email);
    
    // Exécution de la requête
    if ($stmt->execute()) {
        // Réponse JSON en cas de succès
        echo json_encode(['success' => true]);
    } else {
        // Réponse JSON en cas d'erreur
        echo json_encode(['success' => false, 'message' => $stmt->error]);
    }
    
    // Fermeture de la requête préparée
    $stmt->close();
} else {
    // Réponse JSON si quelqu'un accède directement à cette page sans passer par le formulaire
    echo json_encode(['success' => false, 'message' => 'Accès direct non autorisé.']);
}

// Fermeture de la connexion
$conn->close();
?>