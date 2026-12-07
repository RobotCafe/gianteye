"""One-off: clean ndecosson.ca DNS at GoDaddy (approved by Nicolas 2026-12-06: no Microsoft email,
no Tumblr; the domain only forwards to gianteye.ca). Touches ndecosson.ca only.
Backup of the previous records: content/dns/godaddy_ndecosson_zone_backup_2026-12-06.json
Kept: A @ (GoDaddy forwarding servers), NS, _domainconnect."""
import json, sys, os, urllib.request, urllib.error
sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from godaddy import TOKEN

DOMAIN = "ndecosson.ca"
BASE = f"https://api.godaddy.com/v1/domains/{DOMAIN}/records"
H = {"Authorization": "Bearer " + TOKEN, "Accept": "application/json", "Content-Type": "application/json", "User-Agent": "gianteye-dns-fix/1.0"}


def send(method, path, body=None):
    req = urllib.request.Request(BASE + path, method=method, headers=H, data=json.dumps(body).encode() if body is not None else None)
    try:
        with urllib.request.urlopen(req, timeout=30) as r:
            return r.status
    except urllib.error.HTTPError as e:
        return f"FAILED {e.code} {e.read().decode('utf-8', 'replace')[:200]}"


# Microsoft 365 / GoDaddy email and Skype for Business leftovers, Tumblr, and ftp (no hosting)
for typ, name in [("MX", "@"), ("SRV", "@"), ("A", "tumblr"),
                  *[("CNAME", n) for n in ["autodiscover", "calendar", "email", "fax", "files", "ftp", "imap",
                                           "lyncdiscover", "mail", "mobilemail", "msoid", "pop", "sip", "smtp"]]]:
    print("delete", typ, name, "->", send("DELETE", f"/{typ}/{name}"))
# www follows the same forward as the bare domain (was Tumblr)
print("www -> @", send("PUT", "/CNAME/www", [{"data": "@", "ttl": 3600}]))
# no email is sent from this domain: say so, so others can't send mail pretending to be it
print("SPF", send("PUT", "/TXT/@", [{"data": "v=spf1 -all", "ttl": 3600}]))
print("DMARC", send("PUT", "/TXT/_dmarc", [{"data": "v=DMARC1; p=reject;", "ttl": 3600}]))
