<?php
// config.php - Configuration de la base de données
$servername = "localhost";
$username = "root"; // Utilisez votre nom d'utilisateur MySQL
$password = ""; // Utilisez votre mot de passe MySQL
$dbname = "gesrestaurant";

// Établir la connexion à la base de données
try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    // Configurer PDO pour qu'il lance des exceptions en cas d'erreur
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Optionnel: Décommenter pour vérifier la connexion
    // echo "<div style='background-color: green; color: white; padding: 10px;'>Connexion à la base de données réussie!</div>";
} catch(PDOException $e) {
    die("<div style='background-color: red; color: white; padding: 10px;'>Erreur de connexion: " . $e->getMessage() . "</div>");
}

// Fonction pour sécuriser les entrées
function secure_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

// Vérification si l'utilisateur est connecté
session_start();
$logged_in = isset($_SESSION['user_id']);
$user_role = $logged_in ? $_SESSION['user_role'] : '';

// Traitement du formulaire de connexion
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = secure_input($_POST['email']);
    $password = secure_input($_POST['password']);
    
    try {
        $stmt = $conn->prepare("SELECT id, email, password, role FROM users WHERE email = :email");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        
        if ($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Vérifier le mot de passe (utilisation de password_verify dans un vrai système)
            if ($password == $user['password']) { // À remplacer par password_verify dans un système réel
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $logged_in = true;
                $user_role = $user['role'];
                
                // Rediriger pour éviter la double soumission
                header("Location: ".$_SERVER['PHP_SELF']);
                exit();
            } else {
                $login_error = "Mot de passe incorrect";
            }
        } else {
            $login_error = "Utilisateur non trouvé";
        }
    } catch(PDOException $e) {
        $login_error = "Erreur de connexion: " . $e->getMessage();
    }
}

// Traitement du formulaire de demande de changement d'horaires
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_request'])) {
    if ($logged_in) {
        $request_date = secure_input($_POST['request_date']);
        $request_type = secure_input($_POST['request_type']);
        $request_role = secure_input($_POST['request_role']);
        $user_id = $_SESSION['user_id'];
        
        try {
            // Log pour débogage
            error_log("Données reçues: Date=$request_date, Type=$request_type, Role=$request_role, User ID=$user_id");
            
            $stmt = $conn->prepare("INSERT INTO schedule_requests (user_id, request_date, request_type, role) VALUES (:user_id, :request_date, :request_type, :role)");
            $stmt->bindParam(':user_id', $user_id);
            $stmt->bindParam(':request_date', $request_date);
            $stmt->bindParam(':request_type', $request_type);
            $stmt->bindParam(':role', $request_role);
            
            if ($stmt->execute()) {
                $request_success = "Demande enregistrée avec succès!";
            } else {
                $request_error = "Erreur lors de l'enregistrement de la demande.";
                error_log("Erreur SQL: " . implode(', ', $stmt->errorInfo()));
            }
        } catch(PDOException $e) {
            $request_error = "Erreur: " . $e->getMessage();
            error_log("PDO Exception: " . $e->getMessage());
        }
    } else {
        $request_error = "Vous devez être connecté pour soumettre une demande.";
    }
}

// Déconnexion
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Récupération des plannings
function getSchedules($conn) {
    try {
        $stmt = $conn->query("SELECT date, shift, staff_name FROM schedules ORDER BY date");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération des plannings: " . $e->getMessage());
        return [];
    }
}

// Récupération des annonces
function getAnnouncements($conn) {
    try {
        $stmt = $conn->query("SELECT title, details, date_posted FROM announcements ORDER BY date_posted DESC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération des annonces: " . $e->getMessage());
        return [];
    }
}

