"""Usage: python scan.py https://shop.example/page [--approve]"""
import argparse, hashlib, json, pathlib, socket, ssl, time
from html.parser import HTMLParser
from urllib.parse import urljoin, urlsplit
from safe_fetch import fetch, public_ip

def finding(what, severity, todo, evidence):
    return {"what_happened": what, "severity": severity, "what_to_do": todo, "evidence": evidence}

def check_ssl(url):
    u = urlsplit(url)
    if u.scheme != "https":
        return [finding("This page does not use HTTPS.", "high", "Ask your host to turn on HTTPS.", url)]
    try:
        ip = public_ip(u.hostname, 443)
        with socket.create_connection((ip, 443), 10) as s:
            with ssl.create_default_context().wrap_socket(s, server_hostname=u.hostname) as t:
                expires = t.getpeercert()["notAfter"]
    except ssl.SSLCertVerificationError as e:
        return [finding("Your security certificate is not trusted.", "critical",
                        "Ask your host to fix or renew the certificate today.", e.verify_message)]
    days = int((ssl.cert_time_to_seconds(expires) - time.time()) // 86400)
    if days < 14:
        return [finding(f"Your security certificate expires in {days} days.", "high",
                        "Ask your host to renew it now.", expires)]
    return [finding(f"Your security certificate is valid for {days} more days.", "low",
                    "Nothing to do now.", expires)]

class Scripts(HTMLParser):
    def __init__(self):
        super().__init__()
        self.src, self.inline, self.buf = [], [], None
    def handle_starttag(self, tag, attrs):
        if tag == "script":
            src = dict(attrs).get("src")
            if src: self.src.append(src)
            else: self.buf = []
    def handle_data(self, data):
        if self.buf is not None: self.buf.append(data)
    def handle_endtag(self, tag):
        if tag == "script" and self.buf is not None:
            self.inline.append("".join(self.buf)); self.buf = None

def digest(data):
    return hashlib.sha256(data).hexdigest()

def snapshot(url, get=fetch):
    final, body = get(url)
    p = Scripts()
    p.feed(body.decode("utf-8", "replace"))
    snap = {}
    deadline = time.monotonic() + 60  # one slow site must not hold up everyone else
    for src in p.src[:50]:
        full = urljoin(final, src)
        try: snap[full] = digest(get(full)[1]) if time.monotonic() < deadline else None
        except Exception: snap[full] = None
    for code in p.inline:
        h = digest(code.encode())
        snap[f"inline:{h[:12]}"] = h
    return snap

def compare(old, new, page="page"):
    out = []
    for key, h in new.items():
        if key not in old:
            out.append(finding(f"A new script appeared on your {page}.", "medium" if key.startswith("inline:") else "high",
                               "Ask your developer whether they added it.", key))
        elif h and old[key] and h != old[key]:
            out.append(finding(f"A script on your {page} has changed.", "medium",
                               "Check whether a plugin or theme was updated.", key))
    return out

if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    ap.add_argument("url")
    ap.add_argument("--approve", action="store_true", help="accept the current scripts as normal")
    a = ap.parse_args()
    findings = check_ssl(a.url)
    if not any(f["severity"] == "critical" for f in findings):
        new = snapshot(a.url)
        store = pathlib.Path(f"baseline-{digest(a.url.encode())[:12]}.json")
        if a.approve or not store.exists():
            store.write_text(json.dumps(new, indent=2))
            print(f"Saved baseline of {len(new)} scripts.")
        else:
            findings += compare(json.loads(store.read_text()), new)
    print(json.dumps(findings, indent=2))
