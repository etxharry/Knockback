"""Takes queued scans from the API. Needs WORKER_TOKEN; API_URL is optional."""
import json, os, time, urllib.request
from checks import instant
from scan import check_ssl, compare, finding, snapshot

API = os.environ.get("API_URL", "http://127.0.0.1:8000/api")

def call(path, data):
    req = urllib.request.Request(API + path, json.dumps(data).encode(), {
        "Authorization": f"Bearer {os.environ['WORKER_TOKEN']}",
        "Content-Type": "application/json", "Accept": "application/json"})
    with urllib.request.urlopen(req, timeout=30) as res:
        body = res.read()
    return json.loads(body) if body else None

def run(job):
    ok, findings, scripts = True, [], None
    try:
        findings = check_ssl(job["url"])
        if not any(f["severity"] == "critical" for f in findings):
            scripts = snapshot(job["url"])
            findings += instant(job["url"], scripts)
            if job["baseline"] is not None:
                findings += compare(job["baseline"], scripts)
    except Exception as e:
        ok = False
        findings.append(finding("We could not finish checking your website.", "medium",
                                "Check that the site is online, then scan again.", str(e) or type(e).__name__))
    return {"ok": ok, "findings": findings, "scripts": scripts}

if __name__ == "__main__":
    print("Worker waiting for scans. Ctrl+C to stop.")
    while True:
        try:
            job = call("/worker/claim", {})
            if job:
                call(f"/worker/scans/{job['scan_id']}/result", run(job))
                print("Finished scan", job["scan_id"])
                continue
        except Exception as e:
            print("Error:", e)
        time.sleep(5)
