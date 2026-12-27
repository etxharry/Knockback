import unittest
from unittest.mock import patch
from safe_fetch import Blocked, fetch
from scan import compare, snapshot

def site(html):
    return lambda url: (url, html if url.endswith("/") else b"code")

class Tests(unittest.TestCase):
    def test_blocks_private(self):
        for url in ("http://127.0.0.1/", "http://10.0.0.1/", "http://169.254.169.254/",
                    "http://[::1]/", "file:///etc/passwd"):
            with self.assertRaises(Blocked): fetch(url)
    def test_new_script(self):
        old = snapshot("https://s.test/", site(b'<script src="/a.js"></script>'))
        new = snapshot("https://s.test/", site(b'<script src="/a.js"></script><script src="/b.js"></script>'))
        self.assertEqual([f["evidence"] for f in compare(old, new)], ["https://s.test/b.js"])
    def test_no_change(self):
        s = snapshot("https://s.test/", site(b"<script>var a=1</script>"))
        self.assertEqual(compare(s, s), [])

    def test_script_fetches_stop_at_the_site_deadline(self):
        urls = []

        def get(url):
            urls.append(url)
            return url, b'<script src="/slow.js"></script>'

        with patch("scan.time.monotonic", side_effect=[100, 161]):
            result = snapshot("https://s.test/", get)

        self.assertEqual(urls, ["https://s.test/"])
        self.assertEqual(result, {"https://s.test/slow.js": None})

unittest.main()
