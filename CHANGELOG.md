# Changelog

A record of every step of the gianteye.ca move from Wix to WordPress (Hostinger): what was
done, how, what went wrong and how it was fixed. Written so the process can be repeated, or
turned into a skill. Newest entries at the bottom of each day. No passwords or tokens here.

## 2026-12-06

### 1. Inventory and export from Wix
- Wix site: Free plan, portfolio + blog. No code or database export exists in Wix.
- Used the Wix connector (read-only REST calls) instead of scraping where possible:
  - Portfolio: `POST /portfolio/v1/projects/query`, then `GET /portfolio/v1/projectItems/{id}/items`.
    Gallery order = item `sortOrder` ascending. Saved to `content/wix_portfolio.json` (40 projects).
  - Blog: `GET /blog/v3/posts?fieldsets=RICH_CONTENT`; Ricos nodes flattened to simple blocks.
    Saved to `content/wix_blog.json` (4 posts).
  - Media: `GET /site-media/v1/files` per folder, for images, videos and PDFs.
- The 32-hex Wix media ID is the join key between every file. Local file names are
  `<first 8 hex>_<original name>` because original names repeat.
- `download_images.py` + `manifest.txt` fetched 392 originals (~600 MB) to `images/` (not in git).
- Lesson: connector results over ~100k characters are truncated. Return compact output, and
  pad it so the tool saves it to a file, then process the file with Python.

### 2. Crawl of the published site (`tools/crawl_wix.mjs`)
- Playwright, 51 pages, text + ordered images + embeds + links into `content/site.json`,
  plus full-page screenshots in `reference/screenshots/`.
- Problem: every page timed out waiting for `networkidle` (Wix never goes idle).
  Fix: wait for `load`, then a fixed 3 s, then scroll for lazy images. Concurrency 4, 2 tries.
- Screenshots were 118 MB of PNG; converted to JPG at 2/3 size (~10 MB) before committing.

### 3. Theme and plugin, built from scratch
- `plugins/gianteye-core`: Artwork post type, Collection taxonomy, artwork fields (details,
  videos, ordered gallery) in a native meta box, Wix-style URLs, 404 redirects for old paths,
  contact form shortcode `[gianteye_contact]` (honeypot + 3 s minimum).
  Content model lives in the plugin so it survives a theme change.
- `theme/gianteye`: black, minimal, image-first; templates for home (hero video), collections,
  artwork, pages, blog, 404; mobile menu and lightbox in `assets/site.js`.
- URLs kept identical to Wix: `/portfolio-collections/<collection>/<slug>`, `/post/<slug>`.
- Problem: `/post/hello-world/` gave 404. `update_option('permalink_structure')` does not
  update the in-memory rewrite rules. Fix: `$wp_rewrite->set_permalink_structure()` then flush.

### 4. Hosting
- New WordPress site on a Hostinger temporary subdomain (never touching slowocean.ca on the
  same account). Theme and plugin uploaded with `scripts/hostinger_upload.py`
  (TUS upload URL from the Hostinger connector, which fixes the target domain).
- Problem: plugin install refused in wp-admin on the temp site; uploading files directly worked.
- Linting PHP locally: Docker was not running; used a portable PHP (`php -n -l`).

### 5. Import (`scripts/import_site.py`, phases media / content / verify)
- REST API with an application password from a gitignored `.env`.
  Use `?rest_route=` URLs (work before pretty permalinks).
- Each upload stores its Wix ID in `ge_wix_id`, so re-runs update instead of duplicating.
- Problem: artwork meta was not saved. Post meta only shows in REST if the post type
  supports `custom-fields`. Fixed and re-ran the content phase.
- Problem: upload retries created 2 duplicate media items. Deleted after checking each had a
  tagged twin and was unused; media uploads now have no retry.
