# Hand-off: migrate gianteye.ca (Wix) to WordPress on Hostinger

Written 2026-12-06 for Claude Code running on Nicolas's computer (Windows). Nicolas wants to move his art portfolio off Wix, keep it looking as close as practical to the current site, and be able to log into a back end to add blog posts and new artworks.

## 1. Goal

1. Download everything from the Wix site (392 images, all page text, all outbound links and video embeds).
2. Rebuild the site with the same structure, URLs and links.
3. Push the work to a new GitHub repo: `https://github.com/RobotCafe/gianteye.git` (owner RobotCafe, name `gianteye`).
4. Host it on Nicolas's existing Hostinger Premium plan, with a WordPress admin where he can add blog posts and new artworks.
5. Cut over the domain gianteye.ca last, only after Nicolas approves.

## 2. Recommendation: WordPress, not a static site

Nicolas asked whether WordPress would be easier. Yes, for the "log in and add things" requirement:

- Blog posts and a media library come built in. Artworks become a custom post type, so adding one is a form with a gallery, not a code change.
- Hostinger Premium runs WordPress natively. He already runs slowocean.ca (WordPress) and the DICES site (WordPress), so the admin is familiar.
- A static site (Astro plus a git-based CMS) would be lighter and faster, but needs a git-based login layer set up and maintained. Only choose it if Nicolas asks.
- Tradeoff to tell him: WordPress needs plugin and core updates. Keep the plugin list short.

Proceed with WordPress unless Nicolas says otherwise.

## 3. Hard rules (read first)

- NEVER deploy to, overwrite or delete anything on slowocean.ca. It is Nicolas's live WordPress site on the same Hostinger plan. An earlier mistaken deploy overwrote its files and had to be restored from a backup.
- Build the new site on a NEW Hostinger site on a free temporary subdomain (like `something.hostingersite.com`). The plan allows 3 sites; slowocean.ca uses one. Do not use the third slot without telling Nicolas.
- Before any deploy, delete or DNS change, state the exact domain to Nicolas in plain words and wait for a yes. Deploys and deletes cannot be undone. Use read-only operations first.
- Never put passwords, API tokens or application passwords in chat, in the repo, or in committed files. Use a local `.env` (gitignored).
- Do not copy Wix's own code or templates; rebuild the layout. The artwork and text are Nicolas's own.
- Do not reproduce pages by hotlinking images from `static.wixstatic.com`. Everything must be self-hosted before cutover, because Wix media goes away when the Wix plan ends.

## 4. Accounts and tools

| Thing | Detail |
|---|---|
| Wix site | "GIANT EYE", site ID `318f8dbf-fd1e-4b34-a06f-b6190d3bfeee`. Live at `https://gianteye.ca`, which resolves to `https://ndecosson.wixsite.com/gianteye`. Registrar of gianteye.ca is UNKNOWN. Ask Nicolas. |
| Hostinger | Premium Web Hosting (`hostinger_premium_v3`) (username and order id in `.env`, not in git). Renews at $131.88 USD a year. 3 sites, 1 CPU core, 2 GB RAM, 20 GB disk. Existing sites: slowocean.ca (WordPress, DO NOT TOUCH). |
| GitHub | org/user `RobotCafe`. Repo `gianteye` to be created. Use `gh` CLI or git on Nicolas's machine. An earlier cloud session could not create repos or push (403); do not assume that limit applies to you. |
| Connectors that may exist in Claude chat | Wix connector (can list Media Manager files), Hostinger connector (list sites, deploy from Git, WordPress installs), WordPress connector. They may not be available in Claude Code. If missing, use the files in this package, Playwright, `gh`, WP-CLI over SSH, and the WordPress REST API. |
| Python | miniconda3 is installed on Nicolas's machine. |

## 5. What is on the Wix site

Home (`/`) shows only the title "GIANT EYE" and the menu. Menu items: Work, About, CV, Blog, RobotCafe (external link `http://robotcafe.ca/`), More. Footer text: "Giant Eye is Interactive art, Installation Art and Public Sculpture designed and Fabricated by Nicolas de Cosson." The Wix footer shows a year of 2035, which looks like a dynamic or placeholder value: use the current year.

Structure: 3 collections, each with project pages, plus About, CV, Blog and 4 blog posts. URL base is `https://ndecosson.wixsite.com/gianteye`.

### Collections and project slugs (`/portfolio-collections/<collection>/<slug>`)

Collection `public-light-sculptures` ("Public Light Sculptures"): geode, light-pockets, windsor-rgb.

