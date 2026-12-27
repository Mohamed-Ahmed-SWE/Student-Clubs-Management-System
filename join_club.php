<?php
require "auth.php";
require_login();
check_csrf();

$club_id = (int) ($_POST['id'] ?? 0);
$user_id = $_SESSION['user_id'];

$stmt = $conn->prepare("SELECT id FROM clubs WHERE id = ?");
$stmt->bind_param("i", $club_id);
$stmt->execute();

if ($stmt->get_result()->num_rows === 0) {
    header("Location: user_clubs.php?msg=Invalid club ID");
    exit();
}

$stmt = $conn->prepare("SELECT id FROM club_memberships WHERE user_id = ? AND club_id = ?");
$stmt->bind_param("ii", $user_id, $club_id);
$stmt->execute();

if ($stmt->get_result()->num_rows > 0) {
    header("Location: user_clubs.php?msg=You are already a member of this club");
    exit();
}

$stmt = $conn->prepare("INSERT IGNORE INTO club_memberships (user_id, club_id) VALUES (?, ?)");
$stmt->bind_param("ii", $user_id, $club_id);
$stmt->execute();

header("Location: user_clubs.php?msg=Successfully joined the club!");
exit();