- Problem: shell-sourcing `.env` split the password at its spaces. Parse `.env` in Python only.
- Verify: 40 artworks, 4 posts, 4 pages, 396 media, image/video counts match, no
  `wixstatic.com` or temporary-domain URLs left. Wrote `redirects.csv` (old = new paths).

### 6. Domain cutover
- Domain stays registered at GoDaddy; owner switched its nameservers to Hostinger.
- Hostinger switched `siteurl`/`home` to https://gianteye.ca by itself; content URLs rewritten.
- SSL (lifetime, auto) active on the apex domain; HTTPS redirect on; CDN on.
- Problem: the site came and went for a while. DNS propagation: resolvers update at
  different times. 147.79.79.113 is Hostinger's parking page; the real server was 86.38.202.62.
- Open: `www.gianteye.ca` HTTPS failed at first (through cdn.hstgr.net); recheck.
- Wix site is kept alive for at least 2 weeks.

### 7. Fixes after the first look
- Purple band behind the header when logged in: the admin toolbar. Header now offsets by the
  toolbar height (32 px, 46 px at ≤782 px, 0 at ≤600 px).

### 8. Polish (theme 1.1.0)
- Custom cursor: a white dot with `mix-blend-mode: difference` (shows as the negative of what
  is under it). Follows the mouse with easing; grows to 56 px over links, 90 px over image
  tiles, shrinks over text fields. Mouse only, and off when the visitor asks for reduced motion.
- Magnetic wobble: menu items, buttons and tiles lean toward the cursor and spring back.
- Images fade up as they scroll into view (only when JavaScript runs, via an early `js` class).
- About page: photo beside the text on wide screens (`page-slug-<slug>` body class).
- Problem: the fade-in transition overrode the wobble transition on tiles. Fix: one combined
  `transition` rule for elements that have both.
- Site icon: 512 px square crop of the iris image centred on the pupil
  (`files/icon/gianteye-icon.png`), uploaded through REST and set with
  `POST /wp/v2/settings {"site_icon": <media id>}`.
- About page (1.1.1): text column plus a fixed 300 px photo column that stays in view
  while scrolling. A first version gave the photo only ~176 px.
- Deploy: changed theme files uploaded with `scripts/hostinger_upload.py`, then
  `hosting_cache_clear` for gianteye.ca. Without the cache clear, the plain address kept
  serving the old page (old CSS version, no icon) while `?nocache=` showed the new one.
- Checked in a real browser (Playwright): no JS errors; cursor 56 px over links, 90 px over
  tiles; nav links move a few px toward the cursor; tiles fade in.

### 9. Stale DNS on the working computer, and a safety check
- Problem: REST calls from this PC suddenly failed. This PC's resolver still returned
  GoDaddy's parking address (3.33.130.190, a `/lander` redirect) after the nameservers had moved,
  while Google, Cloudflare and Hostinger's own DNS gave Hostinger addresses. Flushing the
  Windows DNS cache needs admin rights.
- Risk found: that parking server has a valid certificate for the domain, so one REST call
  sent the application password to GoDaddy's parking page before failing. Regenerate the
  application password.
- Fix in `scripts/wp.py`:
  - `preflight()`: before the first authenticated call, an unauthenticated
    `GET /?rest_route=/` must return WordPress JSON, or it stops and sends no password.
  - `WP_RESOLVE=<ip>` pins the hostname to a known server address (like `curl --resolve`).
    For Playwright, use `--host-resolver-rules=MAP gianteye.ca <ip>`.
- Lesson for the skill: during any DNS change, check what *this* computer resolves before
  sending credentials, and pin the address if it disagrees with the authoritative DNS.

### 10. Why the site keeps flipping back to GoDaddy ("/lander")
- The .ca registry, Google, Cloudflare, Quad9 and OpenDNS all point to Hostinger.
- The home router (192.168.1.1, with the ISP behind it) still believes the nameservers are
  GoDaddy's ns49/ns50.domaincontrol.com. GoDaddy still hosts the old zone, which answers with
  its parking addresses (3.33.130.190, 15.197.148.33) and re-announces its own nameservers
  (TTL 1 h). Resolvers that refresh nameservers from the old zone itself keep going back to
  GoDaddy: a "ghost" delegation. It flips as their caches expire and refill.
