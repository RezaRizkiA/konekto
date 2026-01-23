# Konekto

Platform konsultasi B2B yang menghubungkan perusahaan dengan para expert.

## Tech Stack

- **Backend:** Laravel 12, PostgreSQL
- **Frontend:** Vue 3, Inertia.js, TypeScript
- **Styling:** Tailwind CSS 4
- **Auth:** Laravel Breeze, Spatie Permission

## Requirements

- PHP 8.2+
- Node.js 18+
- PostgreSQL 14+
- Composer 2.x

## Installation

```bash
# Clone repository
git clone https://github.com/your-username/konekto.git
cd konekto

# Install dependencies
composer install
npm install

# Environment setup
cp .env.example .env
php artisan key:generate

# Configure database in .env
# DB_CONNECTION=pgsql
# DB_DATABASE=konekto
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# Build assets
npm run build
```

## Development

```bash
# Start development servers
npm run dev          # Vite dev server
php artisan serve    # Laravel server

# Visit http://localhost:8000
```

## Project Structure

```
app/
├── Actions/         # Single-purpose action classes
├── DTOs/            # Data Transfer Objects
├── Enums/           # PHP Enums
├── Http/
│   ├── Controllers/ # HTTP Controllers
│   └── Requests/    # Form Requests
├── Models/          # Eloquent Models
├── Policies/        # Authorization Policies
└── Services/        # Business logic services

resources/js/
├── Components/      # Reusable Vue components
├── Composables/     # Vue composables
├── Layouts/         # Page layouts
├── Pages/           # Inertia pages
└── Utils/           # Utility functions
```

## Features

- 👤 **User Management** - Multi-role authentication (Admin, Client Owner, Employee, Expert)
- 🏢 **Client Management** - Company profiles with teams and employees
- 👨‍💼 **Expert Profiles** - Skill-based expert discovery
- 📅 **Appointments** - Booking system with approval workflow
- 💰 **Transactions** - Balance management and payouts
- 🔔 **Notifications** - In-app notifications
- ⭐ **Reviews** - Rating and feedback system

## ERD

Database diagrams available in `/erd` folder.

## License

Proprietary - All rights reserved.
