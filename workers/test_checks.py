import unittest
from checks import instant

def site(found, http_to="https://s.test/"):
    def get(url, headers=None):
        if headers is not None: headers.update(found)
        return (http_to if url.startswith("http:") else url), b""
    return get

class Tests(unittest.TestCase):
    def test_reports_problems(self):
        out = instant("https://s.test/", {"https://cdn.test/a.js": "x"}, site({}, "http://s.test/"))
        self.assertEqual(len(out), 6)
        self.assertEqual(out[-1]["evidence"], "cdn.test")

    def test_clean_site(self):
        good = {"strict-transport-security": "max-age=1", "x-content-type-options": "nosniff",
                "content-security-policy": "frame-ancestors 'none'"}
        self.assertEqual(instant("https://s.test/", {"https://s.test/a.js": "x"}, site(good)), [])

if __name__ == "__main__":
    unittest.main()
