# Movie Rating Website

A web application built with **Laravel 13** for rating movies and TV series. Users browse the catalogue, rate titles, write comments, and keep a list of favorites. An admin panel manages the movies and series, along with their directors, genres, and poster images.

## Features

### User side

- Sign up, login ("Remember me", limited login attempts), and logout with the `web` guard.
- Sign up and login with Google (OAuth 2.0, Laravel Socialite). The Google picture is used until the user uploads one.
- Homepage with a featured title, top rated movies and series, and recently added titles.
- Movies and TV Series pages: search by title, filter by genre and year, sort by newest or highest rated.
- Details pages with the average rating, a 1 to 10 rating (one per user, can be changed), and comments with the author's picture and score (authors can edit or delete their own).
- Community page: the most active members, ranked live by their ratings and reviews, with public profiles.
- Private favorites list and a profile page with the user's ratings and reviews, profile picture, profile editing, and password change.

### Admin panel

- Admin authentication using a dedicated `admin` guard, with "Remember me" support.
- Dashboard showing content statistics.
- Comment moderation: read and delete the comments of any user.
- **Movies** management: title, director, release year, description, genres, and poster.
- **Series** management: title, director, start and end year (empty = still running), number of seasons and episodes, description, genres, and poster.
- Pick an existing director or type a new name, and it is created automatically.
- Pick existing genres or add new ones directly from the same form.
- Poster uploads (jpg, jpeg, png, webp up to 10 MB). Old posters are deleted automatically when a record is updated or removed.
- Seeders with sample directors, genres, movies, and series.

## Screenshots

### Home

![Home page](screenshots/home.jpg)

### Browse

| Movies | TV Series |
|---|---|
| ![Movies page](screenshots/movies.jpg) | ![TV Series page](screenshots/tv-series.jpg) |

### Details

| Movie | TV Series |
|---|---|
| ![Movie details page](screenshots/movie-details.jpg) | ![TV series details page](screenshots/series-details.jpg) |

### Community and Login

| Community | Login |
|---|---|
| ![Community page](screenshots/community.jpg) | ![Login page](screenshots/login.jpg) |

## Tech Stack

| Layer | Technology |
|---|---|
| Backend | PHP 8.3+, Laravel 13 |
| Database | MySQL |
| Frontend | Blade components, Tailwind CSS 4, Vite |
| Testing | Pest |

## Requirements

- PHP 8.3 or newer
- Composer
- Node.js and npm
- MySQL

## Installation

```bash
# 1. Clone the repository
git clone https://github.com/mohamedelsherife/Movie-rating-website.git
cd Movie-rating-website

# 2. Install dependencies
composer install
npm install

# 3. Set up the environment file
cp .env.example .env
php artisan key:generate
```

4. Create a MySQL database named `movie_rating_website`, then update the connection settings in `.env` if needed:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=movie_rating_website
DB_USERNAME=root
DB_PASSWORD=
```

```bash
# 5. Run the migrations and seed sample data
php artisan migrate --seed

# 6. Link the storage folder so poster images can be served
php artisan storage:link

# 7. Start the app (server + Vite + queue together)
composer run dev
```

Then open `http://localhost:8000` in your browser.

## Demo Data

Thirty fictional members with drawn avatars, ratings, reviews, and favorites, for development and demonstrations only:

```bash
php artisan db:seed --class=DemoSeeder   # create the demo data, or reset it
php artisan demo:clear                   # remove it
```

- Demo accounts are marked in the database (`users.is_demo`) and carry a "Demo" badge on the site. Only marked accounts are ever deleted, so real users and their activity stay untouched.
- They use the reserved `example.com` domain. In the local environment the password is `password` (for example `reelrosalind@example.com`), or whatever `DEMO_USER_PASSWORD` is set to.
- Scores from demo accounts count in the averages until they are removed.
- The seeder refuses to run outside the `local` and `testing` environments unless `DEMO_DATA_ENABLED=true`.

## Login with Google

