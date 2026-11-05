# AutoMart – Car Selling Platform

A full-stack vehicle showroom platform built for the Sri Lankan market. Customers browse inspected vehicles, filter stock, chat with an AI showroom assistant and send viewing inquiries. Staff run the business from a protected ERP workspace, where they manage stock, upload photos and work through customer leads.

> **Stack:** Next.js 16 · React 19 · Tailwind CSS 4 · Laravel 13 · Sanctum · SQLite

---

## Table of Contents

- [Features](#features)
- [Architecture](#architecture)
- [Project Structure](#project-structure)
- [Getting Started](#getting-started)
- [Configuration](#configuration)
- [Staff ERP Access](#staff-erp-access)
- [API Reference](#api-reference)
- [Data Model](#data-model)
- [AI Showroom Assistant](#ai-showroom-assistant)
- [Testing](#testing)
- [Troubleshooting](#troubleshooting)
- [Security Notes](#security-notes)

---

## Features

### Customer site
| Page | Route | What it does |
|------|-------|--------------|
| Home | `/` | Hero, featured vehicles, services and calls to action |
| Inventory | `/inventory` | Server-rendered stock list with filters: keyword, brand, fuel type, transmission and budget ceiling (LKR) |
| Vehicle detail | `/vehicles/[id]` | Full specs, features, gallery, inquiry form and WhatsApp action |
| Services | `/services` | Insurance, financing, inspection and other showroom services |
| Contact | `/contact` | General inquiry form that creates a lead |
| AI Assistant | floating drawer on every public page | Conversational stock search and showroom support (see [below](#ai-showroom-assistant)) |

### Staff ERP (`/admin`)
- **Login** at `/admin/login` (bearer-token session).
- **Dashboard** with total stock, new leads and contacted-lead counters.
- **Vehicle management:** create, edit and delete vehicles, set status (Available / Reserved / Sold) and upload images.
- **Inquiry desk:** list customer leads with their linked vehicle and move them through New → Contacted → Closed.
- Auto-logout on an expired token (HTTP 401).

### UI details
- Poppins for body text and Playfair Display for headings, with **lining numerals** applied globally so prices and mileage read evenly.
- Prices are stored in LKR and shown in Lakhs (1 Lakh = 100,000 LKR).

---

## Architecture

```
┌────────────────────┐   fetch (JSON)   ┌─────────────────────────┐
│  Next.js frontend  │ ───────────────► │  Laravel REST API       │
│  localhost:3000    │ ◄─────────────── │  127.0.0.1:8000 /api    │
│  App Router, SSR   │                  │  Sanctum token auth     │
└────────────────────┘                  └───────────┬─────────────┘
                                                    │
                                          SQLite DB + storage/app/public
                                          (vehicles, inquiries, users, images)
```

- Public pages fetch data on the server (`cache: 'no-store'`), so stock is always current.
- Admin pages are client components that send `Authorization: Bearer <token>`. The token is saved in `localStorage` as `admin_token`.
- Image uploads are saved to `storage/app/public/vehicles` and served through `/storage/...`.

---

## Project Structure

```
Car-Selling-Platform/
├── backend/                          Laravel API
│   ├── app/
│   │   ├── Http/Controllers/Api/
│   │   │   ├── AuthController.php        login / logout
│   │   │   ├── VehicleController.php     catalog, filters, admin CRUD
│   │   │   ├── InquiryController.php     create leads, list, update status
│   │   │   ├── MediaController.php       image upload (jpeg/png/webp, max 5 MB)
│   │   │   └── AiAssistantController.php rule-based chat assistant
│   │   └── Models/                       User, Vehicle, VehicleInquiry
│   ├── database/
│   │   ├── migrations/                   users, vehicles, vehicle_inquiries, tokens, ...
│   │   └── seeders/DatabaseSeeder.php    creates the admin user
│   ├── routes/api.php                    all API routes
│   └── tests/Feature/                    inquiry + vehicle tests
└── frontend/                         Next.js app
    ├── public/                           hero images
    └── src/
        ├── app/
        │   ├── page.tsx                  home
        │   ├── inventory/                stock list
        │   ├── vehicles/[id]/            detail + InquiryForm
        │   ├── services/  contact/
        │   └── admin/                    login, dashboard, vehicles, inquiries
        ├── components/                   Navbar, Footer, InventoryFilters,
        │                                 AiAssistantDrawer, ServicesCarousel, ...
        └── lib/api.ts                    API base URL, apiFetch, authFetch
```

---

## Getting Started

### Prerequisites
- PHP **8.3+** and Composer
- Node.js 20+ and npm
- SQLite (bundled with PHP in most setups)

### 1. Clone

```bash
git clone https://github.com/NipunSachintha-NS/Car-Selling-Platform.git
cd Car-Selling-Platform
```

### 2. Backend (Laravel)

```bash
cd backend
composer install
cp .env.example .env            # Windows PowerShell: copy .env.example .env
php artisan key:generate
php artisan migrate --seed      # creates tables and the admin user
php artisan storage:link        # makes uploaded images reachable
php artisan serve               # http://127.0.0.1:8000
```

The seeder creates **only the admin user**. Add your first vehicles in the ERP at `/admin/vehicles`.

### 3. Frontend (Next.js)

In a second terminal:

```bash
cd frontend
npm install
cp .env.example .env.local      # Windows PowerShell: copy .env.example .env.local
npm run dev                     # http://localhost:3000
```

Open <http://localhost:3000>.

### Useful commands

| Where | Command | Purpose |
|-------|---------|---------|
| frontend | `npm run dev` | Development server |
| frontend | `npm run build` / `npm start` | Production build and server |
| frontend | `npm run lint` | ESLint |
| backend | `php artisan serve` | API server |
| backend | `php artisan migrate:fresh --seed` | Reset the database |
| backend | `composer test` | Run the test suite |

---

## Configuration

### Frontend – `frontend/.env.local`

```env
NEXT_PUBLIC_API_URL=http://127.0.0.1:8000
API_URL=http://127.0.0.1:8000
```

Both values must match the port the backend actually runs on. If neither is set, the app falls back to `http://127.0.0.1:8000`. **Restart `npm run dev` after any change**, because Next.js reads env files only at startup.

### Backend – `backend/.env`

Key settings (defaults come from `.env.example`):

```env
APP_URL=http://localhost:8000
DB_CONNECTION=sqlite
```

To use MySQL or PostgreSQL instead, change the `DB_*` values and run `php artisan migrate --seed` again.

---

## Staff ERP Access

Use the **Staff ERP Portal** button in the site footer, or go straight to `/admin/login`.

| Email | Password |
|-------|----------|
| `admin@automart.lk` | `Admin@1234` |

These come from `backend/database/seeders/DatabaseSeeder.php`. **Change them before deploying anywhere public.**

Signing out clears `admin_token` and `admin_user` from the browser.

---

## API Reference

Base URL: `http://127.0.0.1:8000/api` · JSON in, JSON out.

### Public
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/login` | `{ email, password }` → `{ token, user }` |
| GET | `/vehicles` | List vehicles. Query: `search`, `brand`, `fuel_type`, `transmission`, `max_price` |
| GET | `/vehicles/{id}` | One vehicle |
| POST | `/inquiries` | Create a lead: `customer_name`, `phone_number`, `message`, optional `email`, `vehicle_id` |
| POST | `/ai/chat` | Assistant. Body: `message`, optional `context_vehicle_ids[]`, `list_vehicle_ids[]` |

### Protected (header `Authorization: Bearer <token>`)
| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/logout` | Revoke the current token |
| POST | `/upload` | Multipart field `image` (jpeg, png, jpg, webp; max 5 MB) → `{ url, path }` |
| POST | `/vehicles` | Create a vehicle (admin role) |
| PUT / PATCH | `/vehicles/{id}` | Update a vehicle |
| DELETE | `/vehicles/{id}` | Delete a vehicle |
| GET | `/inquiries` | List leads with their vehicle |
| PATCH | `/inquiries/{id}/status` | `status`: `New`, `Contacted` or `Closed` |

Example:

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -d '{"email":"admin@automart.lk","password":"Admin@1234"}'
```

---

## Data Model

**vehicles**
`title`, `brand`, `model`, `manufacture_year`, `price` (LKR), `mileage` (km), `fuel_type`, `transmission`, `engine_capacity_cc`, `body_type`, `location`, `description`, `features` (JSON), `primary_image_url`, `gallery_images` (JSON), `status` (Available / Reserved / Sold)

**vehicle_inquiries**
`vehicle_id` (nullable, set null on vehicle delete), `customer_name`, `phone_number`, `email`, `message`, `status` (New / Contacted / Closed)

**users**
Standard Laravel user plus `role` (the seeded operator has `admin`). API tokens are stored by Sanctum in `personal_access_tokens`.

---

## AI Showroom Assistant

The chat drawer talks to `POST /api/ai/chat`. It is a **rule-based assistant** (keywords plus database queries). It is not an LLM, and it needs no external API or key.

What it understands:

- **Stock search:** brand, model, fuel, body type, transmission, location and budget. Examples: "hybrid SUV under 150 lakhs", "cheapest Toyota in Colombo".
- **Follow-ups:** "what is the price of that car", "mileage of the 3rd one", "tell me about the Vezel". The widget sends the ids of the cars last shown so references like *first / 2nd / last / that car* resolve correctly.
- **Buying intent:** it explains that payment is not taken in chat and walks the customer through the inquiry → viewing → payment → RMV transfer steps for the chosen car. If several cars are on screen and none is picked, it asks which one.
- **Showroom FAQs:** inspections, warranty, financing/leasing, documents, contact, hours and location.
- **Safety:** prompts about hacking, malware and similar topics are refused.

Unrecognised phrasing gets a generic help message. All the logic is in `backend/app/Http/Controllers/Api/AiAssistantController.php`.

---

## Testing

```bash
cd backend
composer test        # or: php artisan test
```

Feature tests cover vehicle create/update and general inquiry submission.

---

## Troubleshooting

| Symptom | Fix |
|---------|-----|
| Inventory shows **"Unable to load inventory"** | `frontend/.env.local` points at the wrong host or port, or the backend is not running. Match the URL to `php artisan serve`, then restart `npm run dev`. |
| Admin pages bounce to the login screen | The token expired or was cleared. Sign in again. |
| Uploaded images return 404 | Run `php artisan storage:link` in `backend/`. |
| Footer "Staff ERP Portal" goes straight into the dashboard | You are still signed in. Use Logout inside the ERP to clear the session. |
| Env changes have no effect | Restart the Next.js dev server. |

---

## Security Notes

- Change the seeded admin password and use a strong `APP_KEY` before going live.
- Never commit `.env` or `.env.local`.
- The admin token lives in `localStorage`. Serve the site over HTTPS in production.
- `POST /api/inquiries` and `POST /api/ai/chat` are public. Consider rate limiting them before launch.
- This Next.js version has breaking changes from older releases. Read `frontend/AGENTS.md` and `node_modules/next/dist/docs/` before changing framework-level code.
