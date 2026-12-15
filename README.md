# KOPUMPSA Inventory Management System

A web-based **Retail Store Inventory Management System** for **KOPUMPSA**, the Computing Faculty Co-op (Koperasi Fakulti Komputeran) at Universiti Malaysia Pahang Al-Sultan Abdullah (UMPSA). It centralises product, stock, supplier and expiry-date records in one place.

> Group project for **Software Quality Assurance (BCS3263)**, Semester I 2026/2027.

## The problem

KOPUMPSA tracked its stock with separate, manually maintained records. Stock levels were hard to keep current, low-stock and out-of-stock items were slow to spot, supplier details were scattered across files, and nobody could easily see which products were close to expiry. Manual recording also invites errors, so the recorded stock and the real stock drift apart.

## The solution

A centralised system where staff can manage products, record stock movements, keep supplier records and monitor expiry dates, with reports to support restocking decisions.

## Modules

| Module | What it does | Team member |
|---|---|---|
| Product Management | Add, view, update, delete, search and filter products (name, code, category, price, description, availability, minimum stock level) | Jayasri a/p Thamilselvam |
| Stock and Inventory Management | Record incoming and outgoing stock by batch, view current quantities, set minimum levels, flag low-stock and out-of-stock products, with summary counts | Ainul Mardhiah binti Mohd Arshad |
| Supplier Management | Add, view, update, delete and search suppliers (contact person, phone, email, address, status) and the products each supplies | Nur Damia Safiah binti Ghazali |
| Expiry Date Monitoring and Inventory Reporting | Manage expiry dates for stock batches, monitor expiry status, generate current-stock, low-stock and expiry reports | Mohamad Fahmi bin Mohd Razali |

Every module supports full CRUD (create, read, update, delete), plus search and filtering.

## Tech stack

- **Framework:** Laravel
- **Database:** MySQL
- **Frontend:** Blade templates, CSS, JavaScript
- **Local environment:** XAMPP
- **Version control:** Git and GitHub

## Software quality assurance

Because the course is about quality, each member planned and tested their module against chosen quality attributes (ISO/IEC 25010), with test cases and recorded results.

| Team member | Quality attributes |
|---|---|
| Mohamad Fahmi bin Mohd Razali | Functional correctness, reliability, performance efficiency |
| Jayasri a/p Thamilselvam | Functional suitability, usability, performance efficiency |
| Ainul Mardhiah binti Mohd Arshad | Functional suitability, usability, compatibility |
| Nur Damia Safiah binti Ghazali | Security (confidentiality), functional suitability, performance efficiency |

Each member's work covers a Software Quality Assurance Plan, quality attribute scenarios with the tactics used, implementation, test cases and results.
