# 💊 Pharmacy Management System (Dehmad)

A comprehensive pharmacy management system built with React and PHP for managing medicines, prescriptions, and inventory.

## 🛠️ Technologies

- **Frontend:** React 18, Ant Design, Recharts, Vite
- **Backend:** PHP 8, PDO, MySQL
- **Server:** XAMPP (Apache + MySQL)

## 🚀 Installation

### Prerequisites
- XAMPP installed on your system
- Web browser (Chrome/Firefox recommended)

### Steps

1. **Download & Extract**
   - Download the project ZIP or clone the repository
   - Extract to: `C:\xampp\htdocs\pharmacy-system`

2. **Start XAMPP**
   - Open XAMPP Control Panel
   - Start **Apache** and **MySQL**

3. **Setup Database**
   - Open phpMyAdmin: http://localhost/phpmyadmin
   - Create database: `pharmacy_db`
   - Import `database.sql` file

4. **Access Application**
   - Open browser and visit: http://localhost/pharmacy-system

## 🔐 Default Login

| Role | Username | Password |
|------|----------|----------|
| Admin | admin | admin123 |
| Technician | tech1 | tech123 |

## ✨ Features

- **Authentication** - Role-based access (Admin & Technician)
- **Medicine Management** - Full CRUD operations
- **Batch Tracking** - Manage medicine batches with expiry dates
- **Shelf Inventory** - Real-time stock management with capacity tracking
- **Prescription System** - Register and print patient prescriptions
- **Smart Alerts** - Low stock, zero stock, and expiry warnings
- **Dashboard** - Visual statistics and charts
- **Responsive Design** - Works on all devices


## ⚙️ Configuration

Database settings are in `api/config/database.php`:
- Host: `localhost`
- Database: `pharmacy_db`
- Username: `root`
- Password: *(empty)*

## 👨‍💻 Developer

**[amiraeone]**
Software Engineering Student

---

*Built with React, PHP & MySQL*

##  Project Structure
