# DiAfriScholars

The open, always-current directory of African researchers and scientists abroad, at every career stage. Every entry links to the public evidence behind it.

Built with Laravel 13 and [nwidart/laravel-modules](https://github.com/nwidart/laravel-modules), with Tailwind CSS 4 and Vite.

## Modules

| Module | Owns |
|---|---|
| `Modules/Scholars` | The scholar record: model, migration, enums (`Track`, `TieBasis`, `OpenTo`), ISO country helper, sample seeder |
| `Modules/Features` | Scholar of the Month: model, migration, archive and feature pages |
| `Modules/Catalog` | The public site: layout, home, directory with filters, profiles, country and field pages, open-data downloads, About, Privacy and Contribute pages |
| `Modules/Pipeline` | PRIVATE discovery: leads from OpenAlex and ORCID, lead scoring, link checking, publishing and removals |
| `Modules/Contributions` | The public "Add a scholar" form; submissions go to the private review queue |
| `Modules/Admin` | Maintainer login, review queue, scholar editing, CSV import, suppression list |
| `Modules/Connect` | Researchers saying what they are open to (mentoring, examining…), after signing in with ORCID; maintainers can only hide entries |

Features depends on Scholars; Catalog depends on both. Pipeline, Contributions and Admin depend on Scholars. One shared Vite build in `resources/` styles every module (Tailwind scans `Modules/**/resources/views`).

Want to help? Read [CONTRIBUTING.md](CONTRIBUTING.md). Scholars are added through the form on the site, never through GitHub.

## Run locally

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed        # loads FICTIONAL sample records (not in production)
php artisan storage:link          # serves approved uploaded photos
php artisan serve
```

Set `CATALOG_SAMPLE_DATA=true` in `.env` to show the "fictional sample data" banner.

Run the tests with `php artisan test`.

To put it online, see [DEPLOY.md](DEPLOY.md) (Hostinger VPS with CloudPanel, auto-deploy from GitHub).

## Admin

Create a maintainer account, then sign in at `/admin/login`:

```bash
php artisan admin:user you@example.org --name="Your Name"
```

## Finding scholars

Everything found goes to the PRIVATE review queue at `/admin/queue`. Nothing is published until a maintainer approves it.

```bash
# Studied at an African university (ORCID), works outside Africa now. Best quality.
php artisan pipeline:orcid-alumni --country=NG --country=GH --institutions=5 --limit=200

# Published from an African institution (OpenAlex), latest institution outside Africa. All 54 countries by default.
php artisan pipeline:openalex --limit=500            # all fields; --field=17 for Computer Science only
php artisan pipeline:openalex --field=social --min-works=3   # social sciences, humanities, economics, business

# Add ORCID education and employment to leads, and re-score them.
php artisan pipeline:enrich
```

Set `OPENALEX_API_KEY` in `.env` (free at https://openalex.org/settings/api) for a larger daily budget.
Maintainers can also run these from **Admin → Import**, and upload CSV lists (for example fellowship rosters).

When real records are in, remove the fictional samples with `php artisan scholars:remove-samples` and set `CATALOG_SAMPLE_DATA=false`.

## Sample data

Every person, institution and URL in the seeders is invented (domains use the reserved `.example` TLD, with no ORCID or OpenAlex IDs). The seeders refuse to run in production.

## Connect

Listed researchers say what they are open to (supervising students, mentoring, examining, speaking, reviewing, collaborating) at `/connect/start`. They sign in with ORCID, which proves who they are, so changes go live without review. They can untick one item, switch everything off, or delete the entry at any time; entries lapse after 12 months unless renewed. Visitors browse them at `/connect`. Maintainers can only hide an entry (Admin → Connect), never edit it.

Setup: register an app in your ORCID record under Developer tools (or on sandbox.orcid.org for testing) with the redirect URI `{APP_URL}/contribute/orcid/callback`, then set `ORCID_CLIENT_ID`, `ORCID_CLIENT_SECRET` and `ORCID_SANDBOX` in `.env`. Production needs an HTTPS URL. Expiry runs daily through the scheduler (`php artisan schedule:run` from cron), and also whenever `/connect` is viewed.

## Photos

Photos are optional; profiles without one show an avatar.

- **Uploaded** with the public form: re-encoded as WebP (removes hidden data such as location), at most 640px, kept PRIVATE until a maintainer approves, deleted if rejected or the profile is removed.
- **Linked**: an image address on its original site (never copied), loaded without a Referer header.
- **Finding photos for free**: `php artisan scholars:find-photos` checks Wikimedia Commons (via Wikidata), pages listed on ORCID, and the person's page on their institution's website found through its sitemap (robots.txt respected). It only attaches a photo when the match is certain. In the admin, **Find staff page** and **Find photos** do the same for one record.

## Privacy

Requests to correct or remove a profile are handled privately, never in a public issue or pull request. Use the contact address on the site's `/privacy` page.

## Maps

The dotted maps come from [Natural Earth](https://www.naturalearthdata.com) (public domain). To rebuild them:

```bash
curl -LO https://raw.githubusercontent.com/nvkelso/natural-earth-vector/master/geojson/ne_50m_admin_0_countries.geojson
python3 -I tools/maps/build_dot_maps.py ne_50m_admin_0_countries.geojson Modules/Catalog/resources/data/dot-maps.json
```
