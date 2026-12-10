#!/bin/bash
# Sobe o Moodle: espera o banco, instala na primeira vez, aplica upgrades de plugins,
# roda o seed de demonstração (uma vez) e mantém o cron rodando em segundo plano.
set -euo pipefail

cd /var/www/moodle
DATAROOT=/var/www/moodledata
CLI=public/admin/cli
[ -d "$CLI" ] || CLI=admin/cli

as_www() { runuser -u www-data -- "$@"; }

echo "[gamedev] aguardando o PostgreSQL em ${MOODLE_DB_HOST}..."
until PGPASSWORD="$MOODLE_DB_PASSWORD" pg_isready -h "$MOODLE_DB_HOST" -U "$MOODLE_DB_USER" -q; do sleep 2; done

mkdir -p "$DATAROOT/lang"
[ -d "$DATAROOT/lang/pt_br" ] || cp -r /opt/langpacks/pt_br "$DATAROOT/lang/"
chown -R www-data:www-data "$DATAROOT"

installed=$(PGPASSWORD="$MOODLE_DB_PASSWORD" psql -h "$MOODLE_DB_HOST" -U "$MOODLE_DB_USER" -d "$MOODLE_DB_NAME" -tAc \
  "SELECT 1 FROM information_schema.tables WHERE table_name = 'mdl_config'" || true)

if [ "$installed" != "1" ]; then
  echo "[gamedev] instalando o Moodle (primeira execução)..."
  as_www php "$CLI/install_database.php" --agree-license \
    --lang=pt_br \
    --fullname="GameDev Academy" --shortname="GameDev" \
    --summary="Escola de desenvolvimento de jogos digitais" \
    --adminuser=admin --adminpass="$MOODLE_ADMIN_PASSWORD" --adminemail="admin@gamedev.example"
fi

echo "[gamedev] aplicando upgrades de plugins..."
as_www php "$CLI/upgrade.php" --non-interactive

if [ ! -f "$DATAROOT/.gamedev-seeded" ]; then
  echo "[gamedev] criando conteúdo de demonstração..."
  as_www php /opt/seed/seed.php && touch "$DATAROOT/.gamedev-seeded"
fi

as_www php "$CLI/purge_caches.php"

# Cron do Moodle a cada minuto (conclusão de curso, badges, tarefas agendadas).
( while true; do sleep 60; as_www php "$CLI/cron.php" > /dev/null 2>&1 || true; done ) &

echo "[gamedev] pronto em ${MOODLE_WWWROOT}"
exec "$@"
