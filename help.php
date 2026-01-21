<?php
require_once './config.php';
session_start();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center - Orange Stores</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <link rel="stylesheet" href="./assets/css/index.css">

      <link rel="icon" type="image/x-icon" href="/favicon/favicon.ico">
  <!-- PNG icons -->
  <link rel="icon" type="image/png" sizes="16x16" href="/favicon/favicon-16x16.png">
  <link rel="icon" type="image/png" sizes="32x32" href="favicon/favicon-32x32.png">
  <!-- Apple Touch Icon (iOS devices) -->
  <link rel="apple-touch-icon" href="/favicon/apple-touch-icon.png">
  <!-- Android/Chrome icons -->
  <link rel="icon" type="image/png" sizes="192x192" href="/favicon/android-chrome-192x192.png">
  <link rel="icon" type="image/png" sizes="512x512" href="/favicon/android-chrome-512x512.png">
  <!-- Manifest file (for PWA support) -->
  <link rel="manifest" href="site.webmanifest">

  <meta name="theme-color" content="#ffffff">

    <style>
        :root {
            --primary-color: #4e73df;
            --secondary-color: #6f42c1;
            --accent-color: #ff7f00;
            --light-bg: #f8f9fc;
            --dark-color: #343a40;
        }

        body {
            background-color: var(--light-bg);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--dark-color);
        }

        .help-header {
            background: linear-gradient(rgba(78, 115, 223, 0.9), rgba(111, 66, 193, 0.9)), url('https://images.unsplash.com/photo-1556742049-0cfed4f6a45d?ixlib=rb-4.0.3&auto=format&fit=crop&w=1950&q=80');
            background-size: cover;
            background-position: center;
            color: white;
            padding: 4rem 0;
            margin-bottom: 3rem;
        }

        .help-card {
            border: none;
            border-radius: 0.5rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.1);
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .help-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 2rem 0 rgba(58, 59, 69, 0.2);
        }

        .help-card .card-header {
            background-color: white;
            border-bottom: 1px solid #e3e6f0;
            font-weight: 700;
            padding: 1rem 1.5rem;
            cursor: pointer;
        }

        .help-icon {
            font-size: 2rem;
            color: var(--primary-color);
            margin-bottom: 1rem;
        }

        .category-card {
            text-align: center;
            padding: 1.5rem;
            height: 100%;
        }

        .category-card:hover {
            background-color: #f8f9fc;
        }

        .contact-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .step-number {
            display: inline-block;
            width: 30px;
            height: 30px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 50%;
            text-align: center;
            line-height: 30px;
            margin-right: 10px;
        }

        .faq-item {
            border-bottom: 1px solid #e3e6f0;
            padding: 1rem 0;
        }

        .faq-question {
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .faq-answer {
            padding-top: 1rem;
            display: none;
        }

        .faq-active .faq-answer {
            display: block;
        }

        .back-to-top {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background-color: var(--primary-color);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            text-decoration: none;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            z-index: 1000;
            opacity: 0;
            transition: opacity 0.3s ease;
        }

        .back-to-top.visible {
            opacity: 1;
        }

        .search-box {
            position: relative;
            margin-bottom: 2rem;
        }

        .search-box input {
            padding-left: 3rem;
            border-radius: 2rem;
        }

        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }
    </style>
</head>

