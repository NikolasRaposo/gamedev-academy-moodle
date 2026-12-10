#!/bin/bash
# Roda os testes PHPUnit do bloco dentro do container:
#   docker compose exec moodle bash /opt/seed/run-tests.sh
# Na primeira vez inicializa o ambiente de testes do Moodle (tabelas phpu_ e dataroot próprio), o que leva alguns minutos.
#
# Faz o mesmo que o admin/tool/phpunit/cli/init.php, menos a etapa do Composer: as dependências
# de desenvolvimento já vêm instaladas na imagem (o init.php tentaria baixar o composer.phar).
set -uo pipefail
cd /var/www/moodle

UTIL=public/admin/tool/phpunit/cli/util.php
mkdir -p /var/www/phpunitdata
chown www-data:www-data /var/www/phpunitdata

as_www() { runuser -u www-data -- "$@"; }

as_www php "$UTIL" --diag > /dev/null
case $? in
  0) ;;
  140) as_www php "$UTIL" --install || exit 1 ;;
  141) as_www php "$UTIL" --drop && as_www php "$UTIL" --install || exit 1 ;;
  *) as_www php "$UTIL" --diag; exit 1 ;;
esac

# O phpunit.xml fica na raiz do código, que pertence ao root.
php "$UTIL" --buildconfig || exit 1

as_www vendor/bin/phpunit --colors=never --testdox --testsuite block_gamedevxp_testsuite
