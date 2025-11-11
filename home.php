<?php
require_once 'config.php';

// If user is already logged in, redirect to index.php
if (isLoggedIn()) {
    header('Location: index.php');
    exit();
}

$pageTitle = 'Welcome to ServeEase';
?>  
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ServeEase - Streamlined Order Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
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
            color: var(--dark-color);
        }
        
        .hero-section {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('restaurant.avif');
            background-size: cover;
            background-position: center;
            min-height: 100vh;
            display: flex;
            align-items: center;
            text-align: center;
            color: white;
            position: relative;
        }
        
        .hero-content {
            position: relative;
            z-index: 2;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .hero-section h1 {
            font-size: 3.5rem;
            font-weight: 700;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.5);
        }
        
        .hero-section p.lead {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            text-shadow: 1px 1px 3px rgba(0,0,0,0.5);
        }
        
        .btn-hero {
            padding: 0.8rem 2.5rem;
            font-size: 1.1rem;
            font-weight: 500;
            border-radius: 50px;
            text-transform: uppercase;
            letter-spacing: 1px;
            transition: all 0.3s ease;
            margin: 0 0.5rem;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
        }
        
        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            border-color: var(--primary-dark);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.3);
        }
        
        .btn-outline-light:hover {
            background-color: rgba(255,255,255,0.9);
            color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 6px 15px rgba(0,0,0,0.2);
        }
        
        .feature-card {
            border-radius: 15px;
            overflow: hidden;
            border: none;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: all 0.4s ease;
            height: 100%;
        }
        
        .feature-card:hover {
            box-shadow: 0 15px 40px rgba(0,0,0,0.2);
            transform: translateY(-10px);
        }
        
        .feature-card .card-body {
            padding: 2rem 1.5rem;
        }
        
        .feature-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }
        
        .icon-1 {
            background-color: rgba(94, 53, 177, 0.1);
            color: var(--primary-color);
        }
        
        .icon-2 {
            background-color: rgba(102, 187, 106, 0.1);
            color: var(--success-color);
        }
        
        .icon-3 {
            background-color: rgba(41, 182, 246, 0.1);
            color: var(--info-color);
        }
        
        .feature-card h4 {
            font-weight: 600;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }
        
        .feature-card p {
            color: #6c757d;
            font-size: 0.95rem;
        }
        
        .section-features {
            padding: 5rem 0;
            background-color: #f9fafb;
        }
        
        .section-heading {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .section-heading h2 {
            font-weight: 700;
            color: var(--dark-color);
            margin-bottom: 1rem;
            position: relative;
            display: inline-block;
        }
        
        .section-heading h2:after {
            content: '';
            position: absolute;
            width: 50px;
            height: 3px;
            background-color: var(--primary-color);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .fab {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: var(--primary-color);
            color: white;
            border-radius: 50%;
            width: 65px;
            height: 65px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            box-shadow: 0 5px 20px rgba(94, 53, 177, 0.4);
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 100;
        }
        
        .fab:hover {
            transform: scale(1.1) rotate(10deg);
            background-color: var(--primary-dark);
        }
        
        footer {
            background-color: var(--dark-color);
            color: white;
            padding: 3rem 0;
        }
        
        .social-links {
            display: flex;
            justify-content: center;
            margin-bottom: 1.5rem;
        }
        
        .social-links a {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: rgba(255,255,255,0.1);
            color: white;
            margin: 0 0.5rem;
            transition: all 0.3s ease;
        }
        
        .social-links a:hover {
            background-color: var(--primary-color);
            transform: translateY(-3px);
        }
        
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2.5rem;
            }
            .hero-section p.lead {
                font-size: 1rem;
            }
            .btn-hero {
                padding: 0.7rem 1.5rem;
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1 class="animate__animated animate__fadeInDown">Welcome to ServeEase</h1>
            <p class="lead animate__animated animate__fadeIn animate__delay-1s">Streamline your restaurant operations with our intuitive management system. Manage tables, optimize orders, and enhance customer experience—all in one place.</p>
            <div class="animate__animated animate__fadeInUp animate__delay-1s">
                <a href="login.php" class="btn btn-primary btn-hero">
                    <i class="fas fa-sign-in-alt me-2"></i>Login
                </a>
                <a href="register.php" class="btn btn-outline-light btn-hero">
                    <i class="fas fa-user-plus me-2"></i>Register
                </a>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="section-features">
        <div class="container">
            <div class="section-heading">
                <h2>Why Choose ServeEase?</h2>
                <p class="text-muted">Powerful features designed for modern restaurant management</p>
            </div>
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon icon-1">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <h4>Smart Table Management</h4>
                            <p>Easily view and manage table status in real-time. Optimize seating arrangements and reduce wait times for better customer satisfaction.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon icon-2">
                                <i class="fas fa-chart-line"></i>
                            </div>
                            <h4>Insightful Analytics</h4>
                            <p>Access detailed reports and analytics on sales, popular items, and performance metrics to make data-driven decisions for your business.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card feature-card">
                        <div class="card-body text-center">
                            <div class="feature-icon icon-3">
                                <i class="fas fa-users"></i>
                            </div>
                            <h4>Staff Coordination</h4>
                            <p>Enhance communication between waitstaff and kitchen personnel. Streamline order fulfillment and improve overall team efficiency.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Call-to-Action Floating Button -->
    <div  onclick="window.location.href='register.php'">
        <i class="fas fa-user-plus"></i>
    </div>

    <!-- Footer -->
    <footer>
        <div class="container">
            <!-- <div class="social-links">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-linkedin-in"></i></a>
            </div> -->
            <p class="text-center mb-0">&copy; 2025 ServeEase. All Rights Reserved.</p>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css"/>
</body>
</html>