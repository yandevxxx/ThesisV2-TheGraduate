"""Mengukur waktu respons halaman yang sama di instance tanpa Debug Toolbar (staging),
sebagai pembanding hasil ukur_resource.py. Kredensial dari MON_USER / MON_PW."""
import json, os, re, statistics, sys, time, requests
sys.path.insert(0, os.path.dirname(__file__))
import ukur_resource as u
BASE = os.environ.get("MON_BASE_STAGING", "http://localhost:8081")
s = requests.Session()
page = s.get(BASE + "/auth/login", timeout=30).text
tok = re.search(r'<input type="hidden" name="([^"]+)" value="([^"]+)"', page)
data = {"username": os.environ["MON_USER"], "password": os.environ["MON_PW"], "use_local_password": "1"}
if tok: data[tok.group(1)] = tok.group(2)
s.post(BASE + "/auth/signInAccount", data=data, timeout=60)
s.get(BASE + "/graduate/enter/graduate", timeout=30)
assert s.get(BASE + "/graduate/admin_tendik", allow_redirects=False, timeout=30).status_code == 200, "login staging gagal"
out = []
for label, path, login in u.TARGETS:
    c = s if login else requests.Session()
    t = []
    for _ in range(u.REPEAT):
        t0 = time.time(); r = c.get(BASE + path, timeout=120); t.append((time.time() - t0) * 1000)
    out.append({"halaman": label, "status": r.status_code, "client_ms_median": round(statistics.median(t), 2)})
    print(f"{label:38} {r.status_code} staging client {statistics.median(t):8.1f} ms")
json.dump(out, open(sys.argv[1], "w", encoding="utf-8"), ensure_ascii=False, indent=2)