- Fix: delete or empty the old zone at GoDaddy (and any domain forwarding), then wait about a
  day. Restarting the router or using 1.1.1.1 fixes it for one home only.
  Transferring the domain does not fix this any faster.
- Lesson for the skill: after a nameserver change, also remove the domain's DNS zone and
  forwarding at the old provider, and test with the local resolver, not only 8.8.8.8.

### 11. Plugins trimmed
- Turned off (not deleted) Hostinger AI, Hostinger Hub (onboarding) and Hostinger Reach
  through REST: `POST /wp/v2/plugins/<plugin> {"status": "inactive"}`.
- Kept: GIANT EYE Core, Hostinger Tools, LiteSpeed Cache. Site checked: home page 200.

### 12. Theme 1.2: header, glow, jelly cursor, rounded tiles, sans-serif headings
Requested by Nicolas after seeing 1.1.
- Font: Playfair Display (serif) removed; headings, logo and tile titles use Space Grotesk
  (the body font). Reason: serifs were hard to read.
- Header: violet gradient, solid on the left and fading to transparent on the right, over a
  12 px backdrop blur. On scroll: header tightens (64 to 52 px) after 80 px, the violet hue drifts
  toward blue with page progress, and a 1 px line of light along its bottom grows with
  page progress. Driven by CSS variables `--scroll` and `--top` set in `site.js` (one rAF per
  scroll event).
- Light from within: `body::before` holds three faint radial glows (violet 10 %, teal 6 %,
  amber 3 %) that drift and breathe over 48 s; `body::after` is a 5 % violet glow that trails the
  mouse very slowly (`--mx`, `--my`). Animation off for reduced motion.
- Cursor wobble: springs (value + velocity) on size and on a stretch along the direction of
  travel, so the dot squashes as it moves and settles with a small bounce. First version
  stretched to 1.6x on fast moves; toned down to about 1.3x at most.
- Rounded corners (14 px) on all images that open another page: collection tiles, artwork
  tiles, blog list images. Sub-menu rounded too.
- `tools/check_live.mjs [ip]`: screenshots (home top/scrolled, cursor moving, collection,
  phone) into `reference/check/` (not in git), and logs JS errors.
- Note: many artwork images have black backgrounds, so on dark tiles the rounded corner and
  tile edge barely show, and against the glow a faint square can show around round images.

### 13. Theme 1.3: design settings, Design guide, DESIGN.md; glow 10 % brighter
Requested by Nicolas: one place listing colours, fonts and design choices, and an easy way
to change them.
- `theme/gianteye/inc/design.php`: one list of settings (`gianteye_design_settings()`: key,
  label, type, default, range, group, reason) drives four things:
  1. Customizer panel "GIANT EYE design" (live preview, Publish to apply): accent colour,
     colour drift, background, second glow colour, glow brightness, glow motion, mouse glow,
     corner roundness, cursor on/off, cursor size, wobble, magnetic pull, heading and body font.
  2. CSS variables printed in `<head>` at priority 20 (after the stylesheet, so they win).
     The accent hex becomes hue/saturation/lightness; lightness is clamped to 22-58 % so the
     menu stays readable whatever colour is picked.
  3. `window.GE` settings for `site.js` (cursor, size, wobble, magnet, mouse glow).
  4. Appearance > Design guide: header and type preview, swatches, every setting with
     current value, default and reason, the design principles, and a button to the panel.
- Fonts: only the chosen ones load from Google Fonts. Choices: Space Grotesk, Inter, DM Sans,
  Manrope, IBM Plex Sans, Archivo, Playfair Display.
