# University Specialization Decision Support System (WSM)

A lightweight web-based Decision Support System (DSS) developed for the **3rd Year Licence (3LMD) Computer Science** coursework at **University of 8 May 1945 – Guelma**, designed to evaluate and rank university specializations using the **Weighted Sum Model (WSM)**.

## Features
- **Data Management:** Manage students, academic specializations (AI, Cybersecurity, Data Science, Information Systems & Software Engineering), and evaluation criteria.
- **Weighted Criteria Configuration:** Configure criteria weights (summing to `1.00`) and define optimization types (Maximize/Benefit vs. Minimize/Cost).
- **WSM Evaluation & Visualization:** Automatic matrix normalization, WSM score calculation, and visual charts.

## Project Structure
- `index.php` — Main application interface, data management forms, WSM calculation logic, and results visualization.
- `db.php` — MySQL database connection configuration.
- `dss_university.sql` — Database schema and sample data exported from MySQL (`dss_university`).

## Tech Stack
- **Backend:** PHP
- **Database:** MySQL
- **Frontend:** HTML5, CSS3, JavaScript

## How to Run Locally
1. Place the project folder inside your local server directory (e.g., `htdocs` in **XAMPP**).
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin**, create a database (e.g., `dss_university`), and import `dss_university.sql`.
4. Verify the database connection settings in `db.php`.
5. Open your browser and go to `http://localhost/your-folder-name/index.php`.
