#!/usr/bin/env python3
"""Smoke test HTTP untuk aplikasi hasil factory.
Jalankan server dulu, lalu: python tests/smoke_test.py <port>
Hasil ditulis ke tests/results.json; exit code 0 bila semua lulus.
"""
import http.cookiejar, json, re, sys, time, urllib.parse, urllib.request, os

PORT = sys.argv[1] if len(sys.argv) > 1 else "8791"
BASE = f"http://127.0.0.1:{PORT}"
CFG = json.load(open(os.path.join(os.path.dirname(__file__), "config.json"), encoding="utf-8"))

JAR = http.cookiejar.CookieJar()

def opener():
    return urllib.request.build_opener(urllib.request.HTTPCookieProcessor(JAR))

def req(op, method, path, data=None):
    last = None
    for _attempt in range(3):
        body = urllib.parse.urlencode(data).encode() if data is not None else None
        r = urllib.request.Request(BASE + path, data=body, method=method)
        r.add_header("Connection", "close")  # server PHP built-in single-thread: hindari keep-alive hang
        if body: r.add_header("Content-Type", "application/x-www-form-urlencoded")
        try:
            with op.open(r, timeout=12) as resp:
                return resp.status, resp.geturl(), resp.read().decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.code, BASE + path, e.read().decode("utf-8", "replace")
        except Exception as ex:  # timeout sesaat pada server single-thread -> coba lagi
            last = ex; time.sleep(1.5)
    raise last

results = []
def check(name, ok, detail=""):
    results.append({"test": name, "pass": bool(ok), "detail": detail})
    print(("PASS " if ok else "FAIL ") + name + ((" — " + detail) if detail else ""))

def csrf(html):
    m = re.search(r'name="csrf" value="([a-f0-9]{32,})"', html)
    return m.group(1) if m else ""

# 1 belum login -> diarahkan ke login
op0 = opener()
s, url, html = req(op0, "GET", "/index.php?r=dashboard")
check("akses dashboard tanpa login ditolak", "r=login" in url, url)

# 2 login salah
op = opener()
s, url, html = req(op, "GET", "/index.php?r=login")
tok = csrf(html)
s, url, html = req(op, "POST", "/index.php?r=login", {"csrf": tok, "username": "admin", "password": "salah-total"})
check("login dengan kata sandi salah ditolak", "salah" in html.lower())

# 3 login benar
tok = csrf(html)
s, url, html = req(op, "POST", "/index.php?r=login", {"csrf": tok, "username": "admin", "password": "admin123"})
check("login admin berhasil", "dashboard" in url or CFG["app_name"] in html, url)
check("dashboard memuat nama aplikasi", CFG["app_name"] in html)

# 4 CRUD entitas utama
ent = CFG["entity"]
unique = "UjiSmoke" + str(int(time.time()) % 100000)
fields = dict(ent["create_fields"]); fields[ent["text_field"]] = unique
s, url, html = req(op, "GET", f"/index.php?r={ent['key']}&action=create")
tok = csrf(html)
post = {"csrf": tok}; post.update(fields)
s, url, html = req(op, "POST", f"/index.php?r={ent['key']}&action=save", post)
s, url, html = req(op, "GET", f"/index.php?r={ent['key']}")
check("tambah data muncul di daftar", unique in html)
pos = html.find(unique)
seg = html[pos:pos + 3000] if pos >= 0 else ""
m = re.search(r'action=edit(?:&amp;|&)id=(\d+)', seg)
if m:
    rid = m.group(1)
    edited = unique + "Diedit"
    s, url, html = req(op, "GET", f"/index.php?r={ent['key']}&action=edit&id={rid}")
    tok = csrf(html)
    post2 = {"csrf": tok}; post2.update(fields); post2[ent["text_field"]] = edited
    req(op, "POST", f"/index.php?r={ent['key']}&action=save&id={rid}", post2)
    s, url, html = req(op, "GET", f"/index.php?r={ent['key']}")
    check("ubah data tersimpan", edited in html)
    s, url, html = req(op, "GET", f"/index.php?r={ent['key']}")
    tok = csrf(html)
    req(op, "POST", f"/index.php?r={ent['key']}&action=delete&id={rid}", {"csrf": tok})
    s, url, html = req(op, "GET", f"/index.php?r={ent['key']}")
    check("hapus data menghilangkan dari daftar", edited not in html)
else:
    check("ubah data tersimpan", False, "baris data baru tidak ditemukan")
    check("hapus data menghilangkan dari daftar", False, "baris data baru tidak ditemukan")

# 5 logout lalu dashboard tertolak lagi (tanpa mengikuti redirect otomatis:
# server PHP built-in single-thread dapat menggantung pada rantai redirect panjang)
class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, req, fp, code, msg, headers, newurl):
        return None

def req_nr(op, path):
    """Request tanpa follow redirect; kembalikan (status, headers, body)."""
    r = urllib.request.Request(BASE + path, method="GET")
    r.add_header("Connection", "close")
    try:
        with op.open(r, timeout=12) as resp:
            return resp.status, resp.headers, resp.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e:
        return e.code, e.headers, e.read().decode("utf-8", "replace")

op_nr = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(JAR), NoRedirect())
s, hdrs, html = req_nr(op_nr, "/index.php?r=logout")
check("logout mengarahkan ke login", s in (301, 302) and "r=login" in (hdrs.get("Location") or ""), str(hdrs.get("Location")))
s, hdrs, html = req_nr(op_nr, "/index.php?r=dashboard")
check("dashboard setelah logout ditolak", s in (301, 302) and "r=login" in (hdrs.get("Location") or ""), str(hdrs.get("Location")))

ok_all = all(r["pass"] for r in results)
out = os.path.join(os.path.dirname(__file__), "results.json")
json.dump({"passed": ok_all, "results": results}, open(out, "w", encoding="utf-8"), indent=2, ensure_ascii=False)
print(f"\n{sum(r['pass'] for r in results)}/{len(results)} lulus -> {out}")
sys.exit(0 if ok_all else 1)
