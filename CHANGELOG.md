# Changelog

Um bloco por dia, do mais novo para o mais antigo. Formato fixo: `## AAAA-MM-DD` e uma linha `- ` por mudança (a tela do plugin lê este arquivo).

## 2026-12-18
<!-- v0.34.2 -->
<!-- v0.35.0 -->
- Segmento (aba Filtros dos detalhes e modal de detalhes): os filtros agora aparecem com o mesmo design da tela Editar, somente leitura, sem os botões de mover, remover, clonar e duplicar
- Modais de preferências do contato (um contato e o Alterar Preferências do cabeçalho da lista): agora mostram uma tabela de canais (Alterar, Preferido, Ativo, Canais, Frequência), com a mesma largura do modal de detalhes do segmento
- Alterar Preferências em lote: só os canais marcados com Alterar são mudados; os outros ficam como estão
- Alterar Preferências em lote: mudar só a frequência (período escolhido) ou só a data de pausa (seletor de data) agora marca Alterar e salva; o Ativo do cabeçalho atualiza o Preferido de cada linha; o canal preferido só é aplicado quando você muda o Preferido

## 2026-12-17
<!-- v0.34.0 -->
- API de segmentos: criar segmento agora exige a permissão de criar, e editar exige editar os próprios ou editar os de outros (conforme quem criou o segmento). Sem a permissão, a API responde 403; em edição em lote, se um item não for permitido, nada é salvo

## 2026-12-16
<!-- v0.33.0 -->
- Excluir em lote: a página agora tem a aba Filtros, igual à do segmento (campo, condição e valor), e a aba Contatos com a tabela de quem será excluído. Sem nenhum filtro, nada é contado nem excluído

## 2026-12-14
<!-- v0.32.0 -->
- Segmentos: as ajudas de Configurações e Distinct na tela de detalhes e na janela de detalhes do segmento agora também são avisos recolhidos, iguais ao da edição

## 2026-12-12
<!-- v0.27.0 -->
<!-- v0.28.0 -->
<!-- v0.29.0 -->
<!-- v0.30.0 -->
<!-- v0.31.0 -->
- Segmentos: as sugestões de valores dos filtros agora mostram só os valores dos contatos e empresas do próprio usuário quando ele só pode ver os próprios registros
- Segmentos: a lista de contatos de um segmento agora respeita a permissão: segmento inexistente retorna não encontrado e segmento de outro usuário retorna acesso negado
- Segurança: os botões de atualizar segmento, atualizar campanha, recalcular datas de espera e a exclusão de contatos em lote agora exigem o token CSRF do Mautic; um envio sem o token é recusado com erro 403
- Segurança: nomes de contato, perfil e credencial com caracteres HTML agora aparecem como texto no cabeçalho do modal de preferências e no erro ao excluir perfil; links de campos de contato só abrem se começarem com http ou https
- Recalcular datas de espera: a tela analisa no máximo 5000 contatos por vez; se houver mais, mostra aviso de lista parcial, bloqueia o botão de aplicar (a aplicação recusa com erro 409) e indica o comando de terminal mautic:patches:wait:recalculate
- Segurança: o registro de tempo da API agora ignora requisições sem login (401/403) e rotas inexistentes, e cada arquivo diário do log tem limite de tamanho (20 MB) e de linha (16 KB)
- Campanhas: a condição de campos do contato agora recusa, com aviso abaixo do campo, um operador que não pertence ao campo escolhido

## 2026-12-11
<!-- v0.25.1 -->
<!-- v0.26.0 -->
- Segmentos: a ajuda do campo Distinct agora é um aviso recolhido (ícone quadrado) que abre ao clicar, fecha sozinho em 2 segundos, fica aberto com o mouse em cima e fecha ao clicar de novo
- Esperar: corrigido o erro que derrubava o servidor quando o fuso horário padrão do sistema estava vazio; agora o plugin usa UTC nesse caso

## 2026-12-08
<!-- v0.24.0 -->
<!-- v0.25.0 -->
- Esperar: nova opção "Na data" no campo Quando: o contato espera até a própria data do campo, sem quantidade nem unidade (esses campos somem). Útil para um disparo 8 dias antes e outro no dia exato
- Esperar: a quantidade de Antes/Depois agora precisa ser maior que zero; valor negativo ou zero é recusado com aviso. Para esperar até a própria data, use "Na data"

## 2026-12-07
<!-- v0.23.0 -->
- Exportar definição dos campos agora inclui a descrição de cada campo, quando o plugin MCP está instalado
- Importar definição: campo novo sem descrição bloqueia a importação inteira (nada é salvo) e a conferência lista os campos. Campo que já existe só recebe a descrição se estiver sem uma; a conferência avisa quando copia ou mantém

