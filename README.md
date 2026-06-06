# Docker WordPress Astro

A lightweight, containerized headless WordPress environment using Astro. This project provides a self-contained stack with a decoupled frontend and backend.

## Architecture

*   **Docker Base:** An optimized, small-footprint container based on Alpine Linux running Nginx 1.28 and PHP-FPM 8.5.
*   **WordPress (Backend):** Uses an SQLite drop-in rather than a standalone MySQL database container, making the environment highly portable.
*   **Astro (Frontend):** A server-side rendered (SSR) frontend running on Node.js 22, pulling data dynamically via WPGraphQL.

## Included Configuration

The WordPress backend comes pre-configured for headless operation:
*   **WPGraphQL & JWT Authentication:** Exposes the GraphQL API and allows the Astro frontend to securely fetch draft content for live previews.
*   **Headless Routing:** Custom MU-Plugins automatically redirect standard WordPress permalinks and Gutenberg preview buttons directly to the Astro frontend.
*   **Gutenberg CSS:** The Astro layout automatically imports standard WordPress block styles so editor content renders correctly.

## Getting Started

1. Clone the repository:
   ```bash
   git clone https://github.com/your-username/docker-wordpress-astro.git
   cd docker-wordpress-astro
   ```

2. Start the containers using Docker Compose:
   ```bash
   docker compose up -d --build
   ```

3. Access the environment:
   *   **Astro Frontend:** [http://localhost:4321](http://localhost:4321)
   *   **WordPress Admin:** [http://localhost:8123/wp-admin](http://localhost:8123/wp-admin)

## Default Credentials

On the first run, WordPress initializes the database with the following credentials (change these before using in production):
*   **Username:** `admin`
*   **Password:** `password`

## Project Structure

*   `docker-compose.yml`: Defines the Node.js frontend and WordPress backend services.
*   `/frontend/`: The Astro source code. Edit `src/pages/` and `src/components/` to modify the UI.
*   `/content/`: Contains the custom MU-Plugins and minimal theme used to strip WordPress frontend bloat.
*   `/var/www/` *(Generated)*: The persistent volume storing your SQLite database file and media uploads.
