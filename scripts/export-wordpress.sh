#!/usr/bin/env bash
# Exporte le contenu du site WordPress actuel (API REST publique) et tous les
# fichiers de wp-content/uploads qu'il référence, dans private/wp-export/.
# La migration Drupal (module smt_migrate) lit ensuite ces fichiers locaux.
#
# À lancer SUR LE MAC (pas dans DDEV) :  bash scripts/export-wordpress.sh
set -euo pipefail
cd "$(dirname "$0")/.."

HOST=monetiquetunisie.com
OUT=private/wp-export
BUNDLE=private/ca-bundle-host.pem
mkdir -p "$OUT/uploads"
WORK=$(mktemp -d)
trap 'rm -rf "$WORK"' EXIT

# 1. Chaîne de certificats : le serveur n'envoie pas l'intermédiaire Sectigo.
echo "→ Vérification du certificat de $HOST"
echo | openssl s_client -connect "$HOST:443" -servername "$HOST" 2>/dev/null | openssl x509 -out "$WORK/c0.pem"
cp /etc/ssl/cert.pem "$BUNDLE"
current="$WORK/c0.pem"
for i in 1 2 3; do
  if curl -fsS --cacert "$BUNDLE" -o /dev/null "https://$HOST/wp-json/"; then
    break
  fi
  url=$(openssl x509 -in "$current" -noout -text | sed -n 's/.*CA Issuers - URI:\(.*\)$/\1/p' | head -1)
  if [ -z "$url" ]; then echo "Chaîne de certificats introuvable." >&2; exit 1; fi
  curl -fsS --retry 3 "$url" -o "$WORK/r$i"
  openssl x509 -inform DER -in "$WORK/r$i" -out "$WORK/c$i.pem" 2>/dev/null || openssl x509 -in "$WORK/r$i" -out "$WORK/c$i.pem"
  echo "  + $(openssl x509 -in "$WORK/c$i.pem" -noout -subject)"
  cat "$WORK/c$i.pem" >> "$BUNDLE"
  current="$WORK/c$i.pem"
done
# Le serveur coupe parfois la connexion (pare-feu Wordfence) : réessais sur
# toutes les erreurs et courte pause entre les requêtes.
CURL="curl -fsS --retry 6 --retry-all-errors --retry-delay 4 --cacert $BUNDLE"

# 2. Données (JSON).
echo "→ Export des données"
get() {
  # Déjà exporté et complet (tableau JSON fermé) : on ne refait pas.
  if [ -s "$OUT/$1.json" ] && [ "$(tail -c 1 "$OUT/$1.json")" = "]" ]; then
    echo "  $1.json déjà présent"
    return
  fi
  rm -f "$OUT/$1.json"
  $CURL "https://$HOST/wp-json/wp/v2/$2" -o "$OUT/$1.json.part"
  mv "$OUT/$1.json.part" "$OUT/$1.json"
  echo "  $1.json ($(wc -c < "$OUT/$1.json" | tr -d ' ') octets)"
  sleep 2
}
get categories            'categories?per_page=100'
get categorie-solution    'categorie-solution?per_page=100'
get categorie-partenaire  'categorie-partenaire?per_page=100'
get pays-partenaire       'pays-partenaire?per_page=100'
get solutions             'solutions?per_page=100&_embed=wp:featuredmedia'
get partenaires           'partenaire?per_page=100&_embed=wp:featuredmedia'
get posts                 'posts?per_page=100&_embed=wp:featuredmedia'

# 3. Fichiers référencés (images, logos, PDF…).
echo "→ Téléchargement des fichiers de wp-content/uploads"
# Dés-échappement JSON (\/ et \") avant extraction des URLs.
cat "$OUT"/*.json | sed 's#\\/#/#g; s#\\"#"#g' \
  | grep -oE "https?://(www\.)?$HOST/wp-content/uploads/[^\"'<> )]+" \
  | sed 's/[?#].*//' > "$WORK/files-raw.txt"
# + fichiers de la page d'accueil, des icônes et du pied de page.
grep -E '^https?://' scripts/assets-extra.txt >> "$WORK/files-raw.txt" || true
sort -u "$WORK/files-raw.txt" > "$WORK/files.txt"
total=$(wc -l < "$WORK/files.txt" | tr -d ' ')
# Pour les fichiers : pas de réessai sur 404 (fichier réellement absent).
FILE_CURL="curl -fsS --retry 3 --retry-delay 3 --cacert $BUNDLE"
ok=0; ko=0
while IFS= read -r url; do
  rel=${url#*wp-content/uploads/}
  dest="$OUT/uploads/$rel"
  if [ -s "$dest" ]; then ok=$((ok+1)); continue; fi
  mkdir -p "$(dirname "$dest")"
  if $FILE_CURL "$url" -o "$dest" 2>/dev/null; then ok=$((ok+1)); else ko=$((ko+1)); echo "  échec : $url"; rm -f "$dest"; fi
  sleep 0.3
done < "$WORK/files.txt"
echo "  $ok / $total fichiers récupérés ($ko échecs)"
echo "OK : export terminé dans $OUT"