Collection `installations` ("Installations"): duel-facet, hybrid-skin, silicone-surface (title "ME'N'U"), sextant, facet-waves ("Facet - WAVES"), stuffed-with-figs, disk-candysugar-data ("Disk Candy//Sugar Data"), spatial-rotation-v2, innate-vector, innate, esp-lsd, folk-facet, sova, man-bearcam ("&MAN BearCam"), kinnect-interactions ("Kinect Interactions"), spatial-rotation, standing-wave, ford-city-diamond.

Collection `digital-art` ("Digital Performances"): supernatent, vj-work, space-is-the-place, robot-wet-dreams, akvtisk-okosystem, cyberific-how-do-i-operate, amplexus, tiktoktwerk, esp-germany, sequence2 ("Inner Sanctum"), surlingual ("SUR:Lingual"), rupaul-as-me, i-once-knew-tae-kwon-do, quartz-dreams-3db5a3 ("Quartz Dreams"), happybirthdayart, quartz-dreams ("Early Quartz Dreams"), brainbuild, step32, man-scans-ian-baxter ("&MAN SCANS - Ian Baxter").

Other pages: `/about`, `/cv`, `/blog`. Blog posts (`/post/<slug>`): je-me-souviens-de-mes-souvenirs, hornby-island-herring-fest, knowing-when-to-stop, warm-wedge.

Caveats about this inventory:
- It came from a quick fetch crawl of the HTML. Image counts per page were inflated by thumbnails of related projects, so treat them as unreliable. Re-crawl with a real browser (section 7, step 2).
- Pages with zero or one image (cyberific-how-do-i-operate, amplexus, step32, spatial-rotation-v2, standing-wave and others) are probably video embeds or text-only. Harvest iframes and links.
- Wix placeholder text such as "Create Your First Project / Start adding your projects to your portfolio" appears in page text. Strip it.
- Each project page has a pattern: title, subtitle (such as "Public Light Sculpture"), a materials line, a location/year line, a description, then a gallery. Example (GEODE): "WaterJet cut Aluminum sheet with custom LED column", "Permanent Art Sculpture - Windsor Riverfront", "Part of the Rotary Club Initiative", then a paragraph about sacred geometry and the dodecahedron.

### Images

392 images, about 600 MB, in the Wix Media Manager:

| Folder | Files | Notes |
|---|---|---|
| root | 38 | 34 phone photos from 2026-03-27 (PXL_...), plus an iris halftone design, a DALL-E image |
| Mobile Uploads | 14 | |
| Blog | 4 | PXL_20260221... |
| Portfolio | 336 | the artwork; the second empty "Portfolio" folder can be ignored |

The page crawl found 361 distinct images used on pages, so about 31 are unused uploads. Nicolas wants EVERYTHING transferred, including unused ones. Keep unused ones in the media library, unattached.

Full-resolution originals are at `https://static.wixstatic.com/media/f0a456_<32-hex-id>~mv2.<ext>` (no `/v1/...` resize suffix). Wix thumbnails with `/v1/fill/...` are resized copies; never use them as sources.

`manifest.txt` lists all 392 as `folder|<32hex>~<ext>|original filename`. `download_images.py` downloads them to `images/<folder>/<first8hex>_<filename>`. Run it first. Names repeat (for example `IMG_20160112_172334.jpg` appears several times), which is why the 8-character ID prefix is in the filename. A few display names end `.tiff` but the stored files are PNG; the script uses the stored extension.

## 6. Plan

Work in this order and report back to Nicolas at the end of each phase.

### Phase 1: Download everything
1. Create a working folder, for example `C:\Users\<user>\Projects\gianteye-site` (ask Nicolas where). Unzip this package there.
2. Run `python download_images.py`. Check `download_log.txt` for failures; re-run until none fail. Expect about 600 MB.
3. Back up `images/` (the originals) somewhere outside git, such as Dropbox or an external drive. They are Nicolas's only full-resolution copies once Wix goes away.

### Phase 2: Crawl the site content
1. `npm i playwright` then `node tools/crawl_wix.mjs`. It visits every page listed in section 5 (and discovers more), waits for Wix to render, scrolls to trigger lazy loading, and writes `content/site.json` with, per page: title, headings, body text, ordered original image IDs, iframes and video embeds (YouTube, Vimeo and so on), and all outbound links.
2. Take desktop and mobile screenshots of Home, one collection page, one project page, About, CV and Blog. Save to `reference/screenshots/`. Use them to match fonts, colors, spacing and layout.
3. Check for anything the crawler missed: video-only pages, embedded players, downloadable PDFs (the CV may link a PDF), contact forms, social links, "More" menu entries.
4. Cross-check: every image in the manifest is either used on a page or flagged unused.