## 2026-12-04
<!-- v0.22.0 -->
- Nova ação de campanha Quando: segura o contato até a próxima data do calendário que bate com a regra, escolhida entre dia do mês (de 1 a 31) ou dias da semana. Contados a partir da chegada do contato ao passo; o dia da chegada conta
- Na ação Quando, mês sem o dia escolhido (29, 30 ou 31) usa o último dia do mês, e a data usa o fuso do sistema. O formulário avisa as duas coisas
- Mudar a regra do Quando ou do Esperar não reagenda quem já está esperando: um aviso nos formulários explica e aponta para Recalcular datas na aba Etapas, que agora também vale para o Quando

## 2026-12-03
<!-- v0.20.0 -->
<!-- v0.21.0 -->
- Na condição Campos de contato da campanha, os campos de data e data e hora ganham o mesmo seletor de data dos filtros de segmento: Data fixa, Relativo (hoje, esta semana, este mês...), Período e Aniversário
- Na edição do email, o painel da direita fica oculto e só aparece na aba Avançado; nas outras abas a coluna principal ocupa a largura toda. Se um erro de validação cair nesse painel, a aba Avançado abre sozinha

## 2026-12-02
<!-- v0.19.1 -->
- Nos nodes da campanha, o badge de editar, clonar, deletar e localizar agora deixa um espaço depois do texto, que não termina mais colado na borda

## 2026-12-01
<!-- v0.16.0 -->
<!-- v0.17.0 -->
<!-- v0.18.0 -->
<!-- v0.18.1 -->
<!-- v0.19.0 -->
- Em Desempenho, a tela agora tem duas abas: Uso da API (o que já existia) e Segmentos
- Nova aba Segmentos em Desempenho: ranking dos segmentos que mais pesam no servidor no cron, com tempo médio, p95, SQL, consultas, quantos contatos entram e saem, e um veredito com o ajuste sugerido para cada um (só mede, não altera o cron)
- Na aba Segmentos, o botão Analisar filtros roda EXPLAIN nos 10 segmentos mais pesados e aponta varreduras completas de tabela
- Novo comando mautic:performance:report --segments mostra o mesmo ranking no terminal
- No canvas da campanha, o nó sob o mouse (ou com foco) agora fica à frente dos vizinhos, e os badges abertos (Clonar, Editar, Remover) não ficam mais escondidos atrás de outros nós
- No Jump to Event (Locate), o nó de destino agora aparece destacado acima da tela escura, e a tela escura não fecha mais ao clicar nela: um botão vermelho Fechar fixo no centro, embaixo, é a única forma de fechá-la
- No canvas da campanha (editor e visualização), o nó das condições Campos de contato e Campos de Custom Object agora mostra os critérios aplicados abaixo do nome, sem precisar abrir a condição

## 2026-11-30
<!-- v0.15.0 -->
<!-- v0.16.0 -->
- Removidas as rotas de API POST /api/segments/{id}/rebuild e GET /api/plugins-installed; elas agora ficam no plugin MCP. O botão Atualizar do segmento continua igual
- O site de documentação do plugin agora mostra o changelog no fim da página

## 2026-11-29
<!-- v0.13.2 -->
<!-- v0.14.0 -->
<!-- v0.14.1 -->
<!-- v0.14.2 -->
<!-- v0.14.3 -->
- Corrigido o erro 500 ao excluir um papel usado por credencial de API: agora o papel é mantido e a mensagem de erro informa quais credenciais o usam (também na exclusão em lote)
- Corrigido o texto quebrado da tela de consentimento OAuth ("%nome do app%"): agora mostra o nome do aplicativo
- Removida a API de acessos (/api/access: permissões, papéis e usuários); ela agora fica no plugin MCP

## 2026-11-28
<!-- v0.7.1 -->
<!-- v0.9.0 -->
<!-- v0.9.1 -->
<!-- v0.10.0 -->
<!-- v0.10.1 -->
<!-- v0.11.0 -->
<!-- v0.12.0 -->
<!-- v0.13.0 -->
<!-- v0.13.1 -->
- Os selos (badges) das listas, do canvas da campanha e dos detalhes agora seguem um único sistema de cores por nome (verde, vermelho, laranja, azul, roxo, verde-azulado, cinza), mantendo as cores de hoje; o selo de teste tem cor própria (roxo) e as animações dos selos foram unificadas (50 ms)
<!-- v0.8.0 -->
<!-- v0.8.1 -->
- A animação dos selos agora dura 50 ms e não é mais desligada pela opção de reduzir movimento
- Nova rota da API GET /api/plugins-installed (somente leitura, permissão plugin:plugins:manage): retorna a versão do Mautic e a lista de plugins instalados (nome, bundle, versão, ausente, publicado)
- Na aba Sobre da janela do plugin, o nome agora aparece como Mautic Patches • versão (a versão instalada, lida de Config/config.php)
- Novas rotas da API de acessos: GET /api/access/permissions (catálogo de permissões), GET /api/access/roles/definition?name= e GET /api/access/roles/definitions (exportam a definição portátil de um papel ou de todos; permissão user:roles:view) e POST /api/access/roles/apply (aplica definições de papéis, só administrador; simulação por padrão, modo replace ou merge, com trava do último administrador)
- Novas rotas da API de usuários, só para administrador: GET /api/access/users/definitions?roleName= (exporta os usuários com o hash da senha, nunca token nem chave de API), POST /api/access/users/apply (cria ou atualiza por username, com a mesma senha; simulação por padrão; sendReset envia o e-mail de nova senha), POST /api/access/users/{id}/delete, /active (corpo {"active": true|false}) e /reset (e-mail de nova senha). Travas: não excluir nem desativar a si mesmo nem o último administrador ativo. Cada aplicação e ação vai para o log de auditoria

