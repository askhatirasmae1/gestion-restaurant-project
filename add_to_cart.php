<?php
// Tell the browser that the server will return JSON
header('Content-Type: application/json');

try {
    // Connexion à la base de données
    $pdo = new PDO('mysql:host=localhost;dbname=gesrestaurant', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Lire les données JSON envoyées par le client
    $data = json_decode(file_get_contents('php://input'), true);

    // Vérifier que toutes les données nécessaires sont présentes
    if (empty($data['id']) || empty($data['name']) || empty($data['price']) || empty($data['image'])) {
        echo json_encode([
            'success' => false,
            'message' => 'Données manquantes.'
        ]);
        exit;
    }

    // Insérer le produit dans la table cart
    $stmt = $pdo->prepare('INSERT INTO cart (product_id, product_name, product_price, product_image) VALUES (?, ?, ?, ?)');
    $stmt->execute([
        $data['id'],
        $data['name'],
        $data['price'],
        $data['image']
    ]);

    // Répondre avec un succès et un message
    echo json_encode([
        'success' => true,
        'message' => 'Plat ajouté au panier avec succès !'
    ]);
} catch (Exception $e) {
    // Répondre avec une erreur propre
    echo json_encode([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ]);
}
?>