// Récupération des demandes de l'utilisateur
function getUserRequests($conn, $user_id) {
    try {
        $stmt = $conn->prepare("SELECT request_date, request_type, role, status FROM schedule_requests WHERE user_id = :user_id ORDER BY request_date");
        $stmt->bindParam(':user_id', $user_id);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch(PDOException $e) {
        error_log("Erreur lors de la récupération des demandes: " . $e->getMessage());
        return [];
    }
}

// Récupérer les données si l'utilisateur est connecté
$schedules = [];
$announcements = [];
$user_requests = [];

if ($logged_in) {
    $schedules = getSchedules($conn);
    $announcements = getAnnouncements($conn);
    $user_requests = getUserRequests($conn, $_SESSION['user_id']);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Équipe Restaurant</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background-color: #000000;
            color: #FFFFFF;
            font-family: Arial, sans-serif;
        }
        .sidebar {
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            width: 250px;
            background-color: #c27434;
            color: white;
            padding-top: 20px;
        }
        .sidebar h4 {
            text-align: center;
            margin-bottom: 20px;
            font-size: 1.5rem;
        }
        .sidebar a {
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            display: block;
            font-size: 1.1rem;
        }
        .sidebar a:hover {
            background-color: #5C3317;
        }
        .content {
            margin-left: 250px;
            padding: 20px;
        }
        .card {
            background-color: #c27434;
            color: white;
            border: none;
            margin-bottom: 20px;
        }
        .card-header {
            background-color: #5C3317;
            color: white;
        }
        .btn-primary {
            background-color: #5C3317;
            border: none;
        }
        .btn-primary:hover {
            background-color: #8B4513;
        }
        input, select {
            background-color: #f8f9fa;
            color: #212529;
            border: 1px solid #8B4513;
        }
        input:focus, select:focus {
            outline: none;
            box-shadow: 0 0 5px #A0522D;
        }
        table {
            color: white;
        }
        .alert {
            background-color: #5C3317;
            color: white;
        }
        .alert-success {
            background-color: #28a745;
        }
        .alert-danger {
            background-color: #dc3545;
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar position-fixed p-4" style="width: 250px;">
        <h4 class="text-center border-bottom pb-3">Tableau de bord</h4>
        <?php if (!$logged_in): ?>
            <a href="#loginSection" class="d-block py-2 px-3 mt-2">Connexion</a>
        <?php else: ?>
            <a href="#scheduleSection" class="d-block py-2 px-3 mt-2">Consultation des plannings</a>
            <a href="#announcementSection" class="d-block py-2 px-3 mt-2">Consultation des annonces</a>
            <a href="#requestSection" class="d-block py-2 px-3 mt-2">Demandes de changement d'horaires</a>
            <a href="?logout=1" class="d-block py-2 px-3 mt-4 border-top pt-3">Déconnexion</a>
        <?php endif; ?>
    </div>

    <div class="content">
        <h1 class="text-center mb-4">Espace Équipe Restaurant</h1>

        <?php if (!$logged_in): ?>
            <!-- Connexion -->
            <div class="card" id="loginSection">
                <div class="card-header">Connexion</div>
                <div class="card-body">
                    <?php if (isset($login_error)): ?>
                        <div class="alert alert-danger"><?php echo $login_error; ?></div>
                    <?php endif; ?>
                    <form id="loginForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" name="email" placeholder="Entrez votre email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Mot de passe</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="Entrez votre mot de passe" required>
                        </div>
                        <button type="submit" name="login" class="btn btn-primary">Se connecter</button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Consultation des plannings -->
            <div class="card" id="scheduleSection">
                <div class="card-header">Plannings</div>
                <div class="card-body">
                    <h5>Consultation des plannings</h5>
                    <?php if (empty($schedules)): ?>
                        <p>Aucun planning disponible pour le moment.</p>
                    <?php else: ?>
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Équipe</th>
                                    <th>Personnel</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($schedules as $schedule): ?>
                                <tr>
                                    <td><?php echo $schedule['date']; ?></td>
                                    <td><?php echo $schedule['shift']; ?></td>
                                    <td><?php echo $schedule['staff_name']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Consultation des annonces -->
            <div class="card" id="announcementSection">
                <div class="card-header">Annonces</div>
                <div class="card-body">
                    <h5>Consultation des annonces</h5>
                    <?php if (empty($announcements)): ?>
                        <p>Aucune annonce pour le moment.</p>
                    <?php else: ?>
                        <?php foreach ($announcements as $announcement): ?>
                        <div class="alert">
                            <strong><?php echo $announcement['title']; ?>:</strong> 
                            <?php echo $announcement['details']; ?>
                            <small class="d-block mt-1">Posté le: <?php echo $announcement['date_posted']; ?></small>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Demandes de changement d'horaires -->
            <div class="card" id="requestSection">
                <div class="card-header">Demandes de changement d'horaires</div>
                <div class="card-body">
                    <h5>Formulaire de demande de changement d'horaires</h5>
                    <?php if (isset($request_success)): ?>
                        <div class="alert alert-success"><?php echo $request_success; ?></div>
                    <?php endif; ?>
                    <?php if (isset($request_error)): ?>
                        <div class="alert alert-danger"><?php echo $request_error; ?></div>
                    <?php endif; ?>
                    <form id="requestForm" method="post" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>#requestSection">
                        <div class="mb-3">
                            <label for="request_date" class="form-label">Date</label>
                            <input type="date" class="form-control" id="request_date" name="request_date" required>
                        </div>
                        <div class="mb-3">
                            <label for="request_type" class="form-label">Type de demande</label>
                            <select id="request_type" name="request_type" class="form-control">
                                <option value="Changement d'heure">Changement d'heure</option>
                                <option value="Jour de repos">Jour de repos</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="request_role" class="form-label">Rôle</label>
                            <select id="request_role" name="request_role" class="form-control">
                                <option value="Serveur">Serveur</option>
                                <option value="Cuisinier">Cuisinier</option>
                            </select>
                        </div>
                        <button type="submit" name="submit_request" class="btn btn-primary">Envoyer la demande</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>