## 2026-11-27
- No canvas da campanha, os botões Clonar, Editar e Remover de cada bloco viraram selos com ícone que abrem o texto ao passar o mouse, na mesma ordem e cores, em coluna na borda direita do bloco. O painel que abre ao clicar num ponto de conexão fica fixo embaixo, no centro da tela, com selo Voltar nas listas, título no cartão do evento clonado e o rodapé de cada cartão inteiro clicável
- No canvas da campanha, o selo Desconectar não aparece mais por cima do painel de eventos aberto
- Nos filtros do segmento, campos de data ganharam um seletor Tipo na barra flutuante (Data fixa, Relativo, Período, Aniversário) que monta o valor sem digitar texto (ex.: 5 dias depois de hoje, aniversário com folga de 3 dias)
- Nos filtros do segmento, o rótulo do campo (à esquerda do campo de valor) agora ocupa no mínimo um terço da largura; se o nome for maior, o rótulo cresce

## 2026-11-26
- Nos detalhes do segmento (página e janela da lista), nova coluna à direita só de leitura com Configurações (categoria, visível a outros, centro de preferências, ativo) e Distinct (ativo, remover vazios, campos), no mesmo visual da edição, com Sim/Não. Na página, ela aparece só na aba Detalhes (a primeira, aberta ao entrar); o botão Mais > saiu dos detalhes do segmento e a edição não mudou
- Na edição do segmento, nova aba Distinct: ao ativar e escolher campos (só campos com índice), fica só o contato de menor ID entre os que têm o mesmo valor nesses campos; os outros saem do segmento e das campanhas que o usam. A opção Remover vazios define se contato com campo vazio sai ou fica fora do Distinct. O valor numérico 0 conta como valor. A lista de campos mostra "Nome (alias)", e a lista de segmentos e os detalhes da campanha mostram um selo laranja Distinct nos segmentos com a opção ativa

## 2026-11-25
- Na edição do segmento, o aviso de uma condição agora aparece colado embaixo do campo de valor, dentro da coluna do valor, sem espaço entre os dois; as células da linha ficam alinhadas pelo topo
- Com o parâmetro patches_segment_filters_ui desligado, a edição do segmento volta a mostrar a tela antiga do filtro do Mautic de verdade (sem o visual do protótipo: sem selos animados, sem barra flutuante). O botão Duplicar condição continua, como botão ao lado dos botões de copiar e remover do filtro
- Na edição do segmento, a aba Filtros foi redesenhada: cada filtro vira uma linha própria (E/OU, campo, condição, valor) com os selos de mover, clonar, duplicar e remover, os títulos das colunas ficam fixos sob a barra do topo enquanto o grupo está na tela, e a barra flutuante de baixo adiciona um novo filtro. O formulário do Mautic continua escondido por baixo, guardando, conferindo e recalculando o segmento como antes
- Na edição do segmento, os botões de duplicar, clonar e remover condição saíram do topo de cada filtro: viraram selos animados ao lado direito do campo de valor, na mesma ordem. Os selos empurram o campo de valor (não ficam por cima) e, ao passar o mouse, abrem para a direita mostrando o texto
- Na edição do segmento, o botão Adicionar da barra flutuante de novo filtro espera o formulário do valor recarregar depois de trocar a condição, para o filtro não ser adicionado com o valor errado
- No formulário de segmento (novo e edição), a coluna direita (categoria, ativo/inativo, disponível para preferências e visível para outros usuários) voltou e a aba "Configurações" foi removida. A coluna só aparece na aba Detalhes; nas outras abas ela fica oculta e o formulário usa a largura toda
- Após abrir Detalhes (menu da lista ou janela) por navegação ajax, o título da aba não duplica mais o nome nem começa com "View |": fica igual ao de um F5 ("Nome | Mautic"), em segmento, campanha, email, contato, custom object e item de custom object.

