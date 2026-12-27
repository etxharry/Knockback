import socket, unittest
from browser import guard_server
from scan import compare

class Tests(unittest.TestCase):
    def test_proxy_refuses_private_addresses_and_plain_http(self):
        server = guard_server()
        try:
            for line in (b"CONNECT 127.0.0.1:443", b"CONNECT 169.254.169.254:443",
                         b"CONNECT [::1]:443", b"GET http://example.com/"):
                with socket.create_connection(server.server_address, 5) as s:
                    s.sendall(line + b" HTTP/1.1\r\n\r\n")
                    self.assertIn(b"403", s.recv(100), line)
        finally:
            server.shutdown()
            server.server_close()

    def test_checkout_wording(self):
        out = compare({}, {"checkout:https://s.test/a.js": "x"}, "checkout page")
        self.assertIn("checkout page", out[0]["what_happened"])

if __name__ == "__main__":
    unittest.main()
