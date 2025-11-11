<?php
require_once 'config.php';

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate input
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $full_name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $role = $_POST['role'] ?? '';

    // Validation
    if (empty($username)) {
        $errors[] = "Username is required";
    } elseif (strlen($username) < 3) {
        $errors[] = "Username must be at least 3 characters long";
    } elseif (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
        $errors[] = "Username can only contain letters, numbers, and underscores";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if (empty($phone)) {
        $errors[] = "Phone number is required";
    }

    if (empty($role)) {
        $errors[] = "Role is required";
    } elseif (!in_array($role, [ROLE_WAITER, ROLE_KITCHEN])) {
        $errors[] = "Invalid role selected";
    }

    // Check if username or email already exists
    if (empty($errors)) {
        try {
            $stmt = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            if ($stmt->fetchColumn() > 0) {
                $errors[] = "Username or email already exists";
            }
        } catch (PDOException $e) {
            error_log("Database error during duplicate check: " . $e->getMessage());
            $errors[] = "System error. Please try again later.";
        }
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        try {
            // First, verify the database connection
            $conn->query("SELECT 1");

            $stmt = $conn->prepare("
                INSERT INTO users (username, password, role, full_name, email, phone) 
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $result = $stmt->execute([
                $username,
                $hashed_password,
                $role,
                $full_name,
                $email,
                $phone
            ]);

            if ($result) {
                $success = true;
                $success_message = "Registration successful! You can now log in.";
            } else {
                $errors[] = "Registration failed. Please try again.";
                error_log("Registration failed for user: $username");
            }
        } catch (PDOException $e) {
            error_log("Database error during registration: " . $e->getMessage());
            $errors[] = "System error. Please try again later.";
        }
    }
}

$pageTitle = 'Register';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary-color: #5e35b1;
            --primary-dark: #4527a0;
            --primary-light: #7e57c2;
            --secondary-color: #ff6e40;
            --dark-color: #2c3e50;
            --light-color: #f8f9fa;
            --success-color: #66bb6a;
            --info-color: #29b6f6;
            --warning-color: #ffa726;
            --danger-color: #ef5350;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #f5f7fa 0%, #e4e8f0 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem 0;
        }

        .register-container {
            width: 100%;
            max-width: 550px;
            padding: 2.5rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .logo {
            text-align: center;
            margin-bottom: 2rem;
        }

        .logo img {
            width: 100px;
            height: 100px;
            object-fit: contain;
            transition: transform 0.3s ease;
        }

        .logo img:hover {
            transform: scale(1.05);
        }

        .form-floating label {
            color: #6c757d;
        }

        .form-control {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            background-color: #f9fafb;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(94, 53, 177, 0.2);
            background-color: white;
        }

        .form-select {
            border-radius: 8px;
            border: 1px solid #e0e0e0;
            background-color: #f9fafb;
            transition: all 0.3s ease;
        }

        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 2px rgba(94, 53, 177, 0.2);
            background-color: white;
        }

        .btn-register {
            padding: 0.8rem 1.5rem;
            font-weight: 500;
            font-size: 1rem;
            border-radius: 8px;
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-register:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(94, 53, 177, 0.3);
        }

        .login-link, .home-link {
            text-align: center;
            margin-top: 1.5rem;
            font-size: 0.95rem;
        }

        .login-link a, .home-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .login-link a:hover, .home-link a:hover {
            color: var(--primary-dark);
            text-decoration: underline;
        }

        .btn-home {
            background-color: transparent;
            border: 1px solid var(--primary-color);
            color: var(--primary-color);
            transition: all 0.3s ease;
        }

        .btn-home:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .alert-danger {
            background-color: rgba(239, 83, 80, 0.1);
            border: none;
            color: var(--danger-color);
            border-radius: 8px;
            padding: 1rem;
        }

        .alert-success {
            background-color: rgba(102, 187, 106, 0.1);
            border: none;
            color: var(--success-color);
            border-radius: 8px;
            padding: 1rem;
        }
        
        .form-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .form-fields {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="logo">
            <img src="logo.png" alt="ServeEase Logo" class="mb-3">
            <h4 class="text-center">Create an Account</h4>
            <p class="text-muted text-center mb-4">Join our team to get started</p>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fas fa-check-circle me-2"></i>
                <?php echo $success_message; ?>
                <div class="mt-3">
                    <a href="login.php" class="btn btn-success w-100">
                        <i class="fas fa-sign-in-alt me-2"></i>Go to Login
                    </a>
                </div>
            </div>
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle me-2"></i>
                    <strong>Please correct the following errors:</strong>
                    <ul class="mb-0 mt-2">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" action="" class="needs-validation" novalidate>
                <div class="form-fields">
                    <div class="form-floating mb-3">
                        <input type="text" 
                               class="form-control" 
                               id="username" 
                               name="username" 
                               placeholder="Username"
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                               required>
                        <label for="username">Username</label>
                        <div class="invalid-feedback">
                            Please enter a valid username
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="text" 
                               class="form-control" 
                               id="full_name" 
                               name="full_name" 
                               placeholder="Full Name"
                               value="<?php echo isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : ''; ?>"
                               required>
                        <label for="full_name">Full Name</label>
                        <div class="invalid-feedback">
                            Please enter your full name
                        </div>
                    </div>
                </div>

                <div class="form-fields">
                    <div class="form-floating mb-3">
                        <input type="email" 
                               class="form-control" 
                               id="email" 
                               name="email" 
                               placeholder="Email"
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               required>
                        <label for="email">Email</label>
                        <div class="invalid-feedback">
                            Please enter a valid email address
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="tel" 
                               class="form-control" 
                               id="phone" 
                               name="phone" 
                               placeholder="Phone"
                               value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                               required>
                        <label for="phone">Phone</label>
                        <div class="invalid-feedback">
                            Please enter your phone number
                        </div>
                    </div>
                </div>

                <div class="form-fields">
                    <div class="form-floating mb-3">
                        <input type="password" 
                               class="form-control" 
                               id="password" 
                               name="password" 
                               placeholder="Password"
                               required>
                        <label for="password">Password</label>
                        <div class="invalid-feedback">
                            Password must be at least 6 characters
                        </div>
                    </div>

                    <div class="form-floating mb-3">
                        <input type="password" 
                               class="form-control" 
                               id="confirm_password" 
                               name="confirm_password" 
                               placeholder="Confirm Password"
                               required>
                        <label for="confirm_password">Confirm Password</label>
                        <div class="invalid-feedback">
                            Passwords must match
                        </div>
                    </div>
                </div>

                <div class="form-floating mb-4">
                    <select class="form-select" id="role" name="role" required>
                        <option value="">Select your role</option>
                        <option value="<?php echo ROLE_WAITER; ?>" <?php echo (isset($_POST['role']) && $_POST['role'] === ROLE_WAITER) ? 'selected' : ''; ?>>
                            Waiter
                        </option>
                        <option value="<?php echo ROLE_KITCHEN; ?>" <?php echo (isset($_POST['role']) && $_POST['role'] === ROLE_KITCHEN) ? 'selected' : ''; ?>>
                            Kitchen Staff
                        </option>
                    </select>
                    <label for="role">Role</label>
                    <div class="invalid-feedback">
                        Please select a role
                    </div>
                </div>

                <button type="submit" class="btn btn-primary btn-register">
                    <i class="fas fa-user-plus me-2"></i>Create Account
                </button>
            </form>

            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
            <div class="home-link mt-3">
                <a href="home.php" class="btn btn-home w-100">
                    <i class="fas fa-home me-2"></i>Back to Home
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Form validation
        (function () {
            'use strict'
            var forms = document.querySelectorAll('.needs-validation')
            Array.prototype.slice.call(forms).forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    if (!form.checkValidity()) {
                        event.preventDefault()
                        event.stopPropagation()
                    }
                    form.classList.add('was-validated')
                }, false)
            })
        })()

        // Password match validation
        document.getElementById('confirm_password').addEventListener('input', function() {
            var password = document.getElementById('password').value;
            var confirmPassword = this.value;
            if (password !== confirmPassword) {
                this.setCustomValidity('Passwords do not match');
            } else {
                this.setCustomValidity('');
            }
        });
    </script>
</body>
</html>

        