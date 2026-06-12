# EGO Design — Custom AF1 Sneakers (Tunisia)

A Tunisian e-commerce platform for custom sneakers. Customers interact with a
3D model of an AF1-style triple-white shoe — rotating, zooming, viewing it from
every angle — upload their own image (or generate artwork with AI), see it
applied to the shoe's side panel in real time, and order cash-on-delivery.
Confirmed designs are stored with a print-ready artwork file and a 3D preview
snapshot for the production team.

## Stack

| Layer | Tech |
|---|---|
| Backend | Laravel 13 (PHP 8.4), REST API |
| Frontend | Vue 3 + Vite, Vue Router, Pinia |
| 3D | Three.js (procedural AF1-style model, canvas texture on the side panel) |
| Styling | Tailwind CSS v4 |
| Database | MySQL (SQLite works for local dev) |
| AI artwork | OpenAI Images API (optional, pluggable in `app/Services/AiArtworkService.php`) |

## Features

- **3D customizer** (`/customize`): drag to rotate, scroll to zoom. The
  uploaded image is composited onto a leather-look canvas texture and mapped
  to the shoe's side panels live — size, position, rotation, intensity,
  black & white, and edge-fade controls.
- **AI artwork tab**: describe the design ("Thomas Shelby in black and white,
  smoke…") and generate it server-side. Disabled gracefully when no
  `OPENAI_API_KEY` is configured.
- **Guest checkout** (`/checkout`): Tunisian-market flow — name, phone, city,
  address, EU size, quantity. Cash on delivery, prices in TND.
- **Order confirmation** (`/order/{reference}`) with the 3D preview snapshot.
- **Admin dashboard** (`/admin`): token-protected order list with design
  previews, artwork downloads, and status updates
  (pending → in production → shipped → delivered).

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# MySQL: create a database `ego_design` and set DB_* in .env
# (or set DB_CONNECTION=sqlite and `touch database/database.sqlite`)
php artisan migrate
php artisan storage:link

npm run build        # or `npm run dev` for HMR
php artisan serve
```

Set in `.env`:

- `APP_URL` — must match how you access the app (e.g. `http://localhost:8000`),
  it is used to build artwork/preview URLs.
- `ADMIN_TOKEN` — a long random secret; enter it at `/admin` to manage orders.
- `OPENAI_API_KEY` (optional) — enables the "Generate with AI" tab.

## Tests

```bash
php artisan test
```

Feature tests cover design saving/validation, order placement/pricing, and the
admin API (auth, listing, status updates).

## Architecture notes

- **API** (`routes/api.php`): `POST /api/designs` (multipart: artwork file,
  preview snapshot, JSON config), `POST /api/orders`, `GET /api/orders/{ref}`,
  `POST /api/ai/artwork`, and `X-Admin-Token`-protected admin endpoints.
- **3D model** (`resources/js/lib/shoeModel.js`): the shoe is built
  procedurally from extruded silhouettes (sole, upper, toe cap, heel tab,
  tongue, laces). The upper's flat side faces get normalised UVs and a
  `CanvasTexture` from `designTexture.js`, so the artwork updates in real time
  while staying fully rotatable. To upgrade realism later, swap this module
  for a GLTF scan of a real shoe — keep a mesh named for the side panel and
  apply the same canvas texture to its material.
- **Money** is stored as integer millimes (`orders.total_millimes`); the unit
  price lives in `App\Models\Order::UNIT_PRICE_MILLIMES`.
- Uploaded artwork and preview snapshots are stored on the `public` disk
  (`storage/app/public/artwork`, `.../previews`).
