<?php
require "auth.php";
require_login();

if ($_SESSION['role'] !== 'admin') {
  header("Location: user_clubs.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Club Management</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/Header&Footer.css">
    <style>
        .icon-circle {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 30px;
            color: white;
            margin: 0 auto 20px;
        }
        .col-md-4 {
            flex: 1 1 250px;
            max-width: none;
            display: flex;
            flex-direction: column;
            margin-bottom: 30px;
        }
        .col-md-4 .btn { margin-top: auto; }
        .event-icon { background-color: #007bff; }
        .member-icon { background-color: #28a745; }
        .club-icon { background-color: #ffc107; }
    </style>
</head>
<body>
<div id="header-container"></div>
<div class="container">
    <h1 class="text-center mb-5">Club Management</h1>
    <div class="row">
        <div class="col-md-4 text-center">
            <div class="icon-circle club-icon">
                <i class="fas fa-users"></i>
            </div>
            <h3>Club Information</h3>
            <p>Manage the club name, description, and membership details.</p>
            <a href="admin_clubs.php" class="btn btn-warning">Manage Club Information</a>
        </div>

        <div class="col-md-4 text-center">
            <div class="icon-circle member-icon">
                <i class="fas fa-user-plus"></i>
            </div>
            <h3>Manage Members</h3>
            <p>remove members, and assign roles.</p>
            <a href="members.php" class="btn btn-success">Edit Members</a>
        </div>

        <div class="col-md-4 text-center">
            <div class="icon-circle event-icon">
                <i class="fas fa-calendar-plus"></i>
            </div>
            <h3>Manage Events</h3>
            <p>Add, edit, and delete events.</p>
            <a href="admin_event.php" class="btn btn-primary">Manage Events</a>
        </div>
    </div>
</div>
<div id="footer-container"></div>
<script src="https://code.jquery.com/jquery-3.7.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
        
        fetch('header.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('header-container').innerHTML = data;
            });
    
        
        fetch('footer.php')
            .then(response => response.text())
            .then(data => {
                document.getElementById('footer-container').innerHTML = data;
            });
</script>
</body>
</html>