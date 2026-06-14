# Project Organization Guide

This document explains the architectural structure of the **AI Study Notes & Quiz Generator** project. The project has been refactored from a flat structure into a modular, organized directory system to improve maintainability, security, and scalability.

## 📂 Directory Structure

```text
C:\xampp\htdocs\karan\
├── assets/                  # Static frontend assets
│   ├── css/                 # Global stylesheets (style.css)
│   ├── js/                  # Frontend logic (theme.js)
│   └── img/                 # Images, logos, and icons
│
├── components/              # Reusable UI partials (PHP Includes)
│   ├── background.php       # The animated background wrapper
│   └── navbar.php           # The main navigation and mobile drawer
│
├── config/                  # Configuration & Environment settings
│   ├── db.php               # Database connection and initialization
│   └── config.php           # API keys and global constants
│
├── core/                    # Backend business logic & Helpers
│   ├── auth_check.php       # Session security guard
│   ├── api_helper.php       # AI API integration logic
│   ├── process_note.php     # Note parsing and generation processor
│   ├── save_score.php       # Quiz result storage endpoint
│   └── delete_note.php      # Record deletion handler
│
├── docs/                    # Project documentation & Requirements
│   ├── database.md          # Database schema documentation
│   └── requirement.md       # Functional/Non-functional requirements
│
└── (Root)                   # Public-facing page views
    ├── index.php            # Entry point (Redirects to login)
    ├── dashboard.php        # User main hub
    ├── login.php / register.php
    └── ... (other view files)
```

## 🚀 Key Improvements

### 1. DRY (Don't Repeat Yourself)
By extracting the **Navbar** and **Background** into the `components/` folder, we eliminated over 1,500 lines of duplicated HTML. 
* **Benefit:** Changing a link in the navbar once now updates it across every single page automatically.

### 2. Separation of Concerns
We separated **View** (HTML in root), **Logic** (PHP in `core/`), and **Configuration** (Credentials in `config/`).
* **Benefit:** It is much easier to debug backend errors without sifting through hundreds of lines of HTML.

### 3. Organized Assets
Static files are no longer cluttering the root directory.
* **Benefit:** Standardizes pathing and makes it easier to implement versioning or CDN caching in the future.

### 4. Scalability
This structure follows professional PHP conventions. If you want to add new features (like a "User Profile" or "Admin Panel"), you can simply add new files to the appropriate folders without making the project messy.

## 🛠 Maintenance Tips
* **Adding a new page:** Include `components/background.php` and `components/navbar.php` at the top of your new file to keep the UI consistent.
* **Changing DB settings:** Only edit `config/config.php`.
* **Pathing:** When requiring files from `core/` inside a root file, use `require_once 'core/filename.php'`. Inside `core/` files, use `../` to reach other directories.

