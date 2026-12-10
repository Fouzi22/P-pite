#!/usr/bin/env bash
# Rejoue tous les tests sur une base remise à zéro.
# Usage : tests/run-all.sh BASE DB INSTALL_KEY MAIL_DIR [dossier-captures]
set -euo pipefail
BASE=$1; DB=$2; KEY=$3; MAIL=$4; SHOTS=${5:-}
cd "$(dirname "$0")/.."
mysql -uroot "$DB" -e "DELETE FROM campaigns; DELETE FROM boost_orders; DELETE FROM audit_log; DELETE FROM password_resets; DELETE FROM throttle; DELETE FROM users; DELETE FROM settings WHERE name='contact_email';"
mysql -uroot "$DB" -e "DELETE FROM translation_overrides;" 2>/dev/null || true
rm -f "$MAIL"/*.eml
echo "== Lot 1 =="; BASE=$BASE INSTALL_KEY=$KEY MAIL_DIR=$MAIL node tests/e2e-lot1.js ${SHOTS:+$SHOTS/lot1} | grep -E 'FAIL|passent|échec'
mysql -uroot "$DB" -e "DELETE FROM throttle;"  # le lot 1 a volontairement bloqué le compte admin
mysql -uroot "$DB" < "${DEMO_SQL:-demo/private/sql/demo/demo-installer.sql}"
echo "== Lot 2 =="; BASE=$BASE DB=$DB ADMIN_PW='phrase de passe sûre 2026' node tests/e2e-lot2.js ${SHOTS:+$SHOTS/lot2} | grep -E 'FAIL|passent|échec|Error'
echo "== Lot 3 =="; BASE=$BASE DB=$DB PRIVATE=${PRIVATE:-$(pwd)/private} node tests/e2e-lot3.js ${SHOTS:+$SHOTS/lot3} | grep -E 'FAIL|passent|échec|Error'
echo "== Lot 4 =="; BASE=$BASE DB=$DB MAIL_DIR=$MAIL node tests/e2e-lot4.js ${SHOTS:+$SHOTS/lot4} | grep -E 'FAIL|passent|échec|Error'
echo "== Lot 5 =="; BASE=$BASE DB=$DB MAIL_DIR=$MAIL node tests/e2e-lot5.js ${SHOTS:+$SHOTS/lot5} | grep -E 'FAIL|passent|échec|Error'
echo "== Lot 6 =="; BASE=$BASE DB=$DB node tests/e2e-lot6.js ${SHOTS:+$SHOTS/lot6} | grep -E 'FAIL|passent|échec|Error'