1. In the [Google Cloud console](https://console.cloud.google.com/apis/credentials), create a project and set up the OAuth consent screen (user type: External). While the app is in testing mode, add your own address as a test user.
2. Create an **OAuth client ID** of type **Web application** with:
   - Authorized JavaScript origin: `http://localhost:8000`
   - Authorized redirect URI: `http://localhost:8000/auth/google/callback`
3. Put the credentials in `.env` (never in the code):

```env
GOOGLE_CLIENT_ID=your-client-id
GOOGLE_CLIENT_SECRET=your-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

The site can be opened on `localhost:8000` or `127.0.0.1:8000`: Google login moves to the host in `GOOGLE_REDIRECT_URI` by itself. If it does not work, the reason is in `storage/logs/laravel.log`.

If the email of a Google account already belongs to a password account, the user logs in with the password once, and both are connected from then on.

## Admin Account

A default admin account is created when the seeders run:

| Field | Value |
|---|---|
| Email | `madaramy@gmail.com` |
| Password | `1234mada` |

> ⚠️ You should change these credentials. Add the following to your `.env` file, then run the command below:

```env
ADMIN_NAME=Administrator
ADMIN_EMAIL=admin@example.com
ADMIN_PASSWORD=your-strong-password
```

```bash
php artisan db:seed --class=AdminSeeder
```

## Routes

| Method | URI | Description |
|---|---|---|
| GET | `/` | Homepage |
| GET | `/movies`, `/series` | Browse, search, filter, and sort |
| GET | `/movies/{id}`, `/series/{id}` | Details page |
| GET / POST | `/login`, `/register` | User login and sign up |
| GET | `/auth/google/redirect`, `/auth/google/callback` | Login or sign up with Google |
| POST | `/logout` | User logout |
| PUT | `/movies/{id}/rating` | Rate, or change the rating (also `/series/...`) |
| POST | `/movies/{id}/comments` | Write a comment (also `/series/...`) |
| PUT, DELETE | `/comments/{id}` | Edit or delete your own comment |
| POST, DELETE | `/movies/{id}/favorite` | Add to or remove from favorites (also `/series/...`) |
| GET | `/community`, `/community/{id}` | Top reviewers and public profiles |
| GET | `/favorites` | Your favorites |
| GET, PUT | `/profile` | View or update your profile |
| GET | `/profile/edit` | Edit profile and change password forms |
| PUT | `/profile/password` | Change your password |
| PUT, DELETE | `/profile/avatar` | Upload, change, or remove your profile picture |
| GET / POST | `/admin/login` | Admin login |
| POST | `/admin/logout` | Logout |
| GET | `/admin` | Dashboard |
| GET, POST, PUT, DELETE | `/admin/movies` | Manage movies |
| GET, POST, PUT, DELETE | `/admin/series` | Manage series |
| GET, DELETE | `/admin/comments` | Read and delete comments |

Every `/admin` route except the login page requires a logged-in admin. Rating, commenting, favorites, and the profile require a logged-in user.

## Database Schema

| Table | Description |
|---|---|
| `users` | User accounts |
| `admins` | Admin accounts |
| `directors` | Directors (unique name) |
| `genres` | Genres (unique name) |
| `movies` | Movies (belong to a director) |
| `series` | Series (belong to a director) |
| `movie_genres` | Movie ↔ genre pivot (many-to-many) |
| `series_genres` | Series ↔ genre pivot (many-to-many) |
| `ratings` | Scores from 1 to 10 (one per user and title) |
| `comments` | Comments on movies and series |
| `favorites` | Saved movies and series (one per user and title) |

## Project Structure

```
app/
├── Http/Controllers/
│   ├── AdminController.php    # Login, logout, and dashboard
│   ├── MovieController.php    # Movie CRUD
│   ├── SeriesController.php   # Series CRUD
│   └── User/                  # User side: auth, home, titles, ratings, comments, favorites, profile
├── Models/                    # Admin, Comment, Director, Favorite, Genre, Movie, Rating, Series, User
└── Policies/                  # CommentPolicy: own comments for users, delete only for admins
database/
├── migrations/
└── seeders/                   # Sample data + admin account
resources/views/
├── layouts/app.blade.php      # Admin layout (navbar + footer)
├── layouts/user.blade.php     # User side layout (same theme, plus public/css/user.css)
├── admin/                     # Admin panel pages
├── user/                      # User side pages
└── components/                # Reusable Blade components
routes/web.php
```

## Useful Commands

```bash
composer run dev                   # Start the development environment
composer run test                  # Run the test suite
npm run build                      # Build frontend assets for production
php artisan migrate:fresh --seed   # Rebuild the database from scratch
./vendor/bin/pint                  # Format the code
```

## License

This project is open-sourced under the [MIT license](https://opensource.org/licenses/MIT).