- Glow brightness default 110 % (all glow alphas multiplied by `--glow`).
- `DESIGN.md` in the repo: same reference for developers and for a future skill.
- Gotchas: printing the variables before the stylesheet let the stylesheet's `:root` defaults
  win (moved to priority 20); `esc_html()` inside `<style>` would turn font-name quotes into
  `&quot;` (strip `<` and `>` instead; values come from fixed lists).
- Tested: colour conversion and head output offline with PHP stubs; Design guide rendered
  offline and screenshotted; live site has the variables, no JS errors. The wp-admin screens
  themselves need Nicolas's login to check.
- Upload order: new `inc/design.php` before the `functions.php` that requires it, so the site
  never loads a missing file.

### 14. Theme 1.4: mobile
Requested by Nicolas: the cursor, wobble and glow effects don't show on a phone (no mouse, no hover).
- Full-screen menu (≤760 px) in the accent colour with a glow; large heading-font links slide in
  one after another (`--i` index set in JS, 60 ms apart); "Menu" becomes "Close"; page scroll
  locked while open; Escape closes; closes when the window gets wider.
  - Problem: the header's `backdrop-filter` makes it the containing block for fixed children,
    so the panel is `position: absolute; top: 100%; height: 100dvh` instead of `fixed`.
  - Problem: a 97 % opaque panel let the hero image show through with a visible edge; now opaque.
- Tap ripple: on touch, a negative (`mix-blend-mode: difference`) circle blooms from the tap and fades (0.65 s).
- Tiles light up: an IntersectionObserver with a band across the middle of the screen
  (`rootMargin: -42% 0px -42% 0px`) marks one tile `.in-focus`: accent glow around it, image
  slightly brighter and larger; the background light glides toward it (`@property --mx/--my`
  registered so the variables can transition).
- Tiles sink a little (`scale(.97)`) when pressed.
- New Customizer switches under Mobile: "Tap ripple", "Tiles light up as you scroll"
  (added to the settings list only; panel, guide and script picked them up automatically).
- `tools/check_mobile.mjs [ip]`: iPhone 13 emulation; checks the menu, the tile focus and the ripple.
- Testing note: synthetic taps on a tile follow the link. Fire a `pointerdown` from script to
  test the ripple without navigating. The Digital Performances collection's slug is `digital-art`.

### 15. Theme 1.5: feedback round on 1.4
- Menu: now about 25 % transparent with a 36 px blur (the page glows through). The header drops
  its own blur while the menu is open, because a parent with `backdrop-filter` stops a child's
  `backdrop-filter` from seeing the page behind. Lower blur values left a hard line at the
  bottom edge of the hero image.
- Cursor "invert not really working": on a near-black site, `mix-blend-mode: difference` of a
  dark photo is a milky pale wash, so it reads as a white blob. Now
  `backdrop-filter: invert(1) contrast(1.35) saturate(1.4)` on a transparent dot: a crisp
  negative. The blend mode stays as the fallback (`@supports`).
- Tile light-up on phones 10 % softer. Found that Nicolas had set Glow brightness to 300 % in
  the Customizer, which also triples the tile glow and the menu glow; left his setting alone.
- Press feedback was not working. Cause: `.js .reveal.is-in { transform: none }` has a stronger
  selector than `.card:active { transform }`. Fix: use the separate `scale` property
  (`.is-pressed { scale: .95 }`), set by JS on `pointerdown` (iOS applies `:active` unreliably).
  The press is released on pointerup or cancel, or when the page actually scrolls more than 8 px.
  Layout shifts from images loading fire scroll events too, so any scroll at all is not
  enough to cancel it.
- Dropped: GoDaddy API (Nicolas: not needed).

### 16. "Pages revert to GoDaddy whenever we make changes"
- Sampled the home router's DNS every 10 s for a minute: it returned GoDaddy's parking
  addresses (3.33.130.190, 15.197.148.33) every time, while reporting Hostinger's nameservers.
  GoDaddy's ns49/ns50.domaincontrol.com still serve the old zone.
