# GIANT EYE (gianteye.ca)

Portfolio site of Nicolas de Cosson: interactive art, installation art and public sculpture.
Moved from Wix to WordPress on Hostinger in December 2026. This repo holds the theme, the
plugin, the import scripts and the exported Wix content. It does not hold the original images.

## What is where

| Path | What it is |
|---|---|
| `DESIGN.md` | Colours, fonts, effects and why; where to change them. |
| `CHANGELOG.md` | Every step of the migration, problems and fixes. |
| `theme/gianteye/` | The WordPress theme: black, minimal, image-first. Rebuilt from scratch to match the Wix look. |
| `plugins/gianteye-core/` | The plugin: Artwork post type, Collections, artwork fields (details, videos, gallery), Wix-style URLs, contact form `[gianteye_contact]`. Kept out of the theme so content survives a redesign. |
| `scripts/import_site.py` | Imports everything into WordPress through the REST API. Safe to re-run. |
| `scripts/wp.py` | Small REST client used by the importer. Reads `.env`. |
| `scripts/hostinger_upload.py` | Uploads theme or plugin files to the site through Hostinger's file upload URL. |
| `download_images.py`, `manifest.txt` | Download all 392 original images from Wix (`manifest.txt` lists them). |
| `tools/crawl_wix.mjs` | Crawled the published Wix site with Playwright into `content/site.json` plus screenshots. |
| `tools/shoot_new.mjs` | Screenshots of the new site, desktop and mobile, into `reference/new/`. |
| `content/wix_portfolio.json` | All 40 projects from the Wix Portfolio API: text, details, ordered images and YouTube links. |
| `content/wix_blog.json` | The 4 blog posts from the Wix Blog API, with formatting and image order. |
| `content/site.json` | What visitors saw on every Wix page (text, images in order, links, embeds). |
| `reference/screenshots/` | The old Wix site. `reference/new/` is the new site. |
| `redirects.csv` | Old Wix URL to new path. Almost all are identical, so no redirects are needed. |
| `scripts/godaddy.py` | Read-only GoDaddy API helper (token in `.env`); `godaddy_fix_*.py`/`godaddy_clean_*.py` are the one-off DNS changes, with backups in `content/dns/`. |
| `tools/check_live.mjs`, `tools/check_mobile.mjs` | Browser checks of the live site on desktop and phone (screenshots to `reference/check/`). |
| `files/` | The CV PDFs (the two Wix videos are kept locally, not in git). |
| `gianteye-handoff/HANDOFF.md` | The original migration plan. |

## Where the originals are

The 392 full-resolution images (about 600 MB) and the two videos are **not** in git.

- Local copy: `images/` and `files/*.mp4` in this folder on Nicolas's computer.
- Second copy: the WordPress media library on Hostinger. WordPress keeps each original file next to its resized copies.

Each upload in WordPress carries its Wix ID in the hidden field `ge_wix_id`, and the file name starts with the first 8 characters of that ID.

## Adding work (no code needed)

Log in at `https://gianteye.ca/wp-admin`.

- **New artwork:** Artworks > Add New Artwork. Title, description, pick a Collection, set a Cover image. In the box below the editor add detail rows (for example "Date / 2024"), video links (one per line) and gallery images (drag to reorder).
- **New blog post:** Posts > Add New.
- **Collection order:** each artwork's "Order" field (Page Attributes) sets its place on the collection page; lower numbers first.
- **Design (colours, glow, cursor, fonts, corners):** Appearance > Customize > GIANT EYE design. Appearance > Design guide shows everything at a glance. Details in `DESIGN.md`.
- **Contact form:** put `[gianteye_contact]` on any page. Messages go to the site's admin email.

## Rebuilding or re-importing

1. `python download_images.py` to fetch the originals into `images/` (only needed if `images/` is lost and Wix still exists).
2. Copy `.env.example` to `.env` and fill it in. Create the application password in WordPress under Users > Profile > Application Passwords. Never commit `.env`.
3. `python scripts/import_site.py media`, then `content`, then `verify`. Each step can be run again; existing items are updated, not duplicated.

## Deploying theme or plugin changes

Edit the files here, then upload only the changed files to `wp-content/themes/gianteye/` or
`wp-content/plugins/gianteye-core/` of **gianteye.ca**, either in hPanel's File Manager or with
`scripts/hostinger_upload.py` (it needs a fresh upload URL from Hostinger, which fixes the target site).
slowocean.ca is on the same Hostinger account: always check the target domain before uploading.

## Status
Live at https://gianteye.ca since 2026-12-07. Open items are listed at the end of `CHANGELOG.md`.
If a computer still lands on GoDaddy's `/lander` page, its DNS has the old route cached:
see CHANGELOG entries 9, 10 and 16-18.

## Upkeep

WordPress needs core, theme and plugin updates. Keep the plugin list short.
