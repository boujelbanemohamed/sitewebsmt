#!/usr/bin/env bash
# Le serveur de monetiquetunisie.com n'envoie pas son certificat intermédiaire
# (Sectigo DV R36). Les navigateurs le récupèrent seuls, pas cURL/Guzzle.
# Ce script reconstitue la chaîne via l'URL « CA Issuers » (AIA) du certificat
# et crée un bundle = autorités système + intermédiaires manquants.
#
# Usage : ddev exec bash scripts/ca-bundle-wordpress.sh
#
# Si le conteneur ne peut pas joindre crt.sectigo.com, télécharger le
# certificat depuis le Mac dans private/intermediaire.crt (voir README) :
# le script l'utilisera à la place du téléchargement.
set -euo pipefail

HOST=monetiquetunisie.com
OUT=/var/www/html/private/ca-bundle.pem
SYSTEM_CA=/etc/ssl/certs/ca-certificates.crt
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

mkdir -p "$(dirname "$OUT")"
echo | openssl s_client -connect "$HOST:443" -servername "$HOST" 2>/dev/null \
  | openssl x509 -out "$WORK/cert0.pem"

cp "$SYSTEM_CA" "$WORK/bundle.pem"
current="$WORK/cert0.pem"
for level in 1 2 3; do
  url=$(openssl x509 -in "$current" -noout -text | grep -oP 'CA Issuers - URI:\K\S+' || true)
  [ -z "$url" ] && break
  local_file=/var/www/html/private/intermediaire$([ "$level" -gt 1 ] && echo "$level").crt
  if [ -f "$local_file" ]; then
    cp "$local_file" "$WORK/raw$level"
  else
    curl -fsS --retry 3 --retry-delay 2 "$url" -o "$WORK/raw$level"
  fi
  openssl x509 -inform DER -in "$WORK/raw$level" -out "$WORK/cert$level.pem" 2>/dev/null \
    || openssl x509 -in "$WORK/raw$level" -out "$WORK/cert$level.pem"
  echo "Ajouté : $(openssl x509 -in "$WORK/cert$level.pem" -noout -subject)"
  cat "$WORK/cert$level.pem" >> "$WORK/bundle.pem"
  # Arrêt dès que la chaîne est validée par les autorités système.
  if curl -fsS --cacert "$WORK/bundle.pem" -o /dev/null "https://$HOST/wp-json/"; then
    cp "$WORK/bundle.pem" "$OUT"
    echo "OK : chaîne complète, bundle écrit dans $OUT"
    exit 0
  fi
  current="$WORK/cert$level.pem"
done
echo "Échec : impossible de reconstituer la chaîne de certificats." >&2
exit 1
