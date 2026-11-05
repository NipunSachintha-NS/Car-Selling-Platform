# 🚗 AutoMart – Car Selling Platform

## 📌 Overview
**AutoMart** is a full-stack web platform for a vehicle showroom in Sri Lanka. Customers can browse inspected vehicles, filter stock, chat with an AI showroom assistant and send viewing inquiries. Staff manage vehicles, photos and customer leads from a secure ERP workspace.

## 🛠️ Features
- 🔍 **Smart Inventory Search** - Filter by keyword, brand, fuel type, transmission and budget (LKR).
- 🚘 **Vehicle Details** - Full specs, features, photos and a viewing request form.
- 🤖 **AI Showroom Assistant** - Chat to find cars ("hybrid SUV under 150 lakhs"), ask follow-ups ("price of that car") and get buying guidance.
- 📩 **Inquiry & Lead Management** - Customer inquiries go to staff, who track them as New → Contacted → Closed.
- 🧑‍💼 **Staff ERP Dashboard** - Add, edit and delete vehicles, upload images and view stock and lead stats.
- 💬 **WhatsApp Action** - Contact the showroom directly about a vehicle.
- 🔒 **Secure Staff Login** - Token-based authentication with Laravel Sanctum.
- 📱 **Responsive Design** - Works on desktop, tablet and mobile.

## 🏗️ Tech Stack
- **Frontend:** Next.js 16, React 19, Tailwind CSS 4
- **Backend:** Laravel 13 (PHP 8.3+), REST API
- **Database:** SQLite (MySQL / PostgreSQL supported)
- **Authentication:** Laravel Sanctum (Bearer Token)

## 🚀 Installation
To run the project locally, follow these steps:

```sh
# Clone the repository
git clone https://github.com/NipunSachintha-NS/Car-Selling-Platform.git

# Navigate to the project directory
cd Car-Selling-Platform
```

**Backend (Laravel)**
```sh
cd backend
composer install
cp .env.example .env          # Windows: copy .env.example .env
php artisan key:generate
php artisan migrate --seed    # creates tables + admin user
php artisan storage:link      # enables image uploads
php artisan serve             # http://127.0.0.1:8000
```

**Frontend (Next.js)** – open a second terminal
```sh
cd frontend
npm install
cp .env.example .env.local    # Windows: copy .env.example .env.local
npm run dev                   # http://localhost:3000
```

Make sure `frontend/.env.local` points to your backend, then restart `npm run dev` if you change it:
```env
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000
API_URL=http://127.0.0.1:8000
```

## 🔑 Staff Login
Click **Staff ERP Portal** in the footer, or open `/admin/login`.

| Email | Password |
|-------|----------|
| `admin@automart.lk` | `Admin@1234` |

> ⚠️ Change this password before deploying. It is set in `backend/database/seeders/DatabaseSeeder.php`.
> The seeder only creates the admin user, so add your first vehicles from `/admin/vehicles`.

## 📂 Project Structure
```
Car-Selling-Platform/
├── backend/     # Laravel API (controllers, models, migrations, tests)
└── frontend/    # Next.js app (pages, components, API helpers)
```

## 🔌 API Endpoints
Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Access | Description |
|--------|----------|--------|-------------|
| POST | `/login` | Public | Staff login, returns a token |
| GET | `/vehicles` | Public | List and filter vehicles |
| GET | `/vehicles/{id}` | Public | Vehicle details |
| POST | `/inquiries` | Public | Send a customer inquiry |
| POST | `/ai/chat` | Public | AI assistant chat |
| POST/PUT/DELETE | `/vehicles` | Staff | Manage vehicles |
| POST | `/upload` | Staff | Upload a vehicle image |
| GET | `/inquiries` | Staff | List leads |
| PATCH | `/inquiries/{id}/status` | Staff | Update lead status |

## 🧪 Testing
```sh
cd backend
composer test
```

## 🩺 Troubleshooting
- **"Unable to load inventory"** → the API URL in `frontend/.env.local` doesn't match the running backend. Fix it and restart `npm run dev`.
- **Images not loading** → run `php artisan storage:link`.
- **Footer portal goes straight to the dashboard** → you are still signed in. Log out inside the ERP.

<!--
## 🎨 Screenshots
Add screenshots to docs/screenshots/ and uncomment:

![Home](docs/screenshots/home.png)
![Inventory](docs/screenshots/inventory.png)
![AI Assistant](docs/screenshots/assistant.png)
![ERP Dashboard](docs/screenshots/admin.png)
-->

## Thank you for visiting the repository! Feel free to explore and share feedback 🌟
