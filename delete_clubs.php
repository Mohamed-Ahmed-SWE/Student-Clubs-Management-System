<?php
require "auth.php";
require_admin();
check_csrf();

if (isset($_POST["id"])) {
    $id = $_POST["id"];

    $stmt = $conn->prepare("DELETE FROM `clubs` WHERE id = ?");
    $stmt->bind_param("i", $id); 

    if ($stmt->execute()) {
        
        header("Location: admin_clubs.php?msg=Data deleted successfully");
        exit();
    } else {
        echo "Could not delete the record.";
    }

    $stmt->close();
} else {
    echo "No ID specified.";
}


$conn->close();
?>
