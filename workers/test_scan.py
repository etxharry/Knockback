import unittest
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

unittest.main()
