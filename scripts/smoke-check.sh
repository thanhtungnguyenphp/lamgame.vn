#!/usr/bin/env bash
# Smoke check after a (manual) build or deploy.
# Usage: scripts/smoke-check.sh [base_url]      default: https://lamgame.vn
# Exit code: 0 = all checks passed, 1 = at least one check failed.
set -u

BASE="${1:-https://lamgame.vn}"
BASE="${BASE%/}"
FAIL=0

check() { # expected_code path [label]
  local want="$1" path="$2" got t
  read -r got t < <(curl -s -o /dev/null -m 30 -w '%{http_code} %{time_total}' "${BASE}${path}")
  if [ "$got" = "$want" ]; then
    printf 'OK    %s  %ss  %s\n' "$got" "$t" "$path"
  else
    printf 'FAIL  %s (cần %s)  %s\n' "$got" "$want" "$path"
    FAIL=1
  fi
}

echo "== Trang và API công khai ($BASE)"
for p in / /blog /forum /source-game /viec-lam-game /ai-tools /choi-game \
         /customer/login /auth/register "/search?query=unity" /admin/login \
         /api/banners /api/v1/lottery/latest /api-sport/matches/live \
         /ohha-ai/health /sitemap.xml /robots.txt; do
  check 200 "$p"
done

echo "== Chuyển hướng: /customer/register về /auth/register (một luồng đăng ký, T-003)"
check 302 "/customer/register"

echo "== URL không tồn tại phải là 404 (không phải 200 hay 5xx)"
check 404 "/khong-ton-tai-$(date +%s)"

echo "== Asset Vite (public/build/manifest.json)"
MANIFEST="$(dirname "$0")/../public/build/manifest.json"
if [ -f "$MANIFEST" ]; then
  while read -r f; do
    [ -n "$f" ] && check 200 "/build/$f"
  done < <(python3 -c "import json,sys; m=json.load(open(sys.argv[1])); print('\n'.join(sorted({v['file'] for v in m.values() if 'file' in v})))" "$MANIFEST")
else
  echo "BỎ QUA: không thấy $MANIFEST"
fi

echo
if [ "$FAIL" -eq 0 ]; then echo "KẾT QUẢ: ĐẠT"; else echo "KẾT QUẢ: CÓ LỖI (xem các dòng FAIL)"; fi
exit "$FAIL"
