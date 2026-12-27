import re


def extract_csrf_token(html):
    if isinstance(html, bytes):
        html = html.decode("utf-8")
    match = re.search(r'<input[^>]*name="_token"[^>]*value="([^"]+)"', html)
    if not match:
        raise AssertionError("Login form did not include its CSRF token")
    return match.group(1)