<body>

    <?php include './components/header.php'; ?>

    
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
    <!-- Header -->
    <header class="help-header text-center">
        <div class="container">
            <h1 class="display-4 fw-bold">How can we help you?</h1>
            <p class="lead">Find answers to common questions or contact our support team</p>

            <div class="row justify-content-center mt-4">
                <div class="col-md-8">
                    <div class="search-box">
                        <i class="bi bi-search search-icon"></i>
                        <input type="text" class="form-control form-control-lg" placeholder="Search for help articles...">
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <div class="container mb-5">
        <!-- Help Categories -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-4">
                <h2>Help Categories</h2>
                <p class="text-muted">Select a category to find the help you need</p>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card help-card category-card">
                    <i class="bi bi-cart help-icon"></i>
                    <h5>Orders & Shipping</h5>
                    <p class="text-muted">Tracking, delivery, returns</p>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card help-card category-card">
                    <i class="bi bi-credit-card help-icon"></i>
                    <h5>Payments & Pricing</h5>
                    <p class="text-muted">Payment methods, refunds</p>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card help-card category-card">
                    <i class="bi bi-person help-icon"></i>
                    <h5>Account & Profile</h5>
                    <p class="text-muted">Login, registration, settings</p>
                </div>
            </div>

            <div class="col-md-3 mb-4">
                <div class="card help-card category-card">
                    <i class="bi bi-question-circle help-icon"></i>
                    <h5>Product Support</h5>
                    <p class="text-muted">Product information, warranty</p>
                </div>
            </div>
        </div>

        <!-- Popular Questions -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-4">
                <h2>Frequently Asked Questions</h2>
                <p class="text-muted">Quick answers to common questions</p>
            </div>

            <div class="col-md-6">
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How do I create an account?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>To create an account, click on the "Sign Up" button at the top right of the page. Fill in your details including name, email address, and password. You'll receive a confirmation email to verify your account.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>How can I track my order?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Once your order has been shipped, you'll receive a tracking number via email. You can also view your order status by logging into your account and visiting the "Orders" section.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>What payment methods do you accept?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We accept various payment methods including credit/debit cards (Visa, MasterCard, Verve), bank transfers, and payment through USSD codes. All payments are securely processed.</p>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="faq-item">
                    <div class="faq-question">
                        <span>How do I return a product?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We offer a 7-day return policy for most items. To initiate a return, go to your order history, select the item you want to return, and follow the instructions. The item must be in its original condition.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>How can I contact customer service?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>You can reach our customer service team by phone at +234 123 456 7890, by email at support@orangestores.com.</p>
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">
                        <span>Do you ship internationally?</span>
                        <i class="bi bi-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Currently, we only ship within Nigeria. We deliver to all 36 states including the Federal Capital Territory. Delivery times vary based on your location.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step-by-Step Guides -->
        <div class="row mb-5">
            <div class="col-12 text-center mb-4">
                <h2>Step-by-Step Guides</h2>
                <p class="text-muted">Follow these guides to accomplish common tasks</p>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card help-card h-100">
                    <div class="card-header">
                        How to Place an Order
                    </div>
                    <div class="card-body">
                        <ol class="list-group list-group-flush">
                            <li class="list-group-item border-0"><span class="step-number">1</span> Browse products and add items to your cart</li>
                            <li class="list-group-item border-0"><span class="step-number">2</span> Click on the cart icon to review your items</li>
                            <li class="list-group-item border-0"><span class="step-number">3</span> Proceed to checkout</li>
                            <li class="list-group-item border-0"><span class="step-number">4</span> Enter your shipping information</li>
                            <li class="list-group-item border-0"><span class="step-number">5</span> Select payment method and complete purchase</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card help-card h-100">
                    <div class="card-header">
                        How to Manage Your Wishlist
                    </div>
                    <div class="card-body">
                        <ol class="list-group list-group-flush">
                            <li class="list-group-item border-0"><span class="step-number">1</span> Click the heart icon on any product to add it to your wishlist</li>
                            <li class="list-group-item border-0"><span class="step-number">2</span> Click the wishlist icon in the navigation to view your saved items</li>
                            <li class="list-group-item border-0"><span class="step-number">3</span> To remove an item, click the X button next to it</li>
                            <li class="list-group-item border-0"><span class="step-number">4</span> Click on any product to view its details page</li>
                            <li class="list-group-item border-0"><span class="step-number">5</span> Move items from wishlist to cart when ready to purchase</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card help-card h-100">
                    <div class="card-header">
                        How to Update Your Profile
                    </div>
                    <div class="card-body">
                        <ol class="list-group list-group-flush">
                            <li class="list-group-item border-0"><span class="step-number">1</span> Click on the profile icon in the navigation</li>
                            <li class="list-group-item border-0"><span class="step-number">2</span> View your account details and order history</li>
                            <li class="list-group-item border-0"><span class="step-number">3</span> Click "Edit Profile" to update your information</li>
                            <li class="list-group-item border-0"><span class="step-number">4</span> Save your changes</li>
                            <li class="list-group-item border-0"><span class="step-number">5</span> Manage your addresses in the addresses section</li>
                        </ol>
                    </div>
                </div>
            </div>

            <div class="col-md-6 mb-4">
                <div class="card help-card h-100">
                    <div class="card-header">
                        How to Track Your Order
                    </div>
                    <div class="card-body">
                        <ol class="list-group list-group-flush">
                            <li class="list-group-item border-0"><span class="step-number">1</span> Log into your account</li>
                            <li class="list-group-item border-0"><span class="step-number">2</span> Click on the profile icon</li>
                            <li class="list-group-item border-0"><span class="step-number">3</span> View your recent orders</li>
                            <li class="list-group-item border-0"><span class="step-number">4</span> Click on any order to view details and tracking information</li>
                            <li class="list-group-item border-0"><span class="step-number">5</span> Use the tracking number to follow your package</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Support -->
        <div class="row">
            <div class="col-12 text-center mb-4">
                <h2>Still Need Help?</h2>
                <p class="text-muted">Contact our support team for assistance</p>
            </div>

            <div class="col-md-8 mx-auto">
                <div class="card help-card contact-card">
                    <div class="card-body text-center p-4">
                        <i class="bi bi-headset help-icon" style="color: white;"></i>
                        <h3 class="card-title">Contact Our Support Team</h3>
                        <p class="card-text">Our customer service team is available to help you with any questions or concerns.</p>

                        <div class="row mt-4">
                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <i class="bi bi-telephone fs-4 text-primary"></i>
                                    <h5>Call Us</h5>
                                    <p>+234 123 456 7890</p>
                                    <small>Mon-Fri, 8am-6pm</small>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <i class="bi bi-envelope fs-4 text-primary"></i>
                                    <h5>Email Us</h5>
                                    <p>support@orangestores.com</p>
                                    <small>Response within 24 hours</small>
                                </div>
                            </div>

                            <div class="col-md-4 mb-3">
                                <div class="p-3 bg-light rounded">
                                    <i class="bi bi-chat-dots fs-4 text-primary"></i>
                                    <h5>Live Chat</h5>
                                    <p>Available on 24/7</p>
                                    <small>Mon-Fri, 9am-5pm</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Back to Top Button -->
    <a href="#" class="back-to-top">
        <i class="bi bi-arrow-up"></i>
    </a>

    <?php include './components/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            // FAQ toggle functionality
            const faqQuestions = document.querySelectorAll('.faq-question');
            faqQuestions.forEach(question => {
                question.addEventListener('click', () => {
                    const faqItem = question.parentElement;
                    faqItem.classList.toggle('faq-active');

                    const icon = question.querySelector('i');
                    if (faqItem.classList.contains('faq-active')) {
                        icon.className = 'bi bi-chevron-up';
                    } else {
                        icon.className = 'bi bi-chevron-down';
                    }
                });
            });

            // Back to top button
            const backToTopButton = document.querySelector('.back-to-top');
            window.addEventListener('scroll', () => {
                if (window.pageYOffset > 300) {
                    backToTopButton.classList.add('visible');
                } else {
                    backToTopButton.classList.remove('visible');
                }
            });

            backToTopButton.addEventListener('click', (e) => {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth'
                });
            });

            // Search functionality
            const searchInput = document.querySelector('.search-box input');
            const faqItems = document.querySelectorAll('.faq-item');

            searchInput.addEventListener('input', () => {
                const searchTerm = searchInput.value.toLowerCase();

                faqItems.forEach(item => {
                    const question = item.querySelector('.faq-question').textContent.toLowerCase();
                    const answer = item.querySelector('.faq-answer').textContent.toLowerCase();

                    if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                        item.style.display = 'block';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });

            // Category card clicks
            const categoryCards = document.querySelectorAll('.category-card');
            categoryCards.forEach(card => {
                card.addEventListener('click', () => {
                    const category = card.querySelector('h5').textContent;
                    alert(`Showing help articles for: ${category}`);
                    // In a real implementation, this would filter the content
                });
            });
        });
    </script>
</body>

</html>