# lanyTicket

Event ticket registration and booking web application built with Laravel 13, Blade, Tailwind CSS v4, and Supabase.

## Tech Stack

- PHP `^8.3` and Laravel 13 (`laravel/framework: ^13.17`)
- Supabase (`@supabase/supabase-js: 2.120.1`, custom `App\Services\Supabase` service, `App\Http\Middleware\SupabaseAuth`)
- Frontend: Blade templates, Vite 8, Laravel Vite Plugin 3.1, Tailwind CSS v4 (`@tailwindcss/vite`)
- Mail: Laravel Mail (`App\Mail\RegistrationEmail` and `resources/views/mailTemplate/registrationSuccessful.blade.php`)
- Testing and tooling: Pest 5, Laravel Pint, Laravel Pail, Laravel Boost
- CI/CD: GitHub Actions workflow in `.github/workflows/deploy.yaml`

## Project Structure

```text
.
├── app/
│   ├── Http/Controllers/   # AuthController, BookingController, RegistrationController
│   ├── Http/Middleware/    # SupabaseAuth
│   ├── Mail/               # RegistrationEmail
│   ├── Models/             # Registration, User
│   └── Services/           # Supabase client wrapper
├── database/
│   ├── migrations/         # Users, cache, jobs, registrations tables
│   └── seeders/            # DatabaseSeeder
├── resources/views/
│   ├── auth/               # login and register Blade views
│   ├── bookings/           # index Blade view
│   ├── components/         # account-nav, messages, page
│   ├── mailTemplate/       # registrationSuccessful Blade view
│   └── welcome.blade.php
├── routes/web.php
├── supabase/schema.sql     # Supabase database schema
├── tests/Feature/          # AuthTest, RegistrationControllerTest, ExampleTest
├── composer.json
├── package.json
└── vite.config.js
```

## Setup and Run

1. Clone the repository (default branch: `main`):
   ```bash
   git clone https://github.com/E-Fredrik/lanyTicket.git
   cd lanyTicket
   ```
2. Run the Composer setup script, which installs PHP and Node dependencies, copies `.env.example` to `.env`, generates the app key, runs migrations, and builds assets:
   ```bash
   composer run setup
   ```
3. Configure your database, mail, and Supabase settings in `.env` (refer to `.env.example` in the repo; its exact contents were not included in the cached metadata). Apply `supabase/schema.sql` to your Supabase project if needed.
4. Start the development environment:
   ```bash
   composer run dev
   ```

## Available Scripts

| Command | Description |
| --- | --- |
| `composer run setup` | Install dependencies, create `.env`, generate key, migrate, and build assets |
| `composer run dev` | Run `php artisan dev` |
| `composer run test` | Clear config cache and run `php artisan test` |
| `npm run dev` | Start Vite dev server |
| `npm run build` | Build frontend assets with Vite |

## License

The underlying Laravel skeleton specifies the MIT license in `composer.json`.
