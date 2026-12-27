<?php
require 'auth.php';

if (isset($_POST['signIn'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']); 

    $loginQuery = $conn->prepare("SELECT * FROM register WHERE email = ?");
    $loginQuery->bind_param("s", $email);
    $loginQuery->execute();
    $result = $loginQuery->get_result();

    $row = $result->fetch_assoc();
    $account = $row['email'] ?? strtolower($email);

    if (too_many_logins($account)) {
        $error = "Too many attempts. Try again in 15 minutes.";
    } elseif ($row) {
        $storedPassword = $row['password'];
        $role = $row['role'];

        if (password_verify($password, $storedPassword)) {
            clear_failed_logins($account);
            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $role;
            $_SESSION['email'] = $row['email'];

            header("Location: index.php");
            exit();
        } else {
            add_failed_login($account);
            $error = "Incorrect email or password!";
        }
    } else {
        add_failed_login($account);
        $error = "Incorrect email or password!";
    }

    $loginQuery->close();
}
?>


<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Login</title>
    <link
      rel="stylesheet"
      href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
    />
    <link rel="stylesheet" href="assets/css/Register&Login.css" />
  </head>
  <body>
    <div class="video-container">
      <video autoplay muted loop class="background-video">
        <source src="assets/images/1.mp4" type="video/mp4" />
        Your browser does not support the video tag.
      </video>
    </div>

    <div class="container" id="signIn">
      <h1 class="form-title">Sign In</h1>
      <?php if (isset($error)): ?>
        <p style="color: #c71585; text-align: center"><?php echo htmlspecialchars($error); ?></p>
      <?php endif; ?>
      <form method="post" action="">
        <i class="fas fa-envelope"></i>
        <div class="input-group">
          <input
            type="email"
            name="email"
            id="email"
            placeholder="Email"
            required
          />
        </div>
        <i class="fas fa-lock"></i>
        <div class="input-group">
          <input
            type="password"
            name="password"
            id="password"
            placeholder="Password"
            required
          />
        </div>
        <input type="submit" class="btn" value="Sign In" name="signIn" />
      </form>
      <div class="links">
        <p>
          Don't have an account yet? <button id="signUpButton">Sign Up</button>
        </p>
      </div>
    </div>

    <script>
      document.addEventListener("DOMContentLoaded", function () {
        document
          .getElementById("signUpButton")
          .addEventListener("click", function () {
            window.location.href = "Register.php"; 
          });
      });
    </script>
  </body>
</html>
