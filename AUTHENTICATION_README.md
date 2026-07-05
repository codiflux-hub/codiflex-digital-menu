# Codeflex Digital Menu - Authentication & User Management System

## 📋 System Overview

This is a role-based authentication system with three user types:

### User Types:
- **0 = Master/Admin** - System administrator with full control
- **1 = Owner** - Shop owner/business manager
- **2 = Employee** - Staff member at a shop

---

## 🔧 Database Schema Setup

### Step 1: Update Existing Users Table

Run the SQL script from `schema_update_users.sql` to add the `user_type` field and create owner/employee tables.

```sql
ALTER TABLE `users` ADD COLUMN `user_type` TINYINT(1) NOT NULL DEFAULT 2;
```

### Step 2: Create New Tables

Three tables are created/used:
- **users** - Main authentication table (existing)
- **owners** - Business owner profiles (new)
- **employees** - Employee profiles (new)

---

## 👥 User Types & Roles

### Master Admin (user_type = 0)
**Database Fields:**
```
users table: user_type = 0, role = 'master'
No separate profile table needed
```

**Capabilities:**
- System administration
- View all shops and menus
- Manage all users
- Manage owners and employees
- View statistics
- Dashboard: master_dashboard.php

**Sample Login:**
- Username: `master_admin`
- Password: `admin123`

---

### Shop Owner (user_type = 1)
**Database Fields:**
```
users table: user_type = 1, role = 'shop_owner'
owners table: 
  - user_id (FK to users)
  - business_name
  - shop_id (FK to shops)
  - phone, email, pan_number, gst_number
  - address, city, state
  - status (1=active, 0=inactive)
```

**Capabilities:**
- Manage own shop
- Add/edit menu items
- Manage employees in their shop
- View shop statistics
- Dashboard: owner_dashboard.php

**Sample Login:**
- Username: `owner_abc`
- Password: `admin123`

---

### Employee (user_type = 2)
**Database Fields:**
```
users table: user_type = 2, role = 'employee'
employees table:
  - user_id (FK to users)
  - owner_id (FK to owners)
  - shop_id (FK to shops)
  - employee_name
  - phone, email
  - designation (Manager, Chef, Waiter, etc)
  - status (1=active, 0=inactive)
```

**Capabilities:**
- View shop menu
- View assigned shop details
- Limited operational tasks
- Dashboard: employee_dashboard.php

**Sample Login:**
- Username: `employee_john`
- Password: `admin123`

---

## 🔐 Authentication Flow

### 1. Login Process (`login.php` → `login_process.php`)

```
User submits credentials
    ↓
Verify username exists → Verify password → Check if active
    ↓
Load user_type → Set session variables
    ↓
Redirect based on user_type:
  - user_type=0 → master_dashboard.php
  - user_type=1 → owner_dashboard.php
  - user_type=2 → employee_dashboard.php
```

### 2. Session Variables Set

```php
$_SESSION['user_id']        // User ID
$_SESSION['username']       // Username
$_SESSION['role']           // Role string (master/shop_owner/employee)
$_SESSION['user_type']      // User type number (0/1/2)
$_SESSION['is_master']      // true if master
$_SESSION['is_owner']       // true if owner
$_SESSION['is_employee']    // true if employee
$_SESSION['shop_id']        // Shop ID (if owner/employee)
$_SESSION['owner_id']       // Owner ID (if employee)
$_SESSION['employee_id']    // Employee ID (if employee)
```

---

## 📝 Registration System

### Registration Types

#### Employee Registration
**Form:** `register.php` (Employee tab)

**Required Fields:**
- Full Name
- Email (optional)
- Phone
- Designation (Manager, Chef, Waiter, etc)
- Shop (required)
- Username (unique)
- Password (min 6 chars)
- Confirm Password

**Creates:**
1. User account in `users` table with user_type=2
2. Employee profile in `employees` table

#### Owner Registration
**Form:** `register.php` (Owner tab)

**Required Fields:**
- Business Name
- Email
- Phone
- PAN Number (optional)
- GST Number (optional)
- Address
- City
- State
- Username (unique)
- Password (min 6 chars)
- Confirm Password

**Creates:**
1. User account in `users` table with user_type=1
2. Owner profile in `owners` table

---

## 🔑 Password Management

### Password Hashing
All passwords are hashed using **bcrypt** (PASSWORD_DEFAULT):

```php
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);
password_verify($inputPassword, $hashedPassword);
```

### Generate Hashed Password (for manual inserts)
```php
<?php
$password = "your_password";
echo password_hash($password, PASSWORD_DEFAULT);
?>
```

---

## 📊 Sample Data

Insert sample data from `sample_data.sql`:

```sql
-- Creates:
-- 1 Master Admin
-- 4 Shop Owners (one per shop)
-- 4 Shops
-- 4 Brands
```

All use password: `admin123`

---

## 🗂️ File Structure

```
login.php                      # Login form (all users)
login_process.php             # Login handler
logout.php                    # Logout handler
register.php                  # Registration form (Employee/Owner)
register_process.php          # Registration handler

master_dashboard.php          # Master admin dashboard
owner_dashboard.php           # Owner dashboard
employee_dashboard.php        # Employee dashboard

schema_update_users.sql       # Database schema updates
sample_data.sql               # Sample data for testing
```

---

## 🔍 Session Protection

Add this to protect pages:

```php
<?php
session_start();

// Check if logged in
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check specific role (example for owner only)
if ($_SESSION['user_type'] != 1) {
    header('Location: login.php?error=unauthorized');
    exit;
}
?>
```

---

## 🧪 Testing

### Test Master Login:
- Username: `master_admin`
- Password: `admin123`
- Expected: master_dashboard.php

### Test Owner Login:
- Username: `owner_abc`
- Password: `admin123`
- Expected: owner_dashboard.php

### Test Employee Login:
- Username: `employee_john`
- Password: `admin123`
- Expected: employee_dashboard.php

---

## 📑 Status Fields

### User Status (users.status)
- `1` = Active
- `0` = Inactive

### Owner/Employee Status (owners.status / employees.status)
- `1` = Active
- `0` = Inactive

**Note:** Users must have status=1 to login successfully.

---

## ⚙️ Configuration

All database configuration is in `sql_configration.php`:

```php
$servername = "localhost";
$username = "root";      // MySQL user
$password = "";          // MySQL password
$dbname = "codeflex";    // Database name
```

---

## 🚨 Security Notes

1. **Password Hashing:** All passwords are bcrypt hashed
2. **Session Protection:** Always check $_SESSION before accessing protected pages
3. **SQL Injection:** All queries use prepared statements
4. **Username Uniqueness:** Database enforces unique usernames
5. **Active Status Check:** Inactive accounts cannot login

---

## 📞 Support

For issues or questions, refer to the dashboards after successful login.

---

**Last Updated:** 2026-07-01
**System Version:** 1.0