### Phase 3: Create the WordPress site (on a temporary subdomain)
1. In Hostinger, create a new WordPress site on a free temporary subdomain. Confirm the exact domain with Nicolas first. Check that slowocean.ca is untouched afterwards.
2. Minimal plugin set: an SEO plugin if wanted, a redirect plugin (or custom redirects in the theme), a backup plugin. No page builders. No bloat.
3. Settings: Permalinks "Post name". Site title "GIANT EYE". Tagline from the footer text.

### Phase 4: Content model and theme (in the repo)
- Custom theme `gianteye` (classic or block theme). It must carry the visual design of the Wix site.
- Custom post type `artwork`, with archive slug `portfolio-collections`, supports title, editor, excerpt, thumbnail, revisions. Registered in a small must-use plugin or in the theme, in the repo.
- Taxonomy `collection` on artworks, with 3 terms: Public Light Sculptures, Installations, Digital Performances. Keep the old slugs `public-light-sculptures`, `installations`, `digital-art`.
- Artwork fields (use plain post meta or ACF; prefer native meta boxes to keep plugins minimal): subtitle, materials, location, year, video embed URLs, external links, gallery (ordered image IDs).
- Old URL compatibility: Wix URLs are `/portfolio-collections/<collection>/<slug>` and `/post/<slug>`. Serve artworks at the same path pattern if practical, and add 301 redirects for everything else (including `/post/<slug>` to `/<slug>/` or `/blog/<slug>/`). Keep a `redirects.csv` in the repo.
- Pages: Home, About, CV, Blog (posts index). Menu: Work (dropdown with the 3 collections), About, CV, Blog, RobotCafe (external: `http://robotcafe.ca/`), More (check what Wix has under it).
- Admin goal: Nicolas logs into `/wp-admin`, picks Posts to write a blog post, or Artworks to add a new work with a gallery, with a collection chosen. Test this flow yourself before telling him it's done.

### Phase 5: Import
1. Create an Application Password for a WordPress admin user (Nicolas does this in his profile and places it in your local `.env` as `WP_APP_PASSWORD`; never commit it). Alternatively use WP-CLI over SSH if Premium offers SSH (verify first; do not assume).
2. Write an idempotent importer in `scripts/` (Node or Python) that: uploads all 392 images to the media library (preserving original filenames in the title, setting alt text from the project title where known); creates the 3 collection terms; creates one `artwork` per project with text, fields, video links, ordered gallery and featured image; creates the 4 blog posts and attaches their images; creates About and CV pages. Safe to re-run; skip items that exist (match by slug).
3. WordPress downsizes large uploads (a "big image" threshold near 2560 px), keeping the original. Check the PHP upload limit; 6 MB per file is expected.
4. Verify: every project present, image counts match the crawl, all outbound links and embeds preserved, no `wixstatic.com` URLs left in content.

### Phase 6: Compare and polish
Compare the new site to the Wix screenshots on desktop and mobile. Fix spacing, fonts, gallery behaviour (Wix uses an image gallery with lightbox; replicate a simple lightbox). Check page speed and basic SEO (titles, descriptions, Open Graph images, sitemap).

### Phase 7: GitHub
1. Create `RobotCafe/gianteye` (public or private; ask Nicolas, default private) and push.
2. Repo contents: `theme/`, `mu-plugins/` (CPT and taxonomy), `scripts/` (importer), `content/site.json`, `redirects.csv`, `manifest.txt`, `download_images.py`, `tools/crawl_wix.mjs`, `reference/screenshots/`, `README.md`, `.env.example`, `.gitignore`.
3. Do NOT commit the 600 MB of originals. `.gitignore` must exclude `images/`, `.env`, `node_modules/`. GitHub blocks files over 100 MB and recommends repos under 1 GB. If Nicolas wants originals versioned, use Git LFS or a separate private repo, and tell him the cost.
4. README must explain: how to rebuild locally, how to run the importer, how to deploy the theme, where the originals are backed up.

