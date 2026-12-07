---
name: "wix-to-wordpress-migration"
description: "Use when moving a Wix (or Strikingly or similar builder) site, such as a portfolio or small business, to WordPress on Hostinger: extracting images and text, rebuilding structure and links, importing to WordPress, a design-settings theme, GoDaddy DNS cutover and email anti-spoofing."
---

# Wix to WordPress migration (Hostinger)

Built from the gianteye.ca migration (Dec 2026). Wix has no export of code, pages or a database, so the work is: scrape what visitors see, pull originals from the Media Manager, rebuild the design, import the content. This skill is a living record: after a migration finishes, add what was learned under "Lessons log".

## Rules first
- Never deploy to, overwrite or delete an existing live site on the same hosting plan. A mistaken Git deploy once overwrote slowocean.ca and had to be restored from a backup. Build on a NEW site on a free temporary subdomain.
- Before any deploy, delete or DNS change, name the exact domain to the user in plain words and wait for a yes. These cannot be undone.
- No passwords, tokens or application passwords in chat or in git. Use a local `.env` that is gitignored.
- Self-host every image. Wix media (static.wixstatic.com) disappears when the Wix plan ends. Check that no `wixstatic.com` URLs remain in the new content.
- Keep the Wix site and domain alive for at least 2 weeks after cutover. Do not cancel anything without the owner's say-so.
- Only migrate the user's own site. Do not copy Wix templates or code; rebuild the layout.

## Extraction: what works and what does not
1. Wix dashboard or connector (best for originals). The Wix connector's Media API lists every file with its real filename, size and full-resolution URL: `GET https://www.wixapis.com/site-media/v1/files?mediaTypes=IMAGE&paging.limit=100&parentFolderId=<id>&paging.cursor=<cursor>`; folders from `/site-media/v1/folders`. The site root folder id is `media-root`; there are also `mobile-uploads` and user folders. This finds unused uploads that no page shows. Read-only; safe.
2. Originals URL trick: take the media id from any `static.wixstatic.com/media/<id>~mv2.<ext>` URL and drop everything after the extension (the `/v1/fill/...` resize part). What remains is the original upload. Never use the resized copies as sources.
3. Page content needs a real browser. Wix pages render with JavaScript. A plain page fetch may be refused, and a quick HTML fetch inflates image counts with thumbnails of related items. Use the built-in browser, Claude in Chrome or Playwright, wait for network idle, scroll to trigger lazy loading, and read only the `main` element. Record per page: title, headings, text, ordered image ids, iframes and video embeds, and all links.
4. The published site can be at a Wix subdomain (`name.wixsite.com/site`) even when the custom domain is shown; crawl that origin.
5. Cloud sandboxes often cannot reach `static.wixstatic.com` (proxy 403). Do not keep retrying. Run the download on the user's own computer with a short Python script, or ask them to connect a folder. If folder access is declined, give them the script and manifest instead.
6. Wix Stores, bookings, members, forms and blogs have separate export routes (CSV for products and orders and contacts; blog via RSS). A portfolio has none of these; check first.

## The two data files and how they join
- `manifest.txt`: one line per image: `folder|<32hex>~<ext>|original filename`. It knows nothing about pages.
- `content/site.json` (crawler output): per page, the ordered image ids, text, embeds and links.
- The join key is the 32-hex image id. Downloaded files are named `<first8hex>_<original name>.<ext>` because original names repeat (the same filename appears several times).
- Importer: upload every file to the WordPress media library and store the Wix id as hidden post meta; then for each project look up its image ids to build the gallery in the original order, set the first as featured image, and attach text, fields, video links and external links.
- Images on no page stay in the media library, unattached. Ask the owner which of them to publish.

