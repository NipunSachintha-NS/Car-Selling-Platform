# 🚗 AutoMart – Car Selling Platform

## 📌 Overview
**AutoMart** is a full-stack web platform for a car showroom in Sri Lanka. Customers browse inspected cars, filter the stock, chat with an AI showroom assistant, book viewings and buy a car online by card. Staff manage cars, photos, customer inquiries and card orders from their own dashboard.

## 🛠️ Features

### 🚘 For buyers
- 🏠 **Landing page** – Quick search by brand, fuel and budget that shows how many cars match, body type shortcuts, popular brands, the latest cars, a three-step buying guide, client reviews and a "Selling your car?" section.
- 🔍 **Inventory search** – Filter by keyword, brand, body type, fuel, transmission and maximum budget (LKR).
- 📸 **Car details** – Photo gallery, full specs and features, plus **Buy now**, **Book a viewing** and a WhatsApp button with a ready-made message about the car.
- 🧰 **Services page** – Car sourcing, 180-point inspection, insurance, leasing, RMV registration, hybrid and EV battery care, valuation and auction sheet checks, and extended warranty, with the four-step buying process.
- 📩 **Contact page** – Inquiry form with a subject, plus the showroom's address, opening hours and phone numbers.
- 🎨 **Design** – Black and red theme, Host Grotesk and Anybody fonts, photo banners on the inner pages, and layouts that work on desktop, tablet and mobile.

### 🤖 AI showroom assistant
A chat window on the public pages that answers from the cars in stock and the showroom's details. It runs on rules in the backend, so it needs no outside AI service or API key.
- 💬 **Plain requests** – "hybrid SUV under 150 lakhs", "7 seater diesel" or "Toyota outside Colombo". Budgets work in lakhs, millions or rupees.
- 🇱🇰 **Singlish** – Understands Sinhala typed in English letters, such as "sunroof thiyenawada" or "heta enna puluwanda 9ta".
- 🔁 **Follow-ups** – "only Toyota", "cheaper?" and "show me more" build on the last search. Questions like "is it safe?" or "how many seats?" answer about the car on screen.
- ⚖️ **Comparisons** – "compare the first two" compares cars and says which suits a family, city driving or long trips.
- 🎯 **Closest matches** – When nothing fits, it shows the nearest cars and says what each one misses.
- 🕘 **Showroom questions** – Address, directions, opening hours ("are you open now?", "are you open at 4pm on sunday"), payment, documents, delivery and booking a viewing.
- 🛡️ **Safety** – Refuses fraud such as fake payments, using other people's cards, forged papers, tax dodges, hiding accident damage and requests for other customers' details. Warns about scams such as payment links by SMS, requests for OTP codes and payments into personal bank accounts.
- ⏱️ **Limits** – 30 messages a minute per visitor and 1,000 characters per message.

### 💳 Accounts and card payments
- 👤 **Customer accounts** – Register and sign in with email and password or with Google, with password reset by email.
- 🔐 **Sign in to buy** – Pressing **Buy now** sends signed-out visitors to the sign-in page, then straight on to checkout.
- 💳 **PayHere checkout** – Buyer details, then payment by Visa or Mastercard on PayHere's own page. AutoMart never sees or stores card numbers.
- ✅ **Automatic sale** – When PayHere confirms the payment, the order is marked paid, the car is marked Sold and the buyer sees their order number.
- ⏳ **No double sales** – An unpaid order holds its car for 15 minutes, so two buyers can't pay for the same car.
- 🧹 **Focused pages** – Sign-in and checkout pages hide the menu and footer.

### 🧑‍💼 For staff
- 📊 **Dashboard** – Total stock, new leads, active pipeline, stock value, lead conversion rate and recent inquiries.
- 🚗 **Car management** – Add, edit and delete cars, upload a cover photo and gallery photos, and set each car as Available, Reserved or Sold.
- 📥 **Inquiries desk** – Inquiries from car pages and the contact page, tracked as New → Contacted → Closed.
- 🧾 **Card orders** – Every online order with its buyer, car, amount and payment status.

### 🔒 Security
- 🪪 **Token sign-in** – Laravel Sanctum bearer tokens for customers and staff.
- 🚧 **Separate staff area** – The staff API and pages only accept staff accounts. Customers can't open them.
- 🐢 **Rate limits** – On sign-in, registration, password reset, checkout and the AI chat.

## 🏗️ Tech Stack
- **Frontend:** Next.js 16, React 19, TypeScript, Tailwind CSS 4
- **Backend:** Laravel 13 (PHP 8.3+), REST API
- **Database:** SQLite (MySQL / PostgreSQL supported)
- **Authentication:** Laravel Sanctum (bearer tokens), Google Identity Services
- **Payments:** PayHere
- **Tests:** PHPUnit feature tests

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
php artisan migrate --seed    # creates tables and the staff account
php artisan db:seed --class=VehicleSeeder   # optional: 3 sample cars (replaces all cars)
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

## 🧑‍💼 Staff Area
Open `http://localhost:3000/admin/login` and sign in with the account the seeder creates:

| Email | Password |
| --- | --- |
| `admin@automart.lk` | `Admin@1234` |

Change this password before going live.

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

## 🏢 Showroom Details
The AI assistant takes the showroom's address, opening hours, phone numbers and emails from `backend/config/showroom.php`. Keep that file in step with the contact page (`frontend/src/app/contact/page.tsx`) when the details change.

## 🧪 Running Tests
```sh
cd backend
php artisan test
```

## 📂 Project Structure
```
Car-Selling-Platform/
├── backend/     # Laravel API (controllers, models, AI assistant service, migrations, tests)
│   └── config/showroom.php   # showroom details used by the AI assistant
└── frontend/    # Next.js app (pages, components, API helpers)
```

## 🎨 Screenshots
<!-- Add screenshots to docs/screenshots/ and uncomment:

![Home](docs/screenshots/home.png)
![Inventory](docs/screenshots/inventory.png)
![AI Assistant](docs/screenshots/assistant.png)
![ERP Dashboard](docs/screenshots/admin.png)
-->

## Thank you for visiting the repository! Feel free to explore and share feedback 🌟
