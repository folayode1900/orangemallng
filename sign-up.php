<?php
session_start();
require_once 'config.php';

$signup_message = '';
$signin_message = '';

// Handle Sign Up
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register'])) {
    $first_name = $conn->real_escape_string($_POST['firstName']);
    $last_name = $conn->real_escape_string($_POST['lastName']);
    $email = $conn->real_escape_string($_POST['registerEmail']);
    $password = $_POST['registerPassword'];
    $confirm_password = $_POST['confirmPassword'];
    $phone = $conn->real_escape_string($_POST['phoneNumber']);
    $address = $conn->real_escape_string($_POST['address']);

    if ($password !== $confirm_password) {
        $signup_message = 'Passwords do not match!';
    } else {
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $sql = "INSERT INTO users (first_name, last_name, email, password_hash, phone_number, address) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ssssss', $first_name, $last_name, $email, $password_hash, $phone, $address);
        if ($stmt->execute()) {
            $signup_message = 'Account created successfully! You can now sign in.';
            echo "<script>window.onload = function() { 
                document.getElementById('registerForm').reset();
                var signinTab = new bootstrap.Tab(document.getElementById('signin-tab'));
                signinTab.show();
            };</script>";
        } else {
            $signup_message = 'Error: ' . $stmt->error;
        }
        $stmt->close();
    }
}

// Handle Sign In
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = $conn->real_escape_string($_POST['loginEmail']);
    $password = $_POST['loginPassword'];
    $sql = "SELECT user_id, password_hash, status FROM users WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $email);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($user_id, $password_hash, $status);
        $stmt->fetch();
        if ($status !== 'Active') {
            $signin_message = 'Account is not active.';
        } elseif (password_verify($password, $password_hash)) {
            $_SESSION['user_id'] = $user_id;
            header('Location: index.php');
            exit();
        } else {
            $signin_message = 'Invalid password.';
        }
    } else {
        $signin_message = 'No account found with that email.';
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orange Store</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/sign-up.css">
</head>

<body>
     <style>
    .navbar-custom .dropdown-menu.mega {
        display: none;
        /* grid-template-columns: repeat(3, minmax(200px, 1fr)); */
        grid-template-columns: 1fr 1fr 1fr;
        /* gap: 20px; */
        width: 400px;
        padding: 20px;
}

  </style>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="auth-container">
                    <div class="auth-header">
                        <h2>Welcome to Orange Store</h2>
                        <p>Sign in to your account or create a new one</p>
                    </div>

                    <ul class="nav nav-tabs" id="authTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="signin-tab" data-bs-toggle="tab" data-bs-target="#signin" type="button">Sign In</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="signup-tab" data-bs-toggle="tab" data-bs-target="#signup" type="button">Sign Up</button>
                        </li>
                    </ul>

                    <div class="tab-content" id="authTabsContent">
                        <!-- Sign In Form -->
                        <div class="tab-pane fade show active" id="signin" role="tabpanel" aria-labelledby="signin-tab">
                            <div class="auth-form">
                                <?php if ($signin_message) echo "<div class='alert alert-danger'>$signin_message</div>"; ?>
                                <form id="loginForm" method="POST">
                                    <div class="mb-3">
                                        <label for="loginEmail" class="form-label">Email address</label>
                                        <input type="email" class="form-control" id="loginEmail" name="loginEmail" placeholder="name@example.com" required>
                                    </div>
                                    <div class="mb-3 password-container">
                                        <label for="loginPassword" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="loginPassword" name="loginPassword" placeholder="Enter your password" required>
                                        <span class="password-toggle" id="toggleLoginPassword">
                                            <i class="bi bi-eye"></i>
                                        </span>
                                    </div>
                                    <button type="submit" name="login" class="btn auth-btn w-100">Sign In</button>
                                </form>
                            </div>
                        </div>

                        <!-- Sign Up Form -->
                        <div class="tab-pane fade" id="signup" role="tabpanel" aria-labelledby="signup-tab">
                            <div class="auth-form">
                                <?php if ($signup_message) echo "<div class='alert alert-info'>$signup_message</div>"; ?>
                                <form id="registerForm" method="POST">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="firstName" class="form-label">First Name</label>
                                            <input type="text" class="form-control" id="firstName" name="firstName" placeholder="John" required>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="lastName" class="form-label">Last Name</label>
                                            <input type="text" class="form-control" id="lastName" name="lastName" placeholder="Doe" required>
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="registerEmail" class="form-label">Email address</label>
                                        <input type="email" class="form-control" id="registerEmail" name="registerEmail" placeholder="name@example.com" required>
                                    </div>
                                    <div class="mb-3 password-container">
                                        <label for="registerPassword" class="form-label">Password</label>
                                        <input type="password" class="form-control" id="registerPassword" name="registerPassword" placeholder="Create a strong password" required>
                                        <span class="password-toggle" id="toggleRegisterPassword"><i class="bi bi-eye"></i></span>
                                        <div class="form-text">Use 8 or more characters with a mix of letters, numbers & symbols</div>
                                    </div>
                                    <div class="mb-3 password-container">
                                        <label for="confirmPassword" class="form-label">Confirm Password</label>
                                        <input type="password" class="form-control" id="confirmPassword" name="confirmPassword" placeholder="Confirm your password" required>
                                        <span class="password-toggle" id="toggleConfirmPassword"><i class="bi bi-eye"></i></span>
                                    </div>
                                    <div class="mb-3">
                                        <label for="phoneNumber" class="form-label">Phone Number (Optional)</label>
                                        <input type="tel" class="form-control" id="phoneNumber" name="phoneNumber" placeholder="+1 234 567 8900">
                                    </div>
                                    <div class="mb-3">
                                        <label for="address" class="form-label">Address (Optional)</label>
                                        <textarea class="form-control" id="address" name="address" rows="2" placeholder="Your full address"></textarea>
                                    </div>
                                    <button type="submit" name="register" class="btn auth-btn w-100">Create Account</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <div class="auth-footer">
                        <p>By continuing, you agree to Orange Store's <a href="#">Conditions of Use</a> and <a href="#">Privacy Notice</a>.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function setupPasswordToggle(toggleId, inputId) {
                const toggle = document.getElementById(toggleId);
                const input = document.getElementById(inputId);
                if (toggle) {
                    toggle.addEventListener('click', function() {
                        if (input.type === 'password') {
                            input.type = 'text';
                            toggle.innerHTML = '<i class="bi bi-eye-slash"></i>';
                        } else {
                            input.type = 'password';
                            toggle.innerHTML = '<i class="bi bi-eye"></i>';
                        }
                    });
                }
            }
            setupPasswordToggle('toggleLoginPassword', 'loginPassword');
            setupPasswordToggle('toggleRegisterPassword', 'registerPassword');
            setupPasswordToggle('toggleConfirmPassword', 'confirmPassword');

            // Auto switch to Sign Up tab if #signup in URL
            if (window.location.hash === '#signup') {
                const signupTab = new bootstrap.Tab(document.getElementById('signup-tab'));
                signupTab.show();
            }
        });
    </script>
</body>

</html>