- So the redirect is constant on this network; changes to the site don't cause it. A page that
  "works" is coming from the browser's cache or a connection it already had open. After a change
  the browser fetches fresh, does a new DNS lookup, gets GoDaddy's address, and lands on `/lander`.
  Theme uploads and cache clears only touch Hostinger, which this router never asks.
- Fix still pending, on Nicolas's side: remove the old zone and forwarding at GoDaddy (or ask
  GoDaddy support to), and/or set this computer's DNS to 1.1.1.1 / 1.0.0.1.
- Lesson for the skill: when a site "comes and goes", sample the local resolver repeatedly
  before blaming the site; a browser cache can make a broken DNS look intermittent.

### 17. GoDaddy API: the leftover zone found
- Nicolas created a GoDaddy personal access token "gianteye_dns" (stored only in the gitignored
  `.env` as `GODADDY_TOKEN`; to be deleted in GoDaddy afterwards). It was pasted in chat: in future,
  put tokens straight into `.env`.
- GoDaddy v1 endpoints accept the token as `Authorization: Bearer <token>` with `Accept: application/json`.
  `GET /v1/domains/gianteye.ca` and `GET /v1/domains/gianteye.ca/records` both worked.
- `scripts/godaddy.py`: GET-only helper. It hides contact details and the transfer code
  (`authCode`): the first call printed them before this was added. The domain is locked, but
  regenerating the transfer code is advised.
- Git Bash turns `/v1/...` arguments into Windows paths: run with `MSYS_NO_PATHCONV=1`.
- Registry: nameservers are Hostinger's (aurora/nebula.dns-parking.com), status ACTIVE, locked,
  auto-renew, expires 2029-05-01.
