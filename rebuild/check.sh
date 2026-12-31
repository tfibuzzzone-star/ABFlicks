#!/usr/bin/env bash
# Opens every kind of page on the rebuilt site and reports what is wrong.
cd "$(dirname "$0")"
set -a; [ -f .env ] && . ./.env; set +a
# The test copy is opened six pages at a time. A live site is opened one at a time, so it is not overloaded.
[ -n "${1:-}" ] && MANY=1 || MANY=6
SITE="${1:-http://localhost:${PORT:-8095}}"; bad=0; res=$(mktemp)
one() { # address, words that must be on the page
  out=$(curl -sL -m 60 -w '\n%{http_code}' "$SITE$1"); code=${out##*$'\n'}
  if [ "$code" != "${3:-200}" ]; then echo "FAIL $code  $1"
  elif ! grep -qiF -- "$2" <<<"$out"; then echo "FAIL no \"$2\"  $1"
  elif grep -qE 'Fatal error|critical error on this website' <<<"$out"; then echo "FAIL error text  $1"
  else echo "ok    $1"; fi
}
n=0
try() { one "$@" >>"$res" & n=$((n+1)); if [ $((n % MANY)) = 0 ]; then wait; fi; }
try / "Counting down"
try / "New on streaming"
try /news-wire/ "Hindustan Times"
try "/?abflicks_app=home" '"soon"'
try "/?abflicks_app=search&q=rrr" "RRR"
try /movies/ "movies"
try /movies/rrr-2022/ "What critics say"
try "/movies/rrr-2022/?abflicks_app=film" '"title":"RRR"'
try /people/ "people"
try /people/dulquer-salmaan/ "Dulquer Salmaan"
try /film-director/s-s-rajamouli/ "RRR"
try /film-year/2024/ "2024"
try /movie-genre/drama/ "drama"
try /box-office/ "box office"
try /box-office-this-week/ "box office"
try /telugu/telugu-box-office/ "box office"
try /reviews/ "reviews"
try /in-cinemas/ "cinemas"
try /coming-soon/ "coming soon"
try /streaming-now/ "streaming"
try /upcoming-releases/ "upcoming"
try /search-films-and-people/ "search"
try /compare-films/ "compare"
try /ott/ "ott"
try /blog/ "news"
try /games/ "arcade"
try /games/framebreak/ "framebreak"
try /tools/ "scanner"
try /tbz-app/ "tbz"
try /varanasi/ "Varanasi"
try /about/ "about"
try /editorial-standards/ "standards"
try "/wp-json/tfbz-catalog/v1/discovery/ratings" '"title"'
try "/wp-json/tfbz-catalog/v1/discovery/top-250" '"title"'
try /no-such-page/ "" 404
wait; sort "$res"; ! grep -q "^FAIL" "$res" || bad=1; rm -f "$res"
if command -v docker >/dev/null && docker compose ps -q web 2>/dev/null | grep -q .; then
  n=$(docker compose exec -T web sh -c 'grep -c "PHP Fatal" wp-content/debug.log 2>/dev/null || true'); echo "Fatal errors in the log: ${n:-0}"; [ "${n:-0}" = 0 ] || bad=1
fi
[ $bad = 0 ] && echo "ALL GOOD" || { echo "Some pages need attention. See docs/13-DEBUGGING.md"; exit 1; }