### Phase 8: Cutover (only with Nicolas's explicit go-ahead)
1. Ask where gianteye.ca is registered (Wix or elsewhere). If it is registered with Wix, either transfer it out (Wix domain transfers have a lock period; check) or point DNS at Hostinger from Wix's DNS settings.
2. Add gianteye.ca to the new Hostinger site, issue SSL, and test the redirects.
3. Lower DNS TTL beforehand, switch, confirm the new site loads on both `gianteye.ca` and `www.gianteye.ca`.
4. Keep the Wix site (plan) alive for at least 2 weeks after cutover as a fallback. Do not cancel Wix or the domain without Nicolas's say-so.
5. Delete the temporary subdomain site only if Nicolas asks; deletion cannot be undone.

## 7. Hostinger and hosting knowledge (from earlier testing, 2026-12-06)

- Hostinger Premium: 3 websites, 1 CPU core, 2 GB RAM, 20 GB disk. WordPress runs fine; Node.js and Next.js also work (a test Next.js 15 app built in about 24 seconds with npm on Node 22 and served live on a temporary subdomain, then was deleted).
- Node.js limits on shared plans: requests stop after 120 seconds, no inbound WebSockets, no always-running background workers.
- Hostinger connector tools: `hosting_websites_list`, `hosting_websites_list-setups`, `hosting_deploy` (Git, `type: static` or `nodejs`; it OVERWRITES the target site's contents), `hosting_get-deployment`, `hosting_websites_delete` (permanent), `wordpress_installations_install`. It has no backup or restore tools; restores are done in hPanel (Files, then Backups).
- Do a backup before touching any existing site. For the new site, a fresh temporary site has nothing to lose.
- A Node.js repo deployed with `type: static` publishes its raw source. Always set the type.
- Test procedure for any Hostinger deploy: create a new temporary-subdomain site; confirm the exact domain with Nicolas; run `hosting_websites_list` and check the target is the new site; deploy; poll `hosting_get-deployment` until completed or failed; fetch the live URL; delete the test site only when Nicolas says to.
- VPS option (not needed for this project): Hostinger KVM 1 (1 vCPU, 4 GB, 50 GB) $83.88 for the first 12 months, then $155.88 a year; KVM 2 (2 vCPU, 8 GB, 100 GB) $119.88 for the first 12 months, then $203.88 a year. Coolify needs a VPS and cannot run on Premium. Not recommended for a portfolio.
- Cloudflare free plan is the default for static client sites (Shaun's Salty Roamer RV site uses it). Vercel Hobby is not used for commercial work because its terms limit it to personal, non-commercial use. This does not apply to gianteye.ca on Hostinger.
- Skills drafted in Claude chat that Claude Code may not see: `hosting-costs-and-limits` (updated with the findings above), `client-site-build` and `ai-search-visibility`. The relevant content of the first is included in this section. If Nicolas has these synced as skills on his machine, use them; otherwise this document is the source of truth.

## 8. Wix connector facts (if you have it)

- Site ID: `318f8dbf-fd1e-4b34-a06f-b6190d3bfeee`.
- List files: `GET https://www.wixapis.com/site-media/v1/files?mediaTypes=IMAGE&paging.limit=100&parentFolderId=<id>&paging.cursor=<cursor>`. Each file has `id`, `displayName` (original filename), `url` (full-resolution), `sizeInBytes`, width and height.
- Folder IDs: root `media-root`, Mobile Uploads `mobile-uploads`, Blog `408f8955c2ce40d18d593126ce888047`, Portfolio `a57ad37172c74032b35e8620b27e71ab` (336 files), the other Portfolio `3754fd40f40e436bb0c753ef0d8fee6d` (empty).
- The file `manifest.txt` is the output of this listing, so you only need the connector to refresh it.

## 9. Open questions for Nicolas

1. Where is gianteye.ca registered (Wix or elsewhere)? Is it paid through the Wix plan?
2. Keep the blog and the CV? He said "everything", so yes by default.
3. GitHub repo public or private? Default private.
4. What is under the Wix "More" menu item?
5. Which of the 31 or so unused uploads (March 2026 phone photos, the iris images, mobile uploads) should be published as artworks or posts, versus only stored in the media library?
6. Does he want a contact form or newsletter? None was found on the Wix pages.

## 10. Definition of done

- All 392 originals downloaded and backed up outside git.
- New WordPress site live on a temporary subdomain, matching the Wix structure, with every project, post and page, all links and embeds, no `wixstatic.com` URLs.
- Nicolas has logged in and created a test blog post and a test artwork, then deleted them.
- Repo `RobotCafe/gianteye` pushed with the README.
- slowocean.ca confirmed unchanged.
- Cutover plan written and approved, but not executed until he says go.
