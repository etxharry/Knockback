"""Fetch user-supplied URLs without reaching private networks."""
import http.client, ipaddress, socket, ssl, time
from urllib.parse import urljoin, urlsplit

MAX_BYTES, TIMEOUT = 2_000_000, 10

class Blocked(Exception):
    pass

def public_ip(host, port):
    ips = [ipaddress.ip_address(i[4][0]) for i in socket.getaddrinfo(host, port, type=socket.SOCK_STREAM)]
    for ip in ips:
        real = getattr(ip, "ipv4_mapped", None) or ip
        if not real.is_global or real.is_multicast:
            raise Blocked(f"{host} resolves to a non-public address")
    return str(ips[0])

class Pinned(http.client.HTTPConnection):
    """Connects to the checked IP, so DNS cannot change between check and use."""
    def __init__(self, host, port, ip, tls):
        super().__init__(host, port, timeout=TIMEOUT)
        self.ip, self.tls = ip, tls
    def connect(self):
        self.sock = socket.create_connection((self.ip, self.port), TIMEOUT)
        if self.tls:
            self.sock = ssl.create_default_context().wrap_socket(self.sock, server_hostname=self.host)

def fetch(url, redirects=5, headers=None):
    for _ in range(redirects + 1):
        u = urlsplit(url)
        if u.scheme not in ("http", "https") or not u.hostname:
            raise Blocked("only http and https URLs are allowed")
        tls = u.scheme == "https"
        port = u.port or (443 if tls else 80)
        if port not in (80, 443):
            raise Blocked("only ports 80 and 443 are allowed")
        conn = Pinned(u.hostname, port, public_ip(u.hostname, port), tls)
        try:
            path = (u.path or "/") + (f"?{u.query}" if u.query else "")
            conn.request("GET", path, headers={"Host": u.netloc.split("@")[-1], "User-Agent": "security-audit/0.1"})
            res = conn.getresponse()
            if res.status in (301, 302, 303, 307, 308):
                url = urljoin(url, res.getheader("Location", ""))
                continue
            if res.status != 200:
                raise OSError(f"HTTP {res.status}")
            if headers is not None:
                headers.update({k.lower(): v for k, v in res.getheaders()})
            body, end = b"", time.monotonic() + 30
            while chunk := res.read1(65536):
                body += chunk
                if len(body) > MAX_BYTES or time.monotonic() > end:
                    raise OSError("response too large or too slow")
            return url, body
        finally:
            conn.close()
    raise OSError("too many redirects")
