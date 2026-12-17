# 🚗 AutoMart – Car Selling Platform

## 📌 Overview
**AutoMart** is a full-stack web platform for a vehicle showroom in Sri Lanka. Customers can browse inspected vehicles, filter stock, chat with an AI showroom assistant and send viewing inquiries. Staff manage vehicles, photos and customer leads from a secure ERP workspace.

## 🛠️ Features
- 🔍 **Smart Inventory Search** - Filter by keyword, brand, fuel type, transmission and budget (LKR).
- 🚘 **Vehicle Details** - Full specs, features, photos and a viewing request form.
- 🤖 **AI Showroom Assistant** - Chat to find cars ("hybrid SUV under 150 lakhs"), ask follow-ups ("price of that car") and get buying guidance.
- 💳 **Card Payment** - Buy a car online with Visa or Mastercard through PayHere.
- 📩 **Inquiry & Lead Management** - Customer inquiries go to staff, who track them as New → Contacted → Closed.
- 🧑‍💼 **Staff ERP Dashboard** - Add, edit and delete vehicles, upload images and view stock and lead stats.
- 💬 **WhatsApp Action** - Contact the showroom directly about a vehicle.
- 🔒 **Secure Staff Login** - Token-based authentication with Laravel Sanctum.
- 👤 **Customer Accounts** - Sign in with email and password or Google before buying, with password reset by email.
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

## 👤 Customer Accounts
Customers must sign in before buying, with email and password or with Google. They cannot open the staff area.

**Password reset emails:** by default emails are only written to `backend/storage/logs/laravel.log`. To really send them, set these in `backend/.env` (Gmail example, using a Google [app password](https://myaccount.google.com/apppasswords)):
```env
FRONTEND_URL=http://localhost:3000     # the address customers open; reset links go here
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=you@gmail.com
MAIL_PASSWORD=your-app-password
MAIL_FROM_ADDRESS=you@gmail.com
```

**Google sign-in** (optional; the button is hidden until this is set):

1. In the [Google Cloud Console](https://console.cloud.google.com/auth/clients), create a client of type **Web application**.
2. Under **Authorized JavaScript origins**, add `http://localhost` and the exact address you open, e.g. `http://localhost:3000`. Add your website's `https://` address when you go live.
3. Copy the client ID into both files, then restart the backend and frontend:

```env
# backend/.env
GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com

# frontend/.env.local
NEXT_PUBLIC_GOOGLE_CLIENT_ID=xxxx.apps.googleusercontent.com
```

No client secret is needed.

## 💳 Card Payments (PayHere)
**Buy now** → sign in → buyer details → PayHere card page → the order is marked paid and the car is marked Sold. Staff see orders at `/admin/orders`.

To try it locally without a PayHere account, set `PAYHERE_FAKE=true` in `backend/.env`. Card `4111 1111 1111 1111` is approved and `4000 0000 0000 0002` is declined.

To take real payments, set these in `backend/.env`:
```env
APP_ENV=production
APP_URL=https://your-public-api        # PayHere sends results to APP_URL/api/payhere/notify
FRONTEND_URL=https://your-website
PAYHERE_MERCHANT_ID=
PAYHERE_MERCHANT_SECRET=
PAYHERE_SANDBOX=false
PAYHERE_FAKE=false
```

## 📂 Project Structure
```
Car-Selling-Platform/
├── backend/     # Laravel API (controllers, models, migrations, tests)
└── frontend/    # Next.js app (pages, components, API helpers)
```

## 🎨 Screenshots
Add screenshots to docs/screenshots/ and uncomment:

![Home](docs/screenshots/home.png)
![Inventory](docs/screenshots/inventory.png)
![AI Assistant](docs/screenshots/assistant.png)
![ERP Dashboard](docs/screenshots/admin.png)
-->

## Thank you for visiting the repository! Feel free to explore and share feedback 🌟
