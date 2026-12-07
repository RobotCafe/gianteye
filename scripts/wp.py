"""Tiny WordPress REST client. Reads WP_URL, WP_USER, WP_APP_PASSWORD from ../.env (never printed)."""
import base64
import json
import os
import time
import urllib.error
import urllib.parse
import urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def load_env():
    env = {}
    with open(os.path.join(ROOT, ".env"), encoding="utf-8") as fh:
        for line in fh:
            line = line.strip()
            if line and not line.startswith("#") and "=" in line:
                k, v = line.split("=", 1)
                env[k.strip()] = v.strip().strip('"').strip("'")
    return env


ENV = load_env()
BASE = ENV["WP_URL"].rstrip("/")
_AUTH = "Basic " + base64.b64encode(f"{ENV['WP_USER']}:{ENV['WP_APP_PASSWORD']}".encode()).decode()


class WPError(Exception):
    def __init__(self, status, body):
        super().__init__(f"HTTP {status}: {body[:400]}")
        self.status = status
        self.body = body


def request(method, route, data=None, params=None, raw=None, headers=None, retries=3, timeout=120):
    """route like '/wp/v2/posts'. Uses ?rest_route= so it works without pretty permalinks."""
    q = {"rest_route": route}
    if params:
        q.update(params)
    url = BASE + "/?" + urllib.parse.urlencode(q, doseq=True)
    h = {"Authorization": _AUTH, "User-Agent": "gianteye-importer/1.0", "Accept": "application/json"}
    body = None
    if raw is not None:
        body = raw
    elif data is not None:
        body = json.dumps(data).encode()
        h["Content-Type"] = "application/json"
    if headers:
        h.update(headers)
    for attempt in range(retries):
        req = urllib.request.Request(url, data=body, method=method, headers=h)
        try:
            with urllib.request.urlopen(req, timeout=timeout) as r:
                txt = r.read().decode("utf-8", "replace")
                return json.loads(txt) if txt else None
        except urllib.error.HTTPError as e:
            txt = e.read().decode("utf-8", "replace")
            if e.code >= 500 and attempt < retries - 1:
                time.sleep(3 * (attempt + 1))
                continue
            raise WPError(e.code, txt)
        except (urllib.error.URLError, TimeoutError, ConnectionError):
            if attempt < retries - 1:
                time.sleep(3 * (attempt + 1))
                continue
            raise


def get(route, **params):
    return request("GET", route, params=params)


def post(route, data):
    return request("POST", route, data=data)


def get_all(route, **params):
    """All pages of a collection."""
    out, page = [], 1
    while True:
        batch = request("GET", route, params={**params, "per_page": 100, "page": page})
        out.extend(batch)
        if len(batch) < 100:
            return out
        page += 1
