# CoinSwitch — PHP + MySQL Setup

## 1. Database (phpMyAdmin / XAMPP)

1. Start **Apache** and **MySQL** in XAMPP.
2. Open **phpMyAdmin** → http://localhost/phpmyadmin
3. **Import** file: `database/schema.sql`
4. Database name: `coinswitch_db`

## 2. API config

```text
api/config.local.php.example  →  copy to  →  api/config.local.php
```

Edit `api/config.local.php` if your MySQL password is not empty:

```php
define('DB_USER', 'root');
define('DB_PASS', '');  // your password
```

## 3. Run PHP API

**Option A — XAMPP**

Copy project folder to `C:\xampp\htdocs\coinswitch-react`  
API URL: `http://localhost/coinswitch-react/api/health.php`

**Option B — PHP built-in server** (project root folder)

```bash
php -S 127.0.0.1:8080
```

Test: http://127.0.0.1:8080/api/health.php

## 4. Run React frontend

```bash
npm install
npm run dev
```

Vite proxies `/api` → `http://127.0.0.1:8080` (see `vite.config.js`).

Open: http://localhost:5173

## Demo login

| Field    | Value      |
|----------|------------|
| Username | `demo`     |
| Password | `password` |

## API endpoints

| File | Method | Description |
|------|--------|-------------|
| `login.php` | POST | Login |
| `register.php` | POST | Register |
| `logout.php` | POST | Logout |
| `get_spot_balance.php` | GET | Spot balances |
| `update_freeze.php` | POST | Freeze / unfreeze |
| `recharge.php` | GET/POST | INR recharge |
| `withdraw.php` | GET/POST | INR withdraw |
| `get_profile.php` | GET | User profile |
| `health.php` | GET | DB connection test |

---

## Hindi (संक्षिप्त)

1. XAMPP में MySQL + Apache चालू करें  
2. phpMyAdmin में `database/schema.sql` import करें  
3. `api/config.local.php` बनाएं (example से copy)  
4. Terminal: `php -S 127.0.0.1:8080` (project folder में)  
5. दूसरा terminal: `npm run dev`  
6. Login: **demo** / **password**
