# Contributing to DiAfriScholars

Thank you for helping. DiAfriScholars is an open directory of African researchers and scientists working outside Africa, at every career stage, where every entry links to the public evidence behind it.

There are two very different kinds of contribution, and they go through different doors:

| You want to… | Do this |
|---|---|
| Add a scholar, or correct or remove a profile | Use the **form on the website** ("Add a scholar", or "Correct or remove this profile" on any profile). **Never** a GitHub issue or pull request. |
| Nominate a listed scholar for Scholar of the Month | Open an issue with the **Nominate a Scholar of the Month** template. |
| Report a bug or suggest an improvement | Open a GitHub issue. |
| Fix a bug, improve the design, docs or code | Open a pull request (see below). |
| Report a security problem | Contact the maintainers privately. Do not open a public issue. |

## Why scholars are not added through GitHub

A directory entry is information about a real person. Submissions through the website go to a private review queue: a maintainer checks the evidence, and nothing becomes public until it is approved. An issue or pull request would publish someone's details before anyone checked them, and would stay in the repository history even if removed. Removal requests are handled privately for the same reason.

## Ground rules

These apply to every contribution, code included.

- **No real personal data in the repository.** Issues, pull requests, test fixtures, seeders and screenshots use fictional people only. Fictional sites use the reserved `.example` domain (for example `https://northgate.example/people/ada`). Do not paste names, emails or profile links of real people into issues or pull requests.
- **Never commit secrets or private data.** That means `.env`, the database (`database/*.sqlite`), anything in `storage/`, and API keys. Leads found by the discovery pipeline are private and stay in the database.
- **Evidence or nothing.** A record is published only with a public source for the person's current role and one for their tie to an African country. A name is never evidence. Code that publishes or edits records must keep this rule.
- **Removals are final.** A removed person goes on a suppression list so they are never re-added. Do not add code paths that bypass it.
- **Only the researcher says what they are open to** (mentoring, examining and so on). Never infer it, and never let maintainers or imports set it.
- **Respect sources.** Use public APIs (OpenAlex, ORCID, ROR, Wikidata) and honour `robots.txt`. Do not add scrapers for Google Scholar, LinkedIn, ResearchGate or any site that forbids automated access.

## Setting up locally

You need PHP 8.4 or newer, Composer, and a current Node.js (22 or newer).

```bash
git clone https://github.com/elijahadejumo/DiAfriScholars.git
cd DiAfriScholars
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --seed      # fictional sample records only
php artisan storage:link
php artisan serve               # http://localhost:8000
```

Create an admin account to try the review queue at `/admin/login`:

```bash
php artisan admin:user you@example.org --name="Your Name"
```

Run `npm run dev` alongside `php artisan serve` if you are changing styles or scripts, so changes appear without rebuilding.

## How the code is organised

The app is modular ([nwidart/laravel-modules](https://github.com/nwidart/laravel-modules)). Each module under `Modules/` owns its routes, views, migrations, config and tests:

| Module | Owns |
|---|---|
| `Scholars` | The scholar record, enums, country and discipline helpers |
| `Catalog` | The public site: home, directory, profiles, field and country pages, open data |
| `Features` | Scholar of the Month |
| `Contributions` | The public "Add a scholar" form |
| `Pipeline` | Private discovery (OpenAlex, ORCID), scoring, link checks, publishing and removals |
| `Admin` | Maintainer login, review queue, editing, imports, suppression list |
| `Connect` | Researchers saying what they are open to, after signing in with ORCID |

Put new code in the module that owns the feature. One shared Tailwind CSS build in `resources/` styles every module. If you create a module with `php artisan module:make`, delete the generated example controller, views and resource routes before you add your own.

## Making a change

1. Open an issue first for anything larger than a small fix, so we can agree on the approach.
2. Create a branch from `main`.
3. Write or update tests in the module's `tests/` folder. Feature tests that call outside services must fake them with `Http::fake()`; tests never reach the internet.
4. Before you push, run:

   ```bash
   php artisan test          # all tests must pass
   vendor/bin/pint           # code formatting
   npm run build             # styles and scripts build cleanly
   ```

5. For changes to pages, check them on a phone-sized screen (about 375px wide) and a wide desktop. Nothing should scroll sideways.

## Writing for the site

The site is read by researchers, students and the public, many reading in their second or third language.

- Use plain, direct English and short sentences.
- Say what something does, not how it is built (for example "We check that the page names the person", not "The pipeline validates the DOM").
- Keep the visual style: mostly white, with forest green and ocean blue accents, and the existing component classes (`btn-primary`, `card`, `chip` and so on).

## AI-assisted contributions

You may use AI tools (chat assistants, coding assistants, agents) to help with code, tests and documentation. You are responsible for everything you submit, exactly as if you had written it yourself.

**For code and documentation**

- **Understand every line.** Read and test what the tool produced. If you cannot explain a change in review, do not submit it.
- **Say so in the pull request.** Tick the AI box in the pull request template and name the tool, for example "Tests and first draft written with an AI assistant, reviewed and edited by me." This helps reviewers; it does not count against you.
- **Run the checks yourself.** All tests pass, `vendor/bin/pint` is clean, and the pages work on a phone and a desktop. "The AI said it works" is not a check.
- **Keep changes small and on topic.** AI tools tend to rewrite more than asked. Remove unrelated edits, renamed variables and reformatted files before you submit.
- **Check the claims.** Verify that functions, packages, API endpoints and settings the tool mentions really exist in this codebase and in the versions we use. Do not add a dependency an assistant suggested without checking it is real, maintained and needed.
- **Only submit what you have the right to.** Do not submit output that reproduces code or text under an incompatible licence.

**Never use AI for scholar data**

AI tools invent plausible names, job titles, universities, links and quotes. In a directory of real people, a wrong entry misrepresents someone. So:

- Do not submit scholars, evidence links, quotes, education, fields or photos that an AI tool produced or "found".
- Every source on a submission must be a page you opened yourself. The quote must be copied from that page word for word.
- Do not ask an AI tool to write a Scholar of the Month feature about a real person. Features are written from public sources and approved by the scholar.
- Fictional sample data for tests and seeders may be drafted with AI, but must stay obviously fictional and use `.example` domains.

**Protect private data**

- Do not paste the contents of `.env`, the database, the review queue, server logs or anyone's personal details into an AI tool. Many tools keep what you send.
- Do not give an AI agent your admin login or API keys.

**Agents and automation**

- Do not point automated agents at the website's contribution form, the admin area or the discovery pipeline. Bulk or automated submissions are treated as spam and the sender may be blocked.
- Do not open issues or pull requests generated in bulk by an agent. One person, one reviewed change at a time.
- If an AI agent works in this repository, it must follow this file. `AGENTS.md` holds tooling setup for agents; it does not override these rules.

## Pull requests

- Keep each pull request to one change, and explain what it changes and why.
- Link the issue it closes.
- Add before-and-after screenshots for visual changes, using the fictional sample data.
- Note anything a reviewer should check by hand.

A maintainer will review your pull request. Some changes, especially anything touching publishing, removals or personal data, may take longer to review.

## Data licence

The directory's data is published under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/) and can be downloaded from `/data` on the site.
