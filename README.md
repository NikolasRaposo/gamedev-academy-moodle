# GameDev Academy: AVA Moodle para ensino de jogos digitais

Ambiente virtual de aprendizagem (Moodle 5.3) para uma escola de desenvolvimento de jogos, com **tema próprio**, um **bloco de indicadores gamificado** (XP, níveis, conquistas, entregas pendentes e ranking), **relatório da turma com exportação**, **API REST** para integração e um curso de demonstração com perfis de aluno, professor, gestor e conta de integração.

Projeto de portfólio de [Nikolas Raposo](https://github.com/NikolasRaposo): une o que faço em jogos (Unity/C#, sistemas de progressão) com a manutenção e customização de AVA.

![Página inicial com o tema GameDev Academy](docs/img/01-home.png)

## O que tem aqui

| Parte | O que é | Onde |
| --- | --- | --- |
| `theme_gamedevacademy` | Tema filho do Boost: paleta "arcade" (navegação escura, roxo neon, dourado de XP), tipografia Space Grotesk + Inter, botões com sombra de pixel, cards de curso, tela de login e um destaque (hero) na página inicial com as trilhas da escola. Cores e textos configuráveis em *Administração › Aparência › Temas*. Responsivo (herda o grid do Boost). | [`theme/gamedevacademy`](theme/gamedevacademy) |
| `block_gamedevxp` | Bloco de curso. **Aluno** vê o "cartão do jogador": nível e XP, progresso por seção, próximas entregas (com atrasos), conquistas, emblemas e top 5. **Professor/gestor** vê os indicadores da turma: jogadores, progresso médio, XP médio, quem precisa de atenção e ranking, com link para o relatório completo. | [`blocks/gamedevxp`](blocks/gamedevxp) |
| Relatório da turma | Tabela com posição, nível, XP, progresso, entregas pendentes e atrasadas de cada aluno; exporta em CSV, Excel, ODS, JSON, HTML ou PDF pelo *dataformat* do core. | [`blocks/gamedevxp/report.php`](blocks/gamedevxp/report.php) |
| API REST | Serviço externo **GameDev XP API** com `block_gamedevxp_get_player_stats` e `block_gamedevxp_get_course_ranking`, mais duas funções do core. Coleção Postman com testes. | [`db/services.php`](blocks/gamedevxp/db/services.php), [`docs/postman`](docs/postman) |
| Seed | Cria o site de demonstração do zero: configurações, usuários, papéis, 3 cursos, atividades (página, quiz, tarefa, H5P, fórum), progresso simulado, emblema e token da API. | [`seed/seed.php`](seed/seed.php) |
| Docker | Moodle 5.3.2 + PostgreSQL 17. Instala, aplica upgrades de plugins e roda o seed sozinho no primeiro `up`. | [`docker-compose.yml`](docker-compose.yml), [`docker/`](docker) |

## Como subir

Pré-requisito: Docker com Compose v2.

```bash
git clone <este repositório> moodle-gamedev
cd moodle-gamedev
docker compose up -d --build
docker compose logs -f moodle   # espere "[gamedev] pronto em http://localhost:8090"
```

A primeira subida leva alguns minutos (instalação do banco + seed). Depois abra <http://localhost:8090>.

Para mudar porta ou senhas, copie `.env.example` para `.env` antes do primeiro `up`. Para recomeçar do zero: `docker compose down -v`.

### Usuários de teste

Todas as senhas são **de teste** e só existem neste ambiente local (definidas em [`.env.example`](.env.example)).

| Usuário | Senha | Papel | O que mostra |
| --- | --- | --- | --- |
| `admin` | `Admin#Demo2026` | Administrador do site | Tudo, incluindo configurações do tema e do serviço externo |
| `aluno` (Ana Souza) | `Demo#2026` | Estudante | Cartão do jogador com 70% do curso, uma entrega atrasada e conquistas |
| `bruno`, `carla`, `diego`, `elisa` | `Demo#2026` | Estudantes | Turma com progressos diferentes (de 0% a 90%) |
| `professor` (Paulo Teixeira) | `Demo#2026` | Professor (com edição) | Indicadores da turma, alunos que precisam de atenção, relatório |
| `gestor` (Gabriela Nunes) | `Demo#2026` | Gerente **só da categoria** "Jogos Digitais" | Administração com escopo: gerencia os cursos da categoria, não o site |
| `integracao` | `Demo#2026` | Papel próprio "Integração (API GameDev XP)" | Conta de sistema que só lê a API (não precisa logar na interface) |

## Telas

| Aluno: cartão do jogador | Professor: indicadores da turma |
| --- | --- |
| ![Bloco do aluno](docs/img/02-aluno.png) | ![Bloco do professor](docs/img/03-professor.png) |

![Relatório da turma com exportação](docs/img/04-relatorio.png)

![Tour pelo AVA](docs/img/tour.gif)

| Curso visto pelo aluno | Login |
| --- | --- |
| ![Curso com o bloco na lateral](docs/img/02-aluno-curso.png) | ![Tela de login](docs/img/06-login.png) |

| Celular: página inicial | Celular: gaveta de blocos | Papéis, com o de integração |
| --- | --- | --- |
| ![Página inicial no celular](docs/img/05-mobile-home.png) | ![Bloco no celular](docs/img/07-mobile-aluno.png) | ![Papéis e permissões](docs/img/08-papeis.png) |

## API REST

O seed habilita web services e o protocolo REST, autoriza a conta `integracao` no serviço **GameDev XP API** e gera um token permanente:

```bash
TOKEN=$(docker compose exec -T moodle cat /var/www/moodledata/gamedevxp_ws_token.txt)

curl -s http://localhost:8090/webservice/rest/server.php \
  -d wstoken=$TOKEN -d moodlewsrestformat=json \
  -d wsfunction=block_gamedevxp_get_course_ranking -d courseid=2
```

Resposta (resumida):

```json
{
  "courseid": 2,
  "players": [
    { "position": 1, "fullname": "Carla Mendes", "xp": 1028, "level": 4, "progress": 90, "pending": 1, "overdue": 0 },
    { "position": 2, "fullname": "Ana Souza", "xp": 795, "level": 3, "progress": 70, "pending": 2, "overdue": 1 }
  ]
}
```

| Função | Parâmetros | Permissão |
| --- | --- | --- |
| `block_gamedevxp_get_player_stats` | `courseid`, `userid` (0 = eu) | O próprio aluno (`block/gamedevxp:earnxp`); dados de outra pessoa exigem `block/gamedevxp:viewreport` |
| `block_gamedevxp_get_course_ranking` | `courseid` | `block/gamedevxp:viewreport` |

As duas funções também têm `ajax => true`, então podem ser chamadas pelo JavaScript do próprio Moodle. A coleção [`docs/postman`](docs/postman) busca o curso pelo shortname, pega o ranking e consulta o primeiro jogador, com testes em cada passo:

```bash
postman collection run docs/postman/gamedevxp-api.postman_collection.json --env-var token=$TOKEN
```

## Perfis e permissões

O bloco define três *capabilities* ([`db/access.php`](blocks/gamedevxp/db/access.php)), com valores padrão por arquétipo de papel:

| Capability | Padrão | Para quê |
| --- | --- | --- |
| `block/gamedevxp:addinstance` | professor com edição, gerente | Adicionar o bloco ao curso |
| `block/gamedevxp:earnxp` | estudante | Ser "jogador": ganhar XP, aparecer no ranking, ver o próprio cartão |
| `block/gamedevxp:viewreport` | professor, professor com edição, gerente | Ver indicadores da turma, relatório e dados de outros alunos (inclusive pela API) |

Como é tudo capability, dá para ajustar sem código: por exemplo, dar `viewreport` a um papel de *tutor* ou tirar `earnxp` de ouvintes. O seed ainda mostra dois padrões comuns de administração de AVA: o **gestor com escopo de categoria** e o **papel de sistema só para integração**, com o mínimo de permissões.

## Decisões técnicas

- **Nada de tabela nova.** O XP é calculado na hora a partir das APIs do core: conclusão de atividades (`completion_info`), notas do livro de notas (`grade_get_grades`), prazos de tarefa/quiz (`cm_info::customdata`) e emblemas (`badges_get_user_badges`). Não existe dado duplicado para sincronizar nem para apagar, e o *privacy provider* é `null_provider`.
- **Uma classe, duas saídas.** [`stats_calculator`](blocks/gamedevxp/classes/local/stats_calculator.php) alimenta o bloco, o relatório e a API, então os números são os mesmos em todo lugar.
- **Regra de XP simples e explicável:** 100 XP por atividade concluída + até 50 XP pela nota; um nível a cada 300 XP. A regra aparece no relatório para o professor.
- **"Precisa de atenção"** = menos de 30% de progresso ou alguma entrega atrasada. É o indicador que o professor usa para agir.
- **Tema filho, não fork.** O tema só sobrescreve variáveis SCSS e três métodos do renderer (fontes, logo padrão e o hero da página inicial). Atualizações do Boost continuam valendo.
- **Moodle 5.3 (estrutura `public/`).** O Dockerfile aponta o Apache para `public/` e usa `FallbackResource /r.php`, como pede a versão. Os plugins declaram `requires` do 4.5 LTS e usam só APIs que existem desde então.
- **Ambiente reproduzível.** Pacote oficial de release + pacote de idioma pt_br baixados no build; instalação, upgrade e seed no entrypoint; cron rodando a cada minuto no próprio container.

## Qualidade

- `phpcs` com o padrão `moodle` ([moodle-cs](https://github.com/moodlehq/moodle-cs)): 0 erros e 0 avisos em `theme/`, `blocks/` e `seed/`.
- Testes PHPUnit do bloco em [`blocks/gamedevxp/tests`](blocks/gamedevxp/tests): limites de nível, XP com nota máxima, pendências atrasadas, ranking e permissões da API. Última execução (Moodle 5.3.2, PHP 8.3, PostgreSQL 17, PHPUnit 11.5): `OK (3 tests, 26 assertions)`.
- Instalação limpa validada: `docker compose down -v && docker compose up -d --build` instala o Moodle, roda o seed sem erros e termina com `[gamedev] pronto`.

```bash
# estilo (usa a imagem oficial do Composer, sem instalar PHP na máquina)
docker run --rm -v "$PWD":/app -w /app/.tools composer:2 sh -c \
  "composer require -n -q moodlehq/moodle-cs && cd .. && .tools/vendor/bin/phpcs --standard=moodle theme blocks seed"

# testes (dentro do container)
docker compose exec moodle bash /opt/seed/run-tests.sh
```

## O que é meu e o que é do Moodle

- **Meu (este repositório):** `theme/gamedevacademy`, `blocks/gamedevxp`, `seed/`, `docker/`, `docker-compose.yml`, a coleção Postman e a documentação.
- **Moodle core (não versionado aqui):** todo o resto, baixado no build da imagem a partir de download.moodle.org (GPL v3). A imagem base é a `moodlehq/moodle-php-apache`, mantida pela Moodle HQ. O pacote H5P de exemplo é uma fixture que vem com o próprio Moodle. Fontes Inter e Space Grotesk via Google Fonts (OFL).

## Licença

GPL v3 ou posterior, como o Moodle.
