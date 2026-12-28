# Tekpup — Symfony 7.4 E-Commerce Platform

A full-stack e-commerce web application built with **Symfony 7.4**, **PHP 8.2+**, **Doctrine ORM**, **Twig**, and **PostgreSQL**.

---

## Features Implemented

### Storefront
- **Homepage** (`/`): Hero section, category showcase, featured products, and new arrivals.
- **Catalog** (`/shop`): Search (`q`), category filter, brand filter, and sorting (`newest`, `price_asc`, `price_desc`, `name`).
- **Product Detail** (`/product/{slug}`): Product imagery, brand & category metadata, stock status, add-to-bag form, and related products.
- **Shopping Cart** (`/cart`): Persistent DB-backed cart (`shopping_cart` / `cart_item`), quantity updates with stock validation, item removal, and promo code (`Coupon`) application.
- **Checkout & Confirmation** (`/checkout`, `/order/{number}`): Saved address pre-fill, shipping validation, Cash on Delivery workflow, stock decrement, order line snapshots, and confirmation summary.

### Customer Account (`/account`, `/login`, `/register`)
- Registration with password hashing (`UserPasswordHasherInterface`) and CSRF protection.
- Profile name updates, saved shipping addresses (add & delete with ownership verification), and order history.

### Administration Studio (`/admin`, protected by `ROLE_ADMIN`)
- **Dashboard** (`/admin`): Gross sales (excluding cancelled orders), pending order count, product/customer/brand/active-coupon counts, and recent orders.
- **4 Complete CRUD Modules (excluding User)**:
  1. **Products** (`/admin/products`): Create, list, edit (`/admin/products/{id}/edit`), delete, and **real image file upload** (`ImageUploadService` with MIME, extension, 5 MB size validation, unique filenames, and preview/replacement/deletion).
  2. **Categories** (`/admin/categories`): Create, list, inline edit, and delete (guarded against deleting categories with existing products).
  3. **Brands** (`/admin/brands`): Create, list, inline edit, and delete (unlinks products cleanly).
  4. **Coupons** (`/admin/coupons`): Create, list, inline edit, and delete (percentage or fixed TND discount, minimum order amount, usage limit, expiration date).
- **Order Management** (`/admin/orders`): View all orders and update order status (`pending`, `processing`, `shipped`, `delivered`, `cancelled`).
- **Customer Management** (`/admin/customers`): View registered customers and roles.

---

## Local Setup & Database Configuration

### 1. Prerequisites
- PHP 8.2+ with `pdo_pgsql`, `ctype`, `iconv`, `fileinfo` extensions enabled
- Composer
- PostgreSQL 16 (or compatible)

### 2. Configure `.env.local`
Create `.env.local` in the project root (never commit this file to Git):

```env
APP_ENV=dev
APP_SECRET=replace_with_a_random_32_char_hex_string
DATABASE_URL="postgresql://postgres:YOUR_PASSWORD@127.0.0.1:5432/tekpup_db?serverVersion=16&charset=utf8"
```

You can generate a secure `APP_SECRET` with:
```bash
php -r "echo bin2hex(random_bytes(16)) . PHP_EOL;"
```

### 3. Create the Database & Run Migrations
```bash
php bin/console doctrine:database:create --if-not-exists
php bin/console doctrine:migrations:migrate
```

This applies:
- `Version20261128000100`: `shop_user`, `category`, `product`, `customer_address`, `shopping_cart`, `cart_item`, `customer_order`, `order_item`
- `Version20261128000200`: `brand`, `coupon`, `product.brand_id`, and `customer_order` coupon/discount columns

### 4. Create an Admin User
1. Register a normal account at `/register`.
2. Promote that user to `ROLE_ADMIN` in PostgreSQL:
   ```sql
   UPDATE shop_user SET roles = '["ROLE_ADMIN"]' WHERE email = 'admin@example.com';
   ```

### 5. Run the Application
```bash
php -S 127.0.0.1:8000 -t public
```
Then open `http://127.0.0.1:8000` in your browser.

### 6. Run Tests
```bash
php bin/phpunit
```

---

## Security Measures
- **XSS**: Twig auto-escaping across all templates.
- **SQL Injection**: Doctrine ORM & QueryBuilder with bound parameters.
- **CSRF**: Tokens verified on login, registration, cart actions, coupon actions, checkout, address management, and all admin POST actions.
- **Authorization**: `^/admin` restricted to `ROLE_ADMIN` in `config/packages/security.yaml`; customer orders and addresses strictly scoped to the authenticated user.
- **File Uploads**: Server-side MIME type (`image/jpeg`, `image/png`, `image/webp`, `image/gif`), extension, and size (5 MB max) validation with slugged unique filenames stored in `public/uploads/products/`.

---

## Git Collaboration (2-Person Team)
- `.env.local` and `public/uploads/products/*` are excluded via `.gitignore`.
- Each team member should configure their own Git identity before committing:
  ```bash
  git config user.name "Member Name"
  git config user.email "member@university.edu"
  ```
