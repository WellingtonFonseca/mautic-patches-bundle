---
id: instalacao
titulo: Instalação
grupo: Administração
---

## 45. Antes de começar {#requisitos}

- Mautic 5.0 ou mais novo.
- PHP 8.1 ou mais novo.
- Acesso aos arquivos do servidor e ao terminal do Mautic.
- Um usuário com permissão de administrador.
- O plugin não pede nenhuma biblioteca extra. Não há `composer require`.

## 46. Instalar o plugin {#instalar}

- O Mautic lê os plugins da pasta `docroot/plugins`.
- O nome da pasta precisa ser exatamente `MauticPatchesBundle`.

1. Baixe o código em https://github.com/WellingtonFonseca/mautic-patches-bundle.
2. Use `git clone` ou o arquivo zip do GitHub.
3. Coloque o conteúdo na pasta do Mautic, sem pasta extra no meio.
4. Ajuste o dono dos arquivos para o usuário do servidor web, se precisar.

:::exemplo
`git clone https://github.com/WellingtonFonseca/mautic-patches-bundle.git docroot/plugins/MauticPatchesBundle`
:::

- O arquivo `docroot/plugins/MauticPatchesBundle/Config/config.php` precisa existir.
- Se ele estiver em outra pasta, o plugin não aparece.

## 47. Registrar no Mautic {#registrar}

- Rode estes comandos na raiz do Mautic, com o usuário do servidor web:

:::exemplo
`php bin/console cache:clear`

`php bin/console mautic:plugins:reload`
:::

- O cache guarda a lista de plugins. Sem limpar, o plugin não aparece e não dá erro.
- `mautic:plugins:install` faz o mesmo que `mautic:plugins:reload`. Use o que preferir.
- Depois, abra **Configurações > Plugins**.
- Procure **Mautic Patches** na lista.
- Se ele não aparecer, confira o nome da pasta e rode `cache:clear` de novo.

## 48. Ativar {#ativar}

- Em **Configurações > Plugins**, clique em **Mautic Patches**.
- Marque como **Publicado** e salve.
- Não há configuração inicial. Cada melhoria funciona sozinha.
- Atualize a página do Mautic com Ctrl+F5 para ver as telas novas.

## 49. Atualizar {#atualizar}

1. Baixe a versão nova do código.
2. Troque o conteúdo da pasta `MauticPatchesBundle` pelo novo.
3. Rode `cache:clear` e `mautic:plugins:reload`.

- Com `git`, basta rodar `git pull` dentro da pasta do plugin.
- Anote a versão atual antes de atualizar. Ela fica em `Config/config.php`.

## 50. Desinstalar {#desinstalar}

1. Em **Configurações > Plugins**, desmarque **Publicado** no Mautic Patches e salve.
2. Apague a pasta `docroot/plugins/MauticPatchesBundle`.
3. Rode `php bin/console cache:clear`.

- As melhorias somem na hora. Os seus dados do Mautic não mudam.

## 51. Instalar com Docker (opcional) {#docker}

- Se o Mautic roda em Docker, monte a pasta do plugin em `docker-compose.yml`:

:::exemplo
`../mautic-patches-bundle:/var/www/html/docroot/plugins/MauticPatchesBundle`
:::

- Aplique o mesmo volume nos três serviços: web, cron e worker.
- Rode `cache:clear` dentro do container web.
- Refaça o `cache:clear` sempre que os containers forem recriados.
