#!/bin/bash
# Empreintes SHA-256 du code, pour vérifier que personne ne l'a changé.
#   bash empreintes.sh                      recalcule EMPREINTES.sha256 (à lancer avant chaque envoi sur GitHub)
#   bash empreintes.sh verifier             compare les fichiers de ce dossier aux empreintes
#   bash empreintes.sh verifier https://... télécharge les fichiers du serveur et les compare aux empreintes
set -u
cd "$(dirname "$0")" || exit 1
liste=EMPREINTES.sha256
if command -v shasum >/dev/null; then somme="shasum -a 256"; else somme="sha256sum"; fi

case "${1:-}" in
	"") # Tous les fichiers de code suivis par Git, toujours dans le même ordre
		git ls-files -z -- '*.js' '*.html' '*.css' '*.php' | LC_ALL=C sort -z | xargs -0 $somme > "$liste.tmp" && [ -s "$liste.tmp" ] || { rm -f "$liste.tmp"; echo "Calcul impossible."; exit 1; }
		mv "$liste.tmp" "$liste"; echo "$(grep -c . "$liste") empreintes dans $liste." ;;

	verifier)
		url="${2:-}"; bons=0; mauvais=0
		tmp="$(mktemp)"; trap 'rm -f "$tmp"' EXIT
		while read -r attendue fichier; do
			if [ -z "$url" ]; then source="$fichier"
			else
				# Un serveur exécute le PHP au lieu de l'envoyer : il n'est pas vérifiable à distance
				case "$fichier" in *.php) continue;; esac
				source="$tmp"; curl -fsS -o "$tmp" "${url%/}/$fichier" 2>/dev/null </dev/null || source=""
			fi
			if [ ! -r "$source" ]; then echo "ABSENT    $fichier"; mauvais=$((mauvais+1))
			elif [ "$($somme < "$source" | cut -c1-64)" = "$attendue" ]; then bons=$((bons+1))
			else echo "DIFFERENT $fichier"; mauvais=$((mauvais+1)); fi
		done < "$liste"
		echo "$bons identiques, $mauvais en erreur."
		[ $mauvais = 0 ] && [ $bons -gt 0 ] ;;

	*) sed -n '2,5p' "$0"; exit 1 ;;
esac
