# 🌄 Outdoor

A social app built to combat modern isolation and the loneliness epidemic — one outdoor photo at a time.

Users share images and moments from outside: trails, skies, sunrises, coastlines. The idea is simple: getting people off their screens and back into the world, together.

---

## Features

- **Auth** — register, login, sessions, password hashing
- **Posts** — create posts with text, photo upload, and location tag
- **Feed** — following-based feed; shows all posts until you follow someone
- **Explore** — discover and follow other users
- **Likes** — like others' posts (not your own)
- **Comments** — comment on any post
- **Profiles** — public profile pages with follower/following counts
- **Profile photo** — upload and update your profile picture

---

## Tech Stack

- **Backend** — PHP 8, MySQLi
- **Database** — MySQL
- **Frontend** — Vanilla HTML/CSS/JS
- **Fonts** — Playfair Display, DM Sans (Google Fonts)
- **Hosting** — Render (web service + PlanetScale or Railway MySQL)

---

## Local Setup

### Requirements
- XAMPP (PHP 8+ and MySQL)

### Steps

1. Clone the repo into your XAMPP htdocs folder:
   ```bash
   git clone https://github.com/YOUR_USERNAME/outdoor.git C:/xampp/htdocs/social-app
   ```

2. Start Apache and MySQL in XAMPP Control Panel.

3. Open phpMyAdmin → create a database called `logindb`.

4. Import the schema:
   - Run `migrations/schema.sql`
   - Then run `migrations/migrations_v2.sql`

5. Update `includes/db.php` with your local credentials:
   ```php
   $conn = mysqli_connect("localhost", "root", "", "logindb");
   ```

6. Visit `http://localhost/social-app/`

---

## Deployment (Render)

See [`render.yaml`](./render.yaml) and the deployment guide in [`DEPLOY.md`](./DEPLOY.md).

---

## Screenshots

> Add screenshots here after deployment

---

## Roadmap

- [ ] Notifications
- [ ] Search users
- [ ] Direct messages
- [ ] Hashtags / explore by tag
- [ ] Map view of outdoor posts by location

---

Built with PHP + MySQL. Designed from scratch.
