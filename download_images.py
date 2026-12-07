"""Download every image from the GIANT EYE Wix Media Manager.

Usage:  python download_images.py            (run in the folder that holds manifest.txt)
Result: ./images/<folder>/<id8>_<original filename>   plus ./download_log.txt

Standard library only. Skips files that already exist, so it is safe to re-run.
Files come from static.wixstatic.com without the resize suffix, i.e. the original upload.
"""
import os
import re
import sys
import time
import urllib.request
import urllib.error
from concurrent.futures import ThreadPoolExecutor

BASE = "https://static.wixstatic.com/media/f0a456_{hash}~mv2.{ext}"
HERE = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(HERE, "images")


def safe(name):
    return re.sub(r'[<>:"/\\|?*\x00-\x1f]', "_", name).strip()


def parse():
    jobs = []
    with open(os.path.join(HERE, "manifest.txt"), encoding="utf-8") as fh:
        for line in fh:
            line = line.rstrip("\n")
            if not line:
                continue
            folder, ident, name = line.split("|", 2)
            h, ext = ident.split("~")
            stem = os.path.splitext(name)[0]
            fname = "{}_{}.{}".format(h[:8], safe(stem), ext)
            jobs.append((folder, h, ext, fname))
    return jobs


def fetch(job):
    folder, h, ext, fname = job
    dest_dir = os.path.join(OUT, folder)
    os.makedirs(dest_dir, exist_ok=True)
    dest = os.path.join(dest_dir, fname)
    if os.path.exists(dest) and os.path.getsize(dest) > 0:
        return (fname, "skip", 0)
    url = BASE.format(hash=h, ext=ext)
    for attempt in range(3):
        try:
            req = urllib.request.Request(url, headers={"User-Agent": "Mozilla/5.0"})
            with urllib.request.urlopen(req, timeout=60) as r, open(dest + ".part", "wb") as out:
                while True:
                    chunk = r.read(1 << 20)
                    if not chunk:
                        break
                    out.write(chunk)
            os.replace(dest + ".part", dest)
            return (fname, "ok", os.path.getsize(dest))
        except (urllib.error.URLError, OSError) as e:
            err = str(e)
            time.sleep(2 * (attempt + 1))
    return (fname, "FAIL " + err, 0)


def main():
    jobs = parse()
    print("{} files to fetch".format(len(jobs)))
    done = 0
    total = 0
    fails = []
    with ThreadPoolExecutor(max_workers=6) as ex, open(os.path.join(HERE, "download_log.txt"), "w", encoding="utf-8") as log:
        for fname, status, size in ex.map(fetch, jobs):
            done += 1
            total += size
            log.write("{}\t{}\t{}\n".format(status, size, fname))
            if status.startswith("FAIL"):
                fails.append(fname)
            if done % 25 == 0 or done == len(jobs):
                print("{}/{}  {:.0f} MB".format(done, len(jobs), total / 1048576))
    print("Done. Failed: {}".format(len(fails)))
    for f in fails:
        print("  ", f)
    sys.exit(1 if fails else 0)


if __name__ == "__main__":
    main()