## 2026-11-24
- Ao clicar em Editar na janela de detalhes da campanha, o construtor agora abre com as linhas de conexão e o botão Cancelar fecha o construtor normalmente (antes as linhas sumiam e o Cancelar ficava carregando sem parar)
- No construtor de campanhas, os círculos abaixo de cada nó (inferior, sim, não e origem) não mostram mais o "+" dentro deles: ao passar o mouse aparece, logo abaixo do círculo, o selo verde animado com o ícone de mais, que abre mostrando o texto "conectar" e, ao clicar, abre o menu de evento como o "+" abria. Clicar e arrastar o círculo para ligar a outro nó continua funcionando
- O ícone do selo de desconectar agora é um traço (menos), em vez do ícone de desfazer link
- Na página de edição da campanha, o botão que abre o construtor agora mostra o texto curto "Construtor"
- No construtor de campanhas, o botão vermelho de desconectar uma conexão agora é o selo animado do plugin: aparece ao passar o mouse sobre o círculo do nó e, ao passar o mouse sobre o selo, abre para a direita mostrando o texto "desconectar" no idioma do usuário
- Nas páginas de detalhes de Custom Object e de item de Custom Object, e nas janelas de detalhes deles, o título agora é o cabeçalho (mesmo padrão do segmento, campanha e email): o nome com o selo de status (Publicado ou Não publicado) logo depois
- Nas páginas de detalhes e de edição, criação e clonagem (campanha, segmento, contato, email, custom object e item de custom object), o cabeçalho agora tem o título com col-sm-7/md-7 e a área do botão Editar com col-sm-5/md-5. As listas de campanhas e segmentos continuam com 8/4

## 2026-11-23
- Na janela de detalhes do contato (lista de contatos), o título com os selos não fica mais colado nas abas: há 15 px de espaço entre eles
- Na página de detalhes do email, o título agora é o cabeçalho (mesmo padrão do segmento e da campanha): o nome do template de email com os selos de status, tipo (Broadcast ou Campanha) e marcas (Teste A/B, Tradução, Rascunho) logo depois, os mesmos da coluna Status da lista de emails. As etiquetas padrão do Mautic ao lado do status foram removidas, pois os selos já mostram essa informação
- Na página de detalhes do contato, o título agora é o cabeçalho (mesmo padrão do segmento e da campanha): "{enro_academic_record} - {nome e sobrenome}" (só o registro ou só o nome quando faltar um) com os selos Email, SMS e HSM logo depois do título, em vermelho quando o canal está em Não Contatar. Os selos saíram da barra de botões, e o título da aba do navegador acompanha o cabeçalho. A janela de detalhes da lista não mudou
- Na importação de papéis, as permissões de Custom Objects agora são casadas pelo nome do objeto, não pelo id: a exportação leva os nomes e a importação procura o id na instância de destino. Se o objeto não existir lá, o papel falha (também na conferência) e a mensagem diz qual objeto criar. Pacotes antigos, sem os nomes, continuam usando os ids
- Na janela de detalhes do contato (Ver), o título agora é o cabeçalho: "{enro_academic_record} - {nome e sobrenome}" (só o registro ou só o nome quando faltar um) com os selos Email, SMS e HSM logo abaixo, os mesmos da coluna Status da lista de contatos (vermelho quando o canal está em Não Contatar)
- Nas páginas de segmentos, o cabeçalho também ficou com o título mais largo (col-sm-8/md-8) e a área do botão Editar mais estreita (col-sm-4/md-4)
- Na página do segmento, o selo "Ativo" padrão do Mautic foi removido, pois o status já aparece no cabeçalho do título
- Nas páginas de campanhas, o cabeçalho ficou com o título mais largo (col-sm-8/md-8) e a área do botão Editar mais estreita (col-sm-4/md-4)
- Na página da campanha, o selo "Ativo" padrão do Mautic foi removido, pois o status já aparece no cabeçalho do título
- No Preview da campanha, as linhas não podem mais ser desconectadas nem arrastadas, e as bolinhas conectoras dos nós voltaram a aparecer (sem botão de desconectar). O editor da campanha continua igual
- Na lista de campanhas, clicar no nome da campanha agora abre a janela "Detalhes da campanha" (mesmo padrão e tamanho da janela do segmento): cabeçalho com nome e selos de status, abas Preview e Etapas, e botões Editar (só com permissão), Detalhes (abre a página) e Fechar. O menu da linha ganhou a ação Detalhes
- Na página da campanha, a aba Contatos foi removida (a aba Etapas continua mostrando os contatos de cada etapa)
- Na página da campanha, o título agora é o cabeçalho (mesmo padrão do segmento): "{prefixo} - {nome}" com os selos de status e de reentrada logo abaixo. Não há linha "Atualizado em ...", pois a campanha não tem data de montagem
- O cabeçalho do segmento (título, selos de contatos e status, linha "Atualizado em ...") agora é um único componente, igual na janela de detalhes da lista e na página do segmento: o que melhorar em um muda no outro
- Na página do segmento, o título é o próprio cabeçalho, com os selos e a linha "Atualizado em ..." logo abaixo do nome
- Corrigido: o título do segmento é "{prefixo} - {nome}" (sem prefixo repetido) na página e na janela de detalhes

