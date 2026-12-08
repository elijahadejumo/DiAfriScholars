# Deploying DiAfriScholars

The live site runs at **https://diafrischolars.com** on a Hostinger VPS (Ubuntu 24.04 with CloudPanel). After the one-time setup below, every merge to `main` deploys itself: GitHub Actions runs the tests, uploads the built CSS/JS and runs `tools/deploy/remote.sh` on the server.

Throughout, replace `SERVER_IP` with the VPS's IP address (hPanel → VPS → Overview).

| What | Where |
|---|---|
| Site folder on the server | `/home/diafrischolars/htdocs/diafrischolars.com` |
| Site user | `diafrischolars` |
| PHP | 8.5 (8.4 also works; the commands below then use `php8.4`, and set `PHP_BIN=php8.4` for the deploy script) |
| Database | SQLite, `database/database.sqlite` (not in git) |
| Settings | `.env` on the server (not in git); template in `.env.production.example` |

---

## 1. Point the domain at the server

hPanel → **Domains** → `diafrischolars.com` → **DNS / Nameservers** → DNS records:

| Type | Name | Points to | TTL |
|---|---|---|---|
| A | `@` | `SERVER_IP` | 3600 |
| A | `www` | `SERVER_IP` | 3600 |

Delete any other A, AAAA or CNAME record for `@` or `www` (Hostinger's parking page). Check from your Mac; both lines should print the server's IP (it can take up to a few hours):

```bash
dig +short diafrischolars.com
dig +short www.diafrischolars.com
```

## 2. Create the site in CloudPanel

Open `https://SERVER_IP:8443` and sign in.

1. **Sites → Add Site → Create a PHP Site**
2. **Application:** Laravel (the newest version listed). **Domain Name:** `diafrischolars.com`. **PHP Version:** 8.5. **Site User:** `diafrischolars`, with a strong password saved in your password manager.
3. Leave the **Vhost** as CloudPanel made it. It already sends `www.diafrischolars.com` to `https://diafrischolars.com`; adding `www` to the main `server_name` line causes a redirect loop.
4. Site → **SSH/FTP** → add your SSH public key to the `diafrischolars` user. On your Mac, `cat ~/.ssh/id_ed25519.pub | pbcopy` copies it.

## 3. Install the code

```bash
ssh diafrischolars@SERVER_IP

cd ~/htdocs
rm -rf diafrischolars.com
git clone https://github.com/elijahadejumo/DiAfriScholars.git diafrischolars.com
cd diafrischolars.com

php8.5 "$(command -v composer)" install --no-dev --optimize-autoloader --no-interaction
cp .env.production.example .env
php8.5 artisan key:generate
nano .env          # fill in OPENALEX_API_KEY; leave the ORCID values empty for now
```

## 4. Copy the data and built assets from your Mac

The database (scholars, private review queue, your admin account) lives only on your Mac, so copy it once. From the project folder **on your Mac**:

```bash
php artisan db:snapshot --keep=14                       # a clean copy of the live database
scp "$(ls -t storage/app/private/backups/database-*.sqlite | head -1)" \
    diafrischolars@SERVER_IP:htdocs/diafrischolars.com/database/database.sqlite

npm run build
scp -r public/build diafrischolars@SERVER_IP:htdocs/diafrischolars.com/public/

# Approved uploaded photos, if there are any yet:
[ -d storage/app/public ] && scp -r storage/app/public diafrischolars@SERVER_IP:htdocs/diafrischolars.com/storage/app/
```

Then **on the server**:

```bash
cd ~/htdocs/diafrischolars.com
php8.5 artisan migrate --force
php8.5 artisan storage:link
php8.5 artisan optimize
```

Visit `http://diafrischolars.com`: the site should load (without the padlock until step 5).

## 5. Turn on HTTPS

CloudPanel → the site → **SSL/TLS** → **Actions → New Let's Encrypt Certificate**, for `diafrischolars.com` and `www.diafrischolars.com`. This works only once step 1's DNS is live. CloudPanel renews it automatically.

## 6. Scheduled tasks

CloudPanel → the site → **Cron Jobs → Add Cron Job**: every minute (`* * * * *`), command:

```
php8.5 /home/diafrischolars/htdocs/diafrischolars.com/artisan schedule:run >> /dev/null 2>&1
```

This runs the daily database snapshot (02:30) and takes lapsed Connect entries off profiles. `php8.5 artisan schedule:list` shows what is scheduled.

## 7. Your admin account

It came across with the database. Set a new password on the server (it asks for one, at least 12 characters):

```bash
php8.5 artisan admin:user YOUR-EMAIL --name="Your Name"
```

Then sign in at `https://diafrischolars.com/admin/login`.

## 8. Automatic deploys from GitHub

**a. A key just for deploying.** On your Mac:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/diafri_deploy -N "" -C "github-actions-deploy"
cat ~/.ssh/diafri_deploy.pub | pbcopy      # add this in CloudPanel → site → SSH/FTP, user diafrischolars
ssh-keyscan SERVER_IP                      # copy the output for DEPLOY_KNOWN_HOSTS
```

**b. GitHub** → the repository → **Settings → Environments → New environment** named `production`. In it, add these **secrets**:

| Secret | Value |
|---|---|
| `DEPLOY_HOST` | `SERVER_IP` |
| `DEPLOY_USER` | `diafrischolars` |
| `DEPLOY_PATH` | `/home/diafrischolars/htdocs/diafrischolars.com` |
| `DEPLOY_SSH_KEY` | the whole contents of `~/.ssh/diafri_deploy` (the private key, without `.pub`) |
| `DEPLOY_KNOWN_HOSTS` | the output of `ssh-keyscan SERVER_IP` |

**c.** **Settings → Secrets and variables → Actions → Variables** → add `DEPLOY_ENABLED` = `true`.

From then on, every merge to `main` runs the tests and, if they pass, deploys. **Actions** on GitHub shows each run. To deploy by hand on the server: `bash tools/deploy/remote.sh`.

> After editing `.env` on the server, run `php8.5 artisan optimize` so the change takes effect.

## 9. Backups

- **Daily, on the server:** `db:snapshot` keeps the last 14 copies of the database in `storage/app/private/backups/`.
- **Off the server (recommended):** CloudPanel → **Admin Area → Backups** → set up remote storage (for example Backblaze B2, Dropbox or Google Drive) with a daily schedule. It copies the site folder, including those snapshots and uploaded photos.
- **Whole server:** Hostinger's weekly VPS backups (hPanel → VPS → Backups).

To restore a snapshot: put the site in maintenance (`php8.5 artisan down`), copy the snapshot over `database/database.sqlite`, then `php8.5 artisan up`.

## 10. Security basics (once)

As `root` (`ssh root@SERVER_IP`):

```bash
apt update && apt -y upgrade
apt -y install unattended-upgrades
dpkg-reconfigure -plow unattended-upgrades     # answer Yes: security updates install themselves
```

In CloudPanel → **Admin Area → Security**, allow port 8443 (the CloudPanel login) only from your own IP address if it rarely changes, and turn on two-factor authentication for your CloudPanel account.

## 11. Later: Connect sign-in

1. On **orcid.org** (not the sandbox): your name → **Developer tools** → register an app with the redirect URI `https://diafrischolars.com/contribute/orcid/callback`.
2. In `.env` on the server: `ORCID_CLIENT_ID`, `ORCID_CLIENT_SECRET`, `ORCID_SANDBOX=false`, `CONNECT_SIGN_IN=true`.
3. `php8.5 artisan optimize`.

## Running discovery on the server

Long runs keep going after you disconnect if you start them inside `tmux`:

```bash
ssh diafrischolars@SERVER_IP
tmux new -s discovery
cd ~/htdocs/diafrischolars.com
php8.5 artisan pipeline:committees https://conf.researchr.org/home/icse-2027
# Detach with Ctrl+B then D; come back later with: tmux attach -t discovery
```

`pipeline:committees` reads several kinds of committee page; pass as many as you like in one run:

| Site | Example URL | Photos |
|---|---|---|
| researchr (ICSE, FSE, ASE, MSR…) | `https://conf.researchr.org/home/fse-2027` (every committee) or one `/committee/…` page | yes |
| USENIX (Security, NSDI, OSDI, ATC) | `https://www.usenix.org/conference/usenixsecurity26/call-for-papers` | no |
| CHI | `https://chi2026.acm.org/selecting-a-subcommittee/` and `…/organizing-committee/` | organizers only |
| INFOCOM and similar lists | `https://infocom2026.ieee-infocom.org/committees` | no |

Add `--dry-run` to see who would be added without saving. People already in the queue, in the
directory or on the suppression list are skipped, matched by ORCID iD or by name and institution.
People checked in the last 180 days are skipped too (`--recheck` checks them again).

When ORCID shows no African tie, the person's own website is read too (the "Personal website" on
their researchr profile, or the links on their ORCID record): a degree or job at an African
institution, or being born or raised in an African country, makes a lead, with the line found
quoted in the review queue. African institutions are recognised from a list built from OpenAlex;
refresh it now and then with `php8.5 artisan pipeline:african-institutions`.