- GoDaddy still hosts the old zone, which is what stuck resolvers (like the ISP's) keep asking:
  - `@` A = "Parked" (the `/lander` page)
  - `@` NS = ns49/ns50.domaincontrol.com (keeps sending resolvers back to GoDaddy)
  - `www` CNAME = pointing.wixdns.net (the old Wix site)
  - `_domainconnect` CNAME (GoDaddy helper)
  Backup: `content/dns/godaddy_gianteye_zone_backup_2026-12-06.json`.
- Hostinger's DNS rotates its CDN addresses every 30 s (TTL 30), so copying addresses into
  GoDaddy is only a stopgap; pointing the leftover zone's NS at Hostinger is the real fix.
- Proposed change (waiting for Nicolas's yes, gianteye.ca only): leftover zone NS -> Hostinger's
  nameservers; `@` A -> two current Hostinger addresses as a stopgap; `www` -> gianteye.ca.

### 18. GoDaddy leftover zone fixed for gianteye.ca; other domains checked
Approved by Nicolas ("delete the landing page ... for any of the pages"). Changed gianteye.ca only,
with `scripts/godaddy_fix_gianteye.py` (`PUT /v1/domains/{domain}/records/{type}/{name}`):
- `@` A: "Parked" (the `/lander` page) -> 147.79.72.178, 88.223.87.19 (Hostinger CDN; both checked
  to serve the site over HTTPS before the change).
- `www` CNAME: pointing.wixdns.net (old Wix) -> www.gianteye.ca.cdn.hstgr.net (same as Hostinger's zone).
- `@` NS -> Hostinger's: GoDaddy returned 200 but kept its own ns49/ns50. GoDaddy does not let
  you change the NS records inside a zone it hosts.
- Result: GoDaddy's servers now answer with Hostinger addresses; the home router went straight
  to Hostinger and https://gianteye.ca opened from this PC with no pinning.
- Watch: the two addresses in GoDaddy's leftover zone are fixed copies of Hostinger CDN
  addresses, which rotate. Recheck in a few weeks (`nslookup gianteye.ca ns49.domaincontrol.com`,
  then curl those IPs with `--resolve`). The lasting fix is for GoDaddy support to delete the
  leftover zone for gianteye.ca.
- Other domains (read-only, nothing changed):
  - slowocean.ca: nameservers at Hostinger, no GoDaddy zone, resolves correctly everywhere. Nothing to do.
  - robotcafe.ca: DNS live at GoDaddy; forwards (301) to robotcafe.mystrikingly.com. Working; no lander.
  - ndecosson.ca: DNS live at GoDaddy, Microsoft 365 email (MX, autodiscover, SPF), www -> Tumblr.
    Do not change without care: it carries email.
  - starlightstriders.ca: parked (`@` A = "Parked", the lander). Needs a destination from Nicolas.
- Backups of all zones read: `content/dns/`.
- Lesson for the skill: after moving nameservers away from GoDaddy, the old zone stays and keeps
  serving its parking record to resolvers that cached GoDaddy as authoritative. Either have the
  zone deleted, or make its records match the new host. Check the other domains on the account
  first: some (email, forwards) rely on GoDaddy DNS on purpose.

### 19. ndecosson.ca cleaned up (forward still to change)
Nicolas: ndecosson.ca should forward to gianteye.ca; no Microsoft email, no Tumblr.
- Found: ndecosson.ca forwards (GoDaddy forwarding, 301) to ndecosson.wixsite.com/gianteye, the old
  Wix site, which disappears when Wix is cancelled.
- `scripts/godaddy_clean_ndecosson.py` (ndecosson.ca only; backup in `content/dns/`):
  - deleted Tumblr (`tumblr` A), GoDaddy mail leftovers (calendar, fax, files, ftp, imap, mail,
    mobilemail, pop, smtp)
  - `www` -> `@`, so www follows the same forward (was domains.tumblr.com)
  - `TXT @` -> `v=spf1 -all` and `_dmarc` -> `v=DMARC1; p=reject;`: says no mail comes from this
    domain, so nobody can send mail pretending to be it. Replaced the Microsoft tenant TXT.
  - GoDaddy refused (409 CONFLICTING_STATUS) to delete the Microsoft 365 records (MX, autodiscover,
    email, lyncdiscover, msoid, sip, SRV): they are locked while a Microsoft 365 product is
    attached to the domain in the GoDaddy account.
- GoDaddy's forwarding API is v2 only (`/v2/customers/{customerId}/domains/forwards/{fqdn}`) and
  needs the account's customer id, which the token cannot look up (`/v2/customers/me` 404,
  `/v1/shoppers/me` 401). The v3 API has no forwarding. So the forward target is changed by
  Nicolas in GoDaddy's dashboard.
- For Nicolas: (1) GoDaddy > ndecosson.ca > Forwarding: change to `https://gianteye.ca`,
  Permanent (301), "forward only". (2) GoDaddy > Email & Office: remove or cancel the Microsoft
  365 product on ndecosson.ca (check whether it is billed); after that the locked records can be
  deleted.

### 20. Robot Café hand-off; skill lessons
- Wrote `C:\Users\DenmanNic\Projects\RobotCafe\HANDOFF.md` (start here), a `CHANGELOG.md` there,
  and copied the reusable scripts (wp.py, hostinger_upload.py, godaddy.py) plus gianteye patterns
  (`reference/from-gianteye/`). The desktop agent's plan in `robotcafe-handoff/` stays as is.
- Found: a robotcafe.ca WordPress site already exists on Hostinger (third and last slot), reachable
  before cutover at 86.38.202.62; robotcafe.ca DNS is at GoDaddy, forwarding to Strikingly, no email.
- Recommended cutover for robotcafe.ca: keep DNS at GoDaddy and change only the A record (avoids
  the leftover-zone problem gianteye hit).
- Added a dated Lessons entry to the `wix-to-wordpress-migration` skill. That copy is a local
  synced file, not saved to the account. The same lessons are in the RobotCafe hand-off.

### 21. Anti-spoofing review; ndecosson.ca forward done; Robot Café repo published
- ndecosson.ca: Nicolas changed the GoDaddy forward. Checked: http, https and www all answer
  301 to https://gianteye.ca/.
- Microsoft 365 leftovers on ndecosson.ca: Nicolas has no email product in GoDaddy, yet the records
  stay locked. Delete through the v3 API is refused with `IMMUTABLE_RECORD ... part of [o365]`: an
  old Office 365 DNS *template* is attached to the zone, with no product behind it. Only GoDaddy
  support can detach it ("remove the Office 365 DNS template from ndecosson.ca"). Harmless meanwhile:
  `v=spf1 -all` + DMARC `p=reject` mean no one can send mail as ndecosson.ca.
- Anti-spoofing (SPF/DMARC) by domain:
  | Domain | Records | Done |
  |---|---|---|
  | ndecosson.ca | `v=spf1 -all`, DMARC `p=reject` (entry 19) | yes |
  | gianteye.ca | Hostinger defaults: SPF include Hostinger `~all`, 3 DKIM CNAMEs, DMARC `p=none`, Hostinger MX | left as is: the contact form sends mail; tighten only after a delivery test |
  | slowocean.ca | Titan email: SPF include Titan `~all`, DMARC `p=none` | off-limits, not touched |
  | robotcafe.ca | no email records yet | at cutover add Hostinger SPF + DMARC `p=none` (in RobotCafe/HANDOFF.md) |
  | starlightstriders.ca | parked, nothing | proposed `v=spf1 -all` + DMARC reject; waiting for Nicolas's yes |
  Lesson: strict `-all`/`reject` only on domains that never send mail; for a domain with a web
  form, start with the host's include and `p=none`.
- Robot Café: quote requests to a Gmail address chosen by Nicolas (stored only in RobotCafe `.env`);
  design direction "slightly unique" (fun, branding on physical objects, one-off engraving); repo
  https://github.com/RobotCafe/robotcafe (public), first commit pushed after scrubbing the
  Hostinger username/order id and personal email from the hand-off.
- The same Hostinger username/order id was removed from `gianteye-handoff/HANDOFF.md` here (it
  stays in older git history; it is an account name, not a password).

### 22. Skill updated and packaged
- `skill/wix-to-wordpress-migration/SKILL.md`: the account skill plus everything learned here
  (changelog habit, design-settings theme, phone effects, GoDaddy DNS cutover, anti-spoofing,
  dated lessons). The local synced copy had dropped the earlier lessons entry: syncing overwrites
  local edits, so the skill must be re-uploaded to the account to keep changes.
- Zipped for upload: `skill/wix-to-wordpress-migration.zip` (also in Downloads).

## Open items (gianteye.ca)
- Regenerate the WordPress application password (old one went over HTTP and to GoDaddy's parking page).
- Test the admin flow: add and delete a test post and a test artwork.
- Recheck in a few weeks that the two Hostinger addresses in GoDaddy's leftover gianteye.ca zone
  still serve the site; or have GoDaddy support delete that zone.
- ndecosson.ca: forward done. Ask GoDaddy support to remove the Office 365 DNS template (see 21).
- starlightstriders.ca: parked; needs a destination and a yes for `spf -all` + DMARC reject.
- Delete the GoDaddy token `gianteye_dns` once the DNS work (incl. robotcafe.ca) is done.
- Upload the skill zip to claude.ai (Customize > Skills) so it replaces the old version.
- Keep Wix until at least 2026-12-21; cancel only on Nicolas's say-so.
- Optional: turn on Hostinger server cache; Glow brightness is at 300 % (Nicolas's choice).

## How to keep this file
Add an entry for every change made to the site, server, DNS or repo: what, why, and any
problem with its fix. This file is the source for a future migration skill.
