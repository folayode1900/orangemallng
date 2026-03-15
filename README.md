# 🛒 OrangeMallNG — Nigerian E-Commerce Platform

> A modern, full-featured Nigerian e-commerce web application for buying and selling products online. Built with a scalable backend, secure architecture, and a fully responsive user interface.

🌐 **Live Site:** [orangemallng.com](https://orangemallng.com)  
📍 **Location:** Abuja, Nigeria  
👨‍💻 **Developer:** [Isiaka Ibrahim](https://portfolio-isiaka-ibrahim.vercel.app/)

---

## 📌 About The Project

OrangeMallNG is a production-grade e-commerce platform built for the Nigerian market. It features a powerful Content Management System (CMS) dashboard that gives administrators full control over every aspect of the platform — from product listings to payments, shipping, advertisements, and blog content.

Whether you're a buyer browsing products or a seller managing your store, OrangeMallNG provides a seamless, secure, and modern shopping experience.

---

## ✨ Features

### 🛍️ Customer Facing
- Browse and search products by category and sub-category
- Product detail pages with images, descriptions and pricing
- Shopping cart and checkout flow
- Secure order placement and payment
- Order tracking and history
- Fully responsive on mobile, tablet and desktop

### ⚙️ Admin CMS Dashboard
- **Categories** — Create and manage product categories
- **Sub-Categories** — Organize products under nested sub-categories
- **Products** — Add, edit, delete and manage product listings
- **Orders** — View, process and manage customer orders
- **Payments** — Track and manage payment transactions
- **Shipping** — Manage shipping zones, rates and delivery status
- **Advertisement** — Manage banner ads and promotional content
- **Blog** — Create and publish blog posts and articles
- **Users** — Manage customer and admin accounts
- **Dashboard Analytics** — Overview of sales, orders and revenue

---

## 🛠️ Built With

| Technology | Purpose |
|---|---|
| PHP | Backend language |
| MySQL | Database |
| HTML5 / CSS3 | Frontend structure & styling |
| JavaScript | Frontend interactivity |
| Bootstrap | Responsive UI framework |

---

## 📁 Project Structure

```
orangemallng/
├── admin/              # CMS Dashboard (admin panel)
│   ├── categories/     # Category management
│   ├── products/       # Product management
│   ├── orders/         # Order management
│   ├── payments/       # Payment management
│   ├── shipping/       # Shipping management
│   ├── ads/            # Advertisement management
│   └── blog/           # Blog management
├── assets/             # Images, CSS, JS files
├── includes/           # Reusable PHP components
├── config/             # Database and app configuration
├── pages/              # Customer-facing pages
└── index.php           # Application entry point
```

---

## 🚀 Getting Started

To run this project locally:

### Prerequisites
- PHP 8.0 or higher
- MySQL 5.7 or higher
- XAMPP or WAMP (recommended for local development)

### Installation

```bash
# Clone the repository
git clone https://github.com/bryhmo/orangemallng.git

# Move to project directory
cd orangemallng
```

1. Copy the project folder to your XAMPP/WAMP `htdocs` directory
2. Import the database:
   - Open **phpMyAdmin**
   - Create a new database called `orangemallng`
   - Import the `.sql` file from the `/database` folder
3. Configure your database connection in `config/db.php`:
```php
<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'orangemallng');
?>
```
4. Start Apache and MySQL from XAMPP/WAMP Control Panel
5. Visit `http://localhost/orangemallng` in your browser ✅

---

## 💳 Payment Integration

OrangeMallNG supports Nigerian payment gateways for seamless local transactions:
- **Flutterwave** — Cards, bank transfer, USSD
- **Paystack** — Cards, bank transfer, USSD

---

## 🔐 Security Features

- Password hashing for user accounts
- SQL injection prevention
- XSS protection
- Secure admin authentication
- Session management

---

## 🌍 Deployment

- **Live URL:** [orangemallng.com](https://orangemallng.com)
- **Server:** cPanel / Shared Hosting
- **Database:** MySQL (production)

---

## 👨‍💻 Developer

**Isiaka Ibrahim** — Full Stack Developer & Lecturer

- 🌐 Portfolio: [portfolio-isiaka-ibrahim.vercel.app](https://portfolio-isiaka-ibrahim.vercel.app/)
- 💼 LinkedIn: [linkedin.com/in/techwithbrymo](https://www.linkedin.com/in/techwithbrymo)
- 🐙 GitHub: [github.com/bryhmo](https://github.com/bryhmo)
- 📱 WhatsApp: [+234 703 944 3182](https://wa.me/2347039443182)

---

## 📄 License

This project is proprietary software. All rights reserved.  
Built and deployed for **OrangeMallNG**, Abuja, Nigeria 🇳🇬.

---

⭐ If you found this helpful or want to collaborate, feel free to reach out!
