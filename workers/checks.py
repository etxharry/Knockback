"""Instant, read-only checks, so that a first scan has something to report."""
from urllib.parse import urlsplit
from safe_fetch import Blocked, fetch
from scan import finding

HEADERS = {
    "strict-transport-security": ("medium", "Browsers are not told to always use HTTPS."),
    "content-security-policy": ("low", "There is no rule limiting which scripts can run."),
    "x-content-type-options": ("low", "Browsers may guess file types, which can be abused."),
}

def instant(url, scripts, get=fetch):
    out, headers = [], {}
    host = urlsplit(url).hostname

    final, _ = get(url, headers=headers)
    for name, (severity, what) in HEADERS.items():
        if name not in headers:
            out.append(finding(what, severity, f"Ask your developer to add the {name} header.", final))
    if "x-frame-options" not in headers and "frame-ancestors" not in headers.get("content-security-policy", ""):
        out.append(finding("Other websites may be able to show your page inside a frame.", "low",
                           "Ask your developer to block framing.", final))

    try:
        if urlsplit(get(f"http://{host}/")[0]).scheme != "https":
            out.append(finding("Visitors using http are not moved to https.", "high",
                               "Ask your host to redirect all traffic to HTTPS.", f"http://{host}/"))
    except (Blocked, OSError):
        pass  # nothing usable answering on plain HTTP

    others = sorted({urlsplit(k).hostname for k in scripts if k.startswith("http")} - {host, None})
    if others:
        out.append(finding(f"Your page loads scripts from {len(others)} other domain(s).", "low",
                           "Check that you know and trust each one.", ", ".join(others)))
    return out