## 2026-11-22
- Na janela de detalhes do segmento (clique no nome na lista), o nome do segmento aparece como título, com o selo de contatos e os selos de status abaixo e a linha "Atualizado em ..." logo depois. O selo de contatos fecha a janela e leva à lista de contatos
- A aba Contatos foi removida da página do segmento e da janela de detalhes do segmento: os contatos ficam no selo de contatos, que leva à lista
- Na página do segmento, o selo de contatos da lista (azul com contatos, cinza vazio) aparece à esquerda dos selos de status, na mesma altura, e leva aos contatos do segmento
- Na página do segmento, a linha "Atualizado em ..." da lista aparece abaixo dos botões, alinhada à direita. Ao clicar em Atualizar no menu, o selo de contatos vira "Atualizando" e a linha vira ".", como na lista, até a página recarregar

## 2026-11-19
- O nó Esperar não tem mais o campo Nome: o nome fica em uma linha só, sem repetir o título "Esperar" que o canvas já mostra (ex.: "2 dias depois de Data de nascimento"), calculado ao salvar o nó e de novo ao salvar a campanha (API, MCP e importação também). Campo de data removido: "(campo de data não encontrado)". Renomear o campo depois não renomeia o nó até o próximo save. Nós antigos: faça backup de `campaign_events` (mysqldump), rode `mautic:patches:wait:rename --dry-run` e depois sem ele

## 2026-11-18
- A janela de configurações do plugin abre em uma aba Sobre, com o ícone, o nome e uma frase sobre o plugin. A janela fica mais larga (780 px)
- Novo ícone do plugin: a cruz vermelha de hospital com traço preto sobre o disco azul do Mautic, com sombra longa, no tile de Configurações > Plugins e na lista de plugins. Desenho "Hospital" do SVG Repo (svgrepo.com). Obrigado a quem desenhou

## 2026-11-17
- Na aba Etapas, o selo do tipo da etapa não passa mais por cima dos outros ao abrir: ele empurra os vizinhos, como o selo da coluna Status das listas
- Na aba Etapas, as etapas de envio do n8n têm um selo de status (teste, produção ou pausado) à esquerda do selo do tipo: só o ícone, e ao passar o mouse abre a palavra
- Na aba Etapas, ao clicar em um selo de falha ou de espera, um título acima da tabela mostra o selo do estado (com a palavra Falhou ou Em espera) e o nome da etapa
- Na aba Etapas, o carregamento da tabela usa a barra do Mautic no topo da tela e deixa a lista antiga mais clara, no lugar do ícone girando

## 2026-11-14
- Na condição de campanha de Custom Objects, ao trocar o campo por um que tem lista de opções, os chips de Incluindo / Excluindo somem e fica só a lista, sem uma caixa solta ao lado

## 2026-11-13
- Na aba Histórico do contato, o erro de uma ação de campanha (como o passo Aguardar) aparece em um alerta vermelho, igual ao dos cartões de envio
- Na janela de detalhes do contato (clique no nome na lista), a tabela não fica mais colada nas abas
- Na aba Histórico do contato, o ícone vermelho de alerta de uma ação com erro virou um selo redondo: só o ícone, e ao passar o mouse abre a palavra Falhou
- Na aba Etapas, as condições têm um ícone de interrogação no selo do tipo, no lugar do ícone de divisão

