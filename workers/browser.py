"""Checkout check in a headless browser. Never fills in forms or pays."""
import hashlib, select, socket, socketserver, threading
from urllib.parse import urljoin, urlsplit
from safe_fetch import public_ip

class Guard(socketserver.StreamRequestHandler):
    """HTTPS-only proxy: every connection goes to a checked, public address."""
    timeout = 30

    def handle(self):
        try:
            method, target = self.rfile.readline(8192).decode("latin-1").split()[:2]
            while self.rfile.readline(8192) not in (b"\r\n", b""):
                pass
            host, _, port = target.rpartition(":")
            if method != "CONNECT" or port != "443":
                raise ValueError("not allowed")
            remote = socket.create_connection((public_ip(host.strip("[]"), 443), 443), 10)
        except Exception:
            self.wfile.write(b"HTTP/1.1 403 Forbidden\r\nContent-Length: 0\r\n\r\n")
            return
        with remote:
            self.wfile.write(b"HTTP/1.1 200 OK\r\n\r\n")
            pair = {self.connection: remote, remote: self.connection}
            while ready := select.select(list(pair), [], [], 30)[0]:
                for source in ready:
                    data = source.recv(65536)
                    if not data:
                        return
                    pair[source].sendall(data)

def guard_server():
    server = socketserver.ThreadingTCPServer(("127.0.0.1", 0), Guard)
    server.daemon_threads = True
    threading.Thread(target=server.serve_forever, daemon=True).start()
    return server

def checkout_scripts(site, checkout, cart=None):
    from playwright.sync_api import Error, sync_playwright  # only needed for checkout scans
    server = guard_server()
    try:
        with sync_playwright() as p:
            browser = p.chromium.launch(
                proxy={"server": f"http://127.0.0.1:{server.server_address[1]}", "bypass": "<-loopback>"},
                args=["--disable-quic", "--force-webrtc-ip-handling-policy=disable_non_proxied_udp"])
            page = browser.new_context(service_workers="block").new_page()
            if cart:
                page.goto(urljoin(site, cart), wait_until="load", timeout=30000)
            seen = []

            def record_script(response):
                if response.request.resource_type == "script" and len(seen) < 80:
                    seen.append(response)

            page.on("response", record_script)
            page.goto(urljoin(site, checkout), wait_until="load", timeout=30000)
            page.wait_for_timeout(5000)  # let late scripts load
            if urlsplit(page.url).path.rstrip("/") != urlsplit(checkout).path.rstrip("/"):
                raise RuntimeError(f"The browser was sent to {page.url} instead")
            scripts = {}
            for r in seen[:80]:
                try:
                    scripts[f"checkout:{r.url}"] = hashlib.sha256(r.body()).hexdigest()
                except Error:
                    continue
            browser.close()
            return scripts
    finally:
        server.shutdown()
        server.server_close()