## WordPress design that suits a portfolio
- Recommend WordPress over a static site when the owner wants to log in and add blog posts or artworks. Static plus a git-based CMS is lighter but needs maintenance of a login layer.
- Custom post type `artwork` (archive slug matching the old portfolio path), taxonomy `collection` for the Wix collections, fields: subtitle, materials, location, year, video URLs, external links, ordered gallery. Native meta boxes beat extra plugins. Blog is ordinary Posts.
- Menu from Wix: keep external links (for example a studio's other website) exactly. Check what sits under the Wix "More" item.
- Keep old URLs working: same path pattern where practical, 301 redirects in a `redirects.csv` for the rest (Wix uses `/post/<slug>` and `/portfolio-collections/<collection>/<slug>`).
- Strip Wix placeholder text such as "Create Your First Project". The Wix footer year can be a placeholder; use the current year.
- Text fields like materials, location and year are plain paragraphs in Wix. Do not guess them blindly: put the full text in the post body, fill fields only where the pattern is clear, then review with the owner.
- Minimal plugins: redirects, backups, optional SEO. WordPress also needs regular core and plugin updates; tell the owner.

## Hostinger facts (checked Dec 2026)
- Premium Web Hosting: 3 sites, 1 CPU core, 2 GB RAM, 20 GB disk. WordPress runs; Node.js and Next.js also run on Premium (tested). Shared plans stop requests after 120 seconds, no inbound WebSockets, no always-running workers.
- The Hostinger connector can list sites, install WordPress, deploy from Git (`hosting_deploy`, which OVERWRITES the target) and delete a site permanently. It has no backup or restore tools; restore in hPanel, Files, Backups.
- Test procedure: create a new temporary-subdomain site; confirm the domain with the user; `hosting_websites_list` and check the target is the new site; deploy or install; poll for completion; fetch the live URL; delete the test site only when the user says.
- Importing: a WordPress Application Password (created by the owner, kept in a local `.env`) with the REST API is the safest way to upload media and create posts. WP-CLI over SSH is faster if Premium SSH is available; verify before relying on it. Check the PHP upload limit; WordPress downsizes images above about 2560 px but keeps the original.

## Repo hygiene
- Do not commit the original images. A set of about 400 images can be 600 MB; GitHub blocks files over 100 MB and recommends repos under 1 GB. Gitignore `images/`, `.env`, `node_modules/`. Back the originals up outside git (external drive or cloud storage), because they become the only full-resolution copies once Wix is cancelled. Use Git LFS only if the owner wants originals versioned and accepts the cost.
- Commit: theme, mu-plugin for the post type, importer scripts, crawler, manifest, `content/site.json`, `redirects.csv`, reference screenshots, README, `.env.example`.

## Process
1. Inventory: list Wix sites and Media Manager folders (counts, sizes); crawl pages; compare used images against all uploads.
2. Download originals to the owner's computer; verify the count and log failures.
3. Crawl content with a real browser; take desktop and mobile screenshots for the design match.
4. Build the WordPress site on a temporary subdomain; theme, post types, menu.
5. Run the importer; verify every project, image counts, embeds, links, and no `wixstatic.com` URLs.
6. Compare against the screenshots; test the admin flow by creating and deleting a test post and a test artwork.
7. Push to GitHub (default private; ask).
8. Cutover only with an explicit yes: find where the domain is registered (Wix domain transfers have a lock period), lower the DNS TTL, add the domain to the new site, issue SSL, test redirects, switch DNS. Keep Wix for 2+ weeks.

## Keep a changelog from the first step
Keep `CHANGELOG.md` in the repo: one numbered entry per step, with what was done, why, what went wrong and the fix. Add an "Open items" list at the end. It is the record the owner asked for, and the source for updating this skill. Keep private details (hosting username, order id, personal email) out of public repos; put them in `.env`.

## Theme: let the owner change the look
- One PHP list of settings (key, label, type, default, group, "why") drives four things: Customizer controls, CSS variables printed in `wp_head` at priority 20 (after the stylesheet, or they lose), `window.<SITE>` options for JavaScript, and an "Appearance > Design guide" admin page. Add a `DESIGN.md` describing the same choices.
- Inside `<style>`, strip `<` and `>` from values; `esc_html` breaks font names with quotes.
- Effects that worked: accent-colour header that fades to transparent with a scroll progress line, a very subtle background glow, rounded corners on linked images, a custom cursor using `backdrop-filter: invert(1)` (falls back to `mix-blend-mode: difference`), sans-serif type.
- Phones need their own effects (no hover): full-screen translucent menu, tap ripple, tiles that light up when centred (IntersectionObserver, `rootMargin -42% 0px -42% 0px`), press feedback via the separate `scale` property (a fade-in's `transform` overrides it otherwise), released only after more than 8 px of real scrolling.
- A parent with `backdrop-filter` becomes the containing block for fixed children and stops their own `backdrop-filter` from seeing the page: position menus absolute with `height: 100dvh`.
- After every theme upload, clear the Hostinger cache (`hosting_cache_clear`) and bump the theme version, or the old CSS keeps being served.

## DNS cutover (GoDaddy registrar)
- Moving nameservers from GoDaddy to Hostinger leaves GoDaddy's old zone behind. Some ISP resolvers keep using it for days, so the site flips back to GoDaddy's `/lander` parking page. Fix: in that leftover zone, set A @ and www to the Hostinger addresses through the GoDaddy API (`PUT /v1/domains/{d}/records/{type}/{name}`). GoDaddy ignores NS edits inside its own zone; support can delete the zone. Simpler next time: keep DNS at GoDaddy and only change the A record.
- Before sending any credentials to the new site, check with an unauthenticated request that the address really answers as WordPress (`/?rest_route=/`). A stale resolver once sent an application password to GoDaddy's parking page. Pin the address while DNS is uncertain (`curl --resolve`, Playwright `--host-resolver-rules`, a hosts-file line, or patching `getaddrinfo` in Python).
- GoDaddy API: personal access token as Bearer; v1 and v3 record endpoints work. Domain forwarding is only in v2 and needs a customer id the token cannot look up, so the owner changes forwards in the dashboard. Microsoft 365 records from an old template are locked (`IMMUTABLE_RECORD ... part of [o365]`) even with no product; only support can remove the template. Redact `authCode` and contacts from domain GETs. In Git Bash use `MSYS_NO_PATHCONV=1` or `/v1/...` arguments get rewritten.
- Back up every zone to a JSON file before changing it.

## Email anti-spoofing
- Domain that never sends mail: `TXT @ "v=spf1 -all"` and `TXT _dmarc "v=DMARC1; p=reject;"`.
- Domain whose site sends form mail: the host's SPF include with `~all` and DMARC `p=none`; tighten only after a test message passes the checks in Gmail ("Show original").
- Never touch a domain with live email you are not working on.

## Open questions to ask early
- Where is the domain registered, and is it paid through the Wix plan?
- Keep the blog and CV? What is under any "More" menu?
- Public or private repo? Which unused uploads become content?

## Lessons log
(Add dated entries here after each migration: what failed, what the crawler missed, how long the importer took, which plugins were actually needed.)
- 2026-12-06 (gianteye.ca, planning stage): 392 images (about 600 MB) in the Media Manager but only 361 used on pages; page-fetch tools refused the site while a real browser worked; cloud sandbox could not reach wixstatic.com.
- 2026-12-07 (gianteye.ca, done): portfolio data came cleanly from the Wix Portfolio API; the crawl covered the other pages. Wix pages never reach "networkidle": wait for load plus a few seconds. Importer stores the Wix id as meta so re-runs update instead of duplicating; automatic retries on media uploads created duplicates. Post meta shows in REST only if the post type supports `custom-fields`. Lint PHP before upload, and upload a newly required file before the file that requires it. `.env` values can contain spaces: parse with Python, never shell-source. Plugins trimmed to the minimum. Most time went to the DNS flip-back (see "DNS cutover"), not the import.
- 2026-12-07 (robotcafe.ca, starting): Strikingly also renders with JavaScript; same crawl approach. Each site should get its own look built on the same design-settings system.