## 2026-11-12
- O construtor da campanha e a aba Pré-visualizar têm zoom: quatro botões (menos, a porcentagem que volta a 100%, mais e ajustar tudo na tela), Ctrl + roda do mouse e os atalhos Ctrl + mais, menos e zero
- A página do contato mostra os selos de Email, SMS e HSM à esquerda do botão Editar, os mesmos da coluna Status da lista, e abrem ao passar o mouse
- As páginas do segmento e da campanha mostram os selos de status à esquerda do botão Editar: Ativo ou Inativo, e no segmento também global, filtros, não reconstruído e construção lenta; na campanha também reentrada
- Exportar e importar papéis e usuários entre instâncias do Mautic: o pacote sai cifrado, com as senhas dos usuários, e uma chave de 100 caracteres mostrada uma vez. A importação confere tudo antes de salvar e devolve os itens que não puderam entrar, com o motivo (só para administradores)
- Nas listas com barra de ferramentas, o campo de filtro fica quadrado também quando a lupa é o único botão, e o menu da engrenagem abre para a esquerda, sem sair da tela
- Um botão de sol ou lua fica ao lado esquerdo do sino de notificações: um clique abre a tela Aparência em uma janela, com as cores de destaque e os temas, e a escolha vale na hora. O botão fica escondido na própria página da conta
- Na aba Etapas, os selos têm o mesmo visual dos selos de status das listas; na lista de segmentos, a contagem de contatos usa o selo azul ou cinza translúcido
- A pré-visualização da campanha não reduz mais o texto a 80%: o texto do passo Esperar fica no tamanho normal
- A página da campanha tem uma nova aba Etapas, depois de Contatos, no lugar das abas Ações e Condições do Mautic: cada passo, de ação ou de condição, na ordem do fluxo, mostra um selo do tipo (raio roxo para ação, divisão laranja para condição) e três selos, concluídos, com falha e aguardando, cada um em % dos contatos que chegaram ao passo
- Um clique nos selos com falha ou aguardando lista os contatos daquele estado em uma tabela abaixo dos passos, com a barra de busca da lista de contatos
- Recalcular datas de um passo Esperar agora fica na aba Etapas, acima da tabela, quando ela mostra os contatos aguardando desse passo (só para quem pode editar a campanha)
- As contagens dos passos na aba Pré-visualizar não abrem mais o modal de contatos: os contatos de cada passo estão na aba Etapas
- O menu lateral fica escondido atrás de uma faixa fina com uma seta; ao passar o mouse sobre a faixa, o menu abre por cima da página e fecha quando o mouse sai

## 2026-11-11
- Na página do Email, Contagem de cliques e Contatos agora vêm primeiro e Estatísticas e Mapa ficam abaixo
- Nova aba Histórico no Email, na página e na tela de editar (a última aba): quem mexeu, quando, e cada campo com o valor antes e o valor depois
- Novo ícone do plugin: o curativo sobre o disco azul do Mautic, com sombra longa, no tile de Configurações > Plugins e na lista de plugins. Desenho "Band Aid" da coleção Hospital Set, do SVG Repo (svgrepo.com/svg/2095/band-aid), licença CC0. Obrigado a quem desenhou

## 2026-11-10
- Na lista de contatos, o ícone vermelho de Não entre em contato que o plugin do WhatsApp mostra ao lado do nome some, como os de Email e SMS. A coluna Status continua mostrando Email, SMS e HSM

## 2026-11-09
- O menu de três pontos de cada contato da lista tem a opção Preferências, que abre o mesmo modal da página do contato, para ativar ou desativar Email e SMS do contato sem sair da lista
- Ao salvar, o modal fecha e você continua na lista, com a busca e a página que estava usando, e a coluna Status mostra o novo estado

## 2026-11-06
- Os modais do contato, do segmento e dos contatos aguardando de um passo da campanha quebram a linha de um valor longo sem espaços (um código, um link) dentro da célula; antes a tabela ficava com milhares de pixels e saía do modal

## 2026-11-05
- A lista de contatos tem, na engrenagem, a opção vermelha Excluir em lote, para excluir milhares de contatos de uma vez (por exemplo, depois de uma importação errada)
- A tela mostra a tabela de contatos com a barra de busca; a barra é a busca, a mesma da lista de contatos, e o total encontrado aparece em um alerta vermelho antes de excluir
- O botão vermelho Excluir fica no fim da barra e só liga depois que a busca é contada; a busca vazia não é aceita
- A confirmação é o modal do Mautic e pede para digitar a palavra EXCLUIR (DELETE em inglês); só clicar não basta
- A exclusão roda de 200 em 200, com uma barra de progresso no lugar do formulário; no fim, um alerta verde e a notificação dizem quantos contatos foram excluídos
- Como na lista de contatos, os visitantes anônimos ficam de fora da busca, da contagem e da exclusão, a menos que a busca peça is:anonymous
- Só quem pode excluir contatos de outros usuários vê a opção

## 2026-11-04
- A lista de Campos Personalizados tem Exportar definição e Importar definição no menu de opções, para clonar os campos entre instâncias
- A exportação mostra todos os campos de contatos e de empresas, ativos e inativos, com o status de cada um, e o botão Copiar avisa com uma notificação
- A importação mostra primeiro o que seria criado, ativado e inativado, sem salvar nada; depois de Confirmar, cria os campos que faltam e ativa ou inativa os que já existem
- Um campo que já existe mantém o rótulo e o tipo, e um campo identificador único (como o email) nunca é inativado; os segmentos que usam um campo inativado aparecem na conferência
- As telas de exportar e importar têm o botão Voltar
- A lista de Campos Personalizados tem a coluna Status, como segmentos e campanhas: ícone play verde ou stop vermelho, e Ativar / Desativar é o primeiro item do menu da linha; o campo email, que o Mautic não deixa inativar, fica com o ícone cinza e sem o item

## 2026-10-29
- A faixa de espera do node (no construtor e na aba Pré-visualizar) mostra, abaixo de "Esperar 3 dias", o horário e os dias programados: "Entre 10h e 19h", "Às 9h30m" e "Seg, Qua, Qui"; não precisa mais abrir o node para saber quando ele dispara
- A data de uma espera até uma data aparece no idioma e no fuso horário do usuário, em vez do inglês e do UTC do core
- O texto da espera começa com maiúscula ("Esperar 3 dias", "Esperar até ...") e o ícone da espera é uma ampulheta

## 2026-10-28
- A coluna Status das listas de segmentos, campanhas, usuários e emails mostra o status como um ícone (play verde, stop vermelho) que abre ao passar o mouse; Ativar e Desativar é o primeiro item do menu da linha
- O badge de status abre dentro da coluna, sem empurrar nem cobrir as outras, e os nomes não quebram de linha
- Campanhas que deixam o contato entrar de novo têm o selo azul Reingresso ao lado do status
- Os ícones do nome do segmento viram selos na coluna Status: Global (um globo), Filtros e os avisos vermelhos de segmento sem atualizar e de montagem lenta, com o número
- A lista de contatos tem a coluna Status com Email, SMS e HSM: verde quando o contato pode receber e vermelho quando está em Não Contatar do canal
- A lista de emails mostra o tipo (Campanha ou Broadcast) e os selos de Teste A/B, Tradução e Rascunho na coluna Status, cada um com a sua cor
- A notificação que aparece na tela (toast) fica escura e legível nos temas Escuro e Solarized Escuro
- Novo histórico de mudanças por dia (este arquivo), em uma aba própria do modal do plugin em Configurações > Plugins
- O plugin ganhou o tile "Mautic Patches" em Configurações > Plugins, já ligado e com o ícone do curativo (versão 0.6.0)

## 2026-10-27
- O item Atualizar de campanhas e segmentos aparece e some conforme o status muda, sem recarregar a página

## 2026-10-26
- Os botões de qualquer modal de confirmação ficam no rodapé
- O botão de adicionar das listas de valores do core fica abaixo da lista

## 2026-10-25
- Os tooltips dos botões dos nós da campanha são removidos só quando os botões entram na página

## 2026-10-24
- Contagens de cada nó da campanha com mais espaço; os tooltips dos botões do nó foram removidos
- Os status das listas de segmentos, campanhas, usuários e emails compartilham a mesma base, com mais testes

## 2026-10-23
- Status de Email como selo, com Ativar/Desativar no menu da linha
- Descrição escondida sob o nome nas listas de segmentos e campanhas
- Lista de segmentos: contagem de contatos em selo cinza/azul e linha "Atualizado em" maior
- Selo de status com fonte de 14px, medido de novo quando a fonte carrega
- Selos de status das listas do Mautic como .patches-badge, gêmeo do selo do n8n
- Os selos de template HSM e SMS passam a ser do plugin n8n-dispatch
- Correção: o tile do plugin acompanha o interruptor Ativo logo após salvar (bug do core)

## 2026-10-22
- Campanha, aba Preview: a ampulheta de um nó abre os contatos que aguardam nele, e o check abre os que concluíram, em modal largo e com busca
- Busca na lista de contatos de todas as tabelas do plugin, no mesmo lugar
- O modal de detalhes do segmento e os modais dos nós têm a mesma largura
- Filtros de data do segmento: mantêm as palavras relativas do core, trocam as em inglês e limpam o resto
- Nova ação de campanha Wait: segura o contato até uma data contada a partir de um campo de data
- Wait: "Recalcular datas" (simulação, aplicar e um comando), ícone de pausa e agendamento também após uma decisão
- Páginas de detalhe: botão "Mais >" mostra e esconde a coluna da direita
- Botões Detalhes do segmento e do contato usam o ícone "i"
- Lista de usuários: selo Ativo/Inativo e Desativar/Ativar no menu da linha

## 2026-10-21
- Formatação de campos de data e hora enquanto se digita
- Campanha, builder: cursor de mira sobre os círculos de conexão, botão de desconectar sobre o círculo com ícone de elo quebrado, linhas e círculos mais escuros no tema claro e arrastar o canvas com o botão esquerdo em um espaço vazio
- Ícone de carregamento, e não o do interruptor girando, enquanto um interruptor de lista trabalha
- Status de segmentos e campanhas como selo informativo, com Ativar/Desativar no menu da linha
- Título da página do segmento como PREFIXO - Nome
- Texto do botão voltar em pt_BR corrigido (Voltar ao %alvo%) e outros textos com marcadores errados
- Notificações fixas na tela e mais duradouras
- Lista de segmentos: o nome sem o alias
- Texto preto no hover vermelho do item Excluir dos menus, nos temas escuros

## 2026-10-20
- Chips de incluindo/excluindo na condição de campanha de Custom Objects
- Nova condição de campanha "Campos de contato": vários critérios em campos de contato e empresa
- Builder: botão de lixeira em cada linha para desconectar, e círculos dos nós acima do nó (70% para fora)
- O nó da condição de campos de contato no canvas diz o que é

## 2026-10-19
- Novo botão Atualizar para campanhas, como o dos segmentos
- O nome do segmento na lista abre um modal de detalhes, com botões no rodapé no visual do Mautic
- Modal de erro de validação do builder de email no visual do Mautic, com os erros em lista
- Modal de detalhes do contato: Editar, Detalhes e Fechar no rodapé
- Temas escuros: pontinhos das ações em massa do cabeçalho da lista legíveis

## 2026-10-16
- Correção: balão de espera duplicado no builder após editar um evento
- Builder e aba Preview: a espera aparece como uma faixa sobre o nó
- Canvas da campanha: arrastar com o botão do meio do mouse
- Faixa de espera: o caminho "não" de uma condição diz "esperar", não "entre"
- Formulário do segmento: botão "Duplicar condição" em cada filtro
- Temas escuros: os detalhes de uma linha expandida da Auditoria eram um bloco branco

## 2026-10-15
- Builder: o modal do evento (ações, condições, decisões) tem a largura do modal de detalhes do contato
- Formulário do segmento: os filtros primeiro e o seletor que adiciona um por último
- Modal do contato: sem segundo espaçamento ao redor da tabela de detalhes

## 2026-10-14
- Chips: botão de copiar, um valor por linha
- Campanha: Prefixo obrigatório (caixa de configuração, seleção no formulário, chave na API, coluna ordenável na lista)
- Origem de contatos da campanha: segmentos chamados PREFIXO - Nome no seletor, no nó do canvas, no filtro da lista, na aba Preview e no título da página

## 2026-10-13
- O nome público do segmento é sempre "PREFIXO - Nome"
- Segmento: "em" / "não em" em campos de texto de contato e empresa, com componente de chips
- Aba Filtros do segmento: valores incluídos e excluídos como selos
- Lista de contatos: ícone girando no botão do modo ao vivo enquanto ele está ligado

## 2026-10-12
- O nome do segmento exige o prefixo (campo dividido e validação no formulário e na API)
- O prefixo do segmento é escolhido de uma lista cadastrada em Configurações > Configurações de segmentos
- O prefixo é uma coluna própria, ordenável no servidor
- O alias do segmento, quando não digitado, é o prefixo e o nome em minúsculas, só letras e números

## 2026-10-10
- Abas de contatos do segmento e da campanha com a tabela da lista de contatos
- Página do segmento: o gráfico de estatísticas fica abaixo dos contatos e o filtro de contatos abaixo do gráfico
- Página do segmento: aba Filtros, a primeira e aberta por padrão, com os filtros que o segmento aplica

## 2026-10-09
- Lista de contatos: a opção Ver e o nome do contato abrem a tabela de detalhes em um modal, e Detalhes abre em nova aba
- Temas escuros: fundo legível nas linhas marcadas como novas

## 2026-10-07
- Página do contato: o bloco Detalhes abre por padrão e um botão esconde ou mostra a coluna da direita (sempre começa escondida)
- Atualizar do segmento: o botão clicado fica travado, com um carregando, até a atualização terminar (rota de status e consulta periódica), com "Atualizando..." na linha "Atualizado em"
- Monitor de desempenho: tempo da API (Server-Timing e log do dia), tela Desempenho, relatório e comandos de diagnóstico
- Tela Desempenho: "Executar diagnóstico" trava o botão e atualiza a tela com as verificações
- O log de desempenho guarda os nomes dos parâmetros da consulta e o tamanho da resposta

## 2026-10-03
- Linhas de tabela mais escuras no tema claro

## 2026-10-02
- Linhas de tabela listradas brancas corrigidas nos temas escuros
- Nova API POST /api/segments/{id}/rebuild: recalcula um segmento agora, em segundo plano
- Item Atualizar no menu da linha da lista de segmentos e no menu da página do segmento, com mensagem curta "O segmento está sendo atualizado"
- Lista de segmentos: mostra quando cada segmento foi atualizado, na língua do usuário
- Temas escuros: hover de Salvar e Fechar / Cancelar sem texto branco sobre branco; colunas brancas seguem o tema
- Os botões dos modais dividem toda a largura do rodapé
- Tema claro: cinza claro no lugar do branco puro e camadas e superfícies mais escuras
- Ícone próprio do plugin no lugar do genérico do Mautic
- Página da campanha: o Preview da jornada vem antes do bloco de estatísticas

## 2026-09-25
- Criação do Mautic Patches: correção de um bug do overlay de "Jump to Event"
- README com o propósito do repositório e suas correções
