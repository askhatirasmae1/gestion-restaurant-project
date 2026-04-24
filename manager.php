<?php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "gesrestaurant";

try {
    $conn = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Erreur de connexion: " . $e->getMessage());
}

function secure_input($data) {
    return htmlspecialchars(stripslashes(trim($data)));
}

session_start();
$logged_in = isset($_SESSION['user_id']);
$user_role = $logged_in ? $_SESSION['user_role'] : '';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['login'])) {
    $email = secure_input($_POST['email']);
    $password = secure_input($_POST['password']);
    $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email");
    $stmt->bindParam(':email', $email);
    $stmt->execute();
    if ($stmt->rowCount() == 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($password == $user['password']) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_role'] = $user['role'];
            header("Location: ".$_SERVER['PHP_SELF']);
            exit();
        } else {
            $login_error = "Mot de passe incorrect";
        }
    } else {
        $login_error = "Utilisateur non trouvé";
    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_schedule'])) {
    $stmt = $conn->prepare("INSERT INTO schedules (date, shift, staff_name) VALUES (:date, :shift, :staff)");
    $stmt->execute([
        ':date' => $_POST['schedule_date'],
        ':shift' => $_POST['schedule_shift'],
        ':staff' => $_POST['schedule_staff']
    ]);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['submit_announcement'])) {
    $stmt = $conn->prepare("INSERT INTO announcements (title, details, date_posted) VALUES (:title, :details, NOW())");
    $stmt->execute([
        ':title' => $_POST['announcement_title'],
        ':details' => $_POST['announcement_details']
    ]);
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_request_status'])) {
    if ($_POST['status'] == 'rejected') {
        $stmt = $conn->prepare("DELETE FROM schedule_requests WHERE id = :id");
        $stmt->execute([':id' => $_POST['request_id']]);
    } else {
        $stmt = $conn->prepare("UPDATE schedule_requests SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $_POST['status'], ':id' => $_POST['request_id']]);
    }
}

if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

function getSchedules($conn) {
    return $conn->query("SELECT * FROM schedules ORDER BY date")->fetchAll(PDO::FETCH_ASSOC);
}
function getAnnouncements($conn) {
    return $conn->query("SELECT * FROM announcements ORDER BY date_posted DESC")->fetchAll(PDO::FETCH_ASSOC);
}
function getRequests($conn) {
    return $conn->query("SELECT * FROM schedule_requests ORDER BY request_date DESC")->fetchAll(PDO::FETCH_ASSOC);
}

$schedules = $logged_in ? getSchedules($conn) : [];
$announcements = $logged_in ? getAnnouncements($conn) : [];
$requests = $logged_in ? getRequests($conn) : [];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Dashboard Restaurant</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Bootstrap & Icons -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;500;700&display=swap" rel="stylesheet">
  <style>
    * { font-family: 'Poppins', sans-serif; }
    body { background-color: #fdfaf7; color: #333; }

    .sidebar {
      width: 250px;
      background: #c27434;
      color: white;
      height: 100vh;
      position: fixed;
      padding: 20px;
    }
    .sidebar h4 {
      font-weight: bold;
      margin-bottom: 30px;
    }
    .sidebar a {
      color: white;
      text-decoration: none;
      margin: 15px 0;
      display: flex;
      align-items: center;
      gap: 10px;
      transition: 0.3s;
    }
    .sidebar a:hover {
      color: #f1d2b5;
    }

    .content {
      margin-left: 270px;
      padding: 30px;
    }

    .card {
      background-color: #ffffff;
      border: 2px solid #c27434;
      border-radius: 16px;
      box-shadow: 0 6px 20px rgba(0, 0, 0, 0.05);
      padding: 20px;
    }

    .card h5 {
      margin-bottom: 20px;
      font-weight: 600;
      color: #c27434;
    }

    .btn-primary {
      background-color: #c27434;
      border: none;
    }

    .btn-primary:hover {
      background-color: #a85c28;
    }

    .btn-success, .btn-danger {
      border: none;
    }

    .btn-success {
      background-color: #28a745;
    }

    .btn-danger {
      background-color: #dc3545;
    }

    table thead {
      background-color: #c27434;
      color: white;
    }

    .form-control:focus {
      border-color: #c27434;
      box-shadow: 0 0 0 0.2rem rgba(194, 116, 52, 0.25);
    }
  </style>
</head>
<body>

<div class="sidebar">
  <h4><i class="bi bi-gear-fill"></i> Restaurant</h4>
  <?php if (!$logged_in): ?>
    <a href="#"><i class="bi bi-box-arrow-in-right"></i> Connexion</a>
  <?php else: ?>
    <a href="#schedule"><i class="bi bi-calendar2-week"></i> Plannings</a>
    <a href="#annonces"><i class="bi bi-megaphone"></i> Annonces</a>
    <a href="#demandes"><i class="bi bi-question-circle"></i> Demandes</a>
    <a href="?logout=1"><i class="bi bi-box-arrow-left"></i> Déconnexion</a>
  <?php endif; ?>
</div>

<div class="content">
  <h2 class="mb-4"><i class="bi bi-speedometer2"></i> Espace Équipe Restaurant</h2>

  <?php if (!$logged_in): ?>
    <div class="card p-4 mb-4">
      <?php if (isset($login_error)) echo "<div class='alert alert-danger'>$login_error</div>"; ?>
      <form method="post">
        <input type="email" name="email" class="form-control mb-3" placeholder="Email" required>
        <input type="password" name="password" class="form-control mb-3" placeholder="Mot de passe" required>
        <button type="submit" name="login" class="btn btn-primary w-100">Se connecter</button>
      </form>
    </div>
  <?php else: ?>

    <div class="card p-4 mb-4" id="schedule">
      <h5><i class="bi bi-calendar-plus"></i> Ajouter un planning</h5>
      <form method="post">
        <input type="date" name="schedule_date" class="form-control mb-2" required>
        <select name="schedule_shift" class="form-control mb-2">
          <option>Matin</option><option>Après-midi</option><option>Soirée</option>
        </select>
        <input type="text" name="schedule_staff" class="form-control mb-2" placeholder="Nom de l'employé" required>
        <button type="submit" name="submit_schedule" class="btn btn-primary">Ajouter</button>
      </form>
      <h5 class="mt-4">Plannings</h5>
      <table class="table table-bordered">
        <thead><tr><th>Date</th><th>Shift</th><th>Employé</th></tr></thead>
        <tbody>
          <?php foreach ($schedules as $s): ?>
          <tr>
            <td><?= $s['date'] ?></td>
            <td><?= $s['shift'] ?></td>
            <td><?= $s['staff_name'] ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="card p-4 mb-4" id="annonces">
      <h5><i class="bi bi-megaphone-fill"></i> Nouvelle annonce</h5>
      <form method="post">
        <input type="text" name="announcement_title" class="form-control mb-2" placeholder="Titre" required>
        <textarea name="announcement_details" class="form-control mb-2" placeholder="Détails" required></textarea>
        <button type="submit" name="submit_announcement" class="btn btn-primary">Publier</button>
      </form>
      <?php foreach ($announcements as $a): ?>
        <div class="mt-3">
          <strong><?= $a['title'] ?></strong><br>
          <?= $a['details'] ?><br>
          <small class="text-muted"><?= $a['date_posted'] ?></small>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card p-4" id="demandes">
      <h5><i class="bi bi-question-circle-fill"></i> Liste des demandes</h5>
      <table class="table table-bordered">
        <thead><tr><th>Date</th><th>Type</th><th>Rôle</th><th>Actions</th></tr></thead>
        <tbody>
          <?php foreach ($requests as $r): ?>
            <tr>
              <td><?= $r['request_date'] ?></td>
              <td><?= $r['request_type'] ?></td>
              <td><?= $r['role'] ?></td>
              <td>
                <?php if ($r['status'] == 'pending'): ?>
                  <form method="post" style="display:inline;">
                    <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="status" value="accepted">
                    <button type="submit" name="update_request_status" class="btn btn-success btn-sm">Accepter</button>
                  </form>
                  <form method="post" style="display:inline;">
                    <input type="hidden" name="request_id" value="<?= $r['id'] ?>">
                    <input type="hidden" name="status" value="rejected">
                    <button type="submit" name="update_request_status" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cette demande ?')">Refuser</button>
                  </form>
                <?php else: ?>
                  <em>Aucune action</em>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
