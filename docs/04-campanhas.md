---
id: campanhas
titulo: Campanhas
grupo: Uso
---

## 15. Arrastar o canvas {#arrastar}

- No construtor e na prévia da campanha, o canvas se arrasta como uma "mão".
- Segure o botão do meio em qualquer ponto, inclusive sobre um passo.
- Ou segure o botão esquerdo em um espaço vazio.
- O cursor vira mão aberta e, durante o arraste, mão fechada.
- Passos, círculos, linhas, botões e campos continuam respondendo ao clique normal.
- Um arraste com o esquerdo não dispara o clique que viria depois.
- A sobreposição "Locate" do Jump to Event destaca o nó de destino acima da tela escura. Clicar na tela escura não a fecha: use o botão vermelho "Fechar", fixo no centro, embaixo.

## 16. Botões de conectar e desconectar {#conectar}

- No construtor, passe o mouse sobre o círculo acima de um passo: aparece um selo vermelho para **desconectar**.
- Ao passar o mouse sobre o selo, ele abre e mostra o texto "desconectar".
- O clique remove só a linha daquele círculo. As linhas em si não têm botão.
- Os pontos abaixo do passo (sim, não, fonte) ganham um selo verde para **conectar**, logo abaixo do ponto.
- Clicar no selo verde abre o menu de eventos. Arrastar a partir do ponto continua criando a linha.
- O selo verde não aparece com o painel do evento aberto.
- Os círculos ficam um pouco para fora do passo e acima dele, e o cursor vira cruz ao mirar.
- Na aba Prévia não há botões: as linhas não se soltam e os círculos aparecem, só para leitura.
- Os botões de editar do construtor usam o texto curto "builder".

## 17. Ordem da página da campanha {#ordem}

- Na página da campanha, a prévia da jornada (abas Ações e Contatos) vem antes do bloco de estatísticas e mapa.
- O cabeçalho da página ganha colunas mais largas para o título nas listas e nas telas de detalhe e edição.
- Vale para campanha, segmento, contato, email e Custom Object.

## 18. Detalhes e modal de evento {#modais}

- Na lista de campanhas, o clique abre os detalhes da campanha em um modal, com a prévia da jornada e a aba Etapas.
- Os botões Editar e Detalhes do modal só agem depois que ele fecha.
- O modal onde você configura uma ação, condição ou decisão no construtor é largo: 1100px, no máximo 95% da tela.

## 19. Tempo de espera no passo {#tempo}

- O tempo de espera de um evento aparece como uma faixa no topo do passo, com um ícone de ampulheta.
- Vale no construtor e na aba Prévia.
- O balão antigo de espera, que ficava parado ao mover o passo, não existe mais.
- No caminho "não" de uma condição, o texto é "esperar 1 dia" (e não "entre 1 dia"), pois a condição é avaliada na hora.
- As linhas de horário e a data da espera estão em [Espera e condição](#horarios).

## 20. Contagens e botões do passo {#contagens}

- Na Prévia, as contagens de cada passo (feitos e em espera) ficam no canto direito, com folga do texto.
- As contagens não abrem nada. Os contatos de um passo ficam na aba **Etapas**.
- Os botões Clonar, Editar e Remover do passo não têm mais dica de tela.
- Antes, a dica podia ficar presa sobre o canvas depois de clonar, editar ou remover.
- As outras dicas, como as das contagens, continuam.

## 21. A aba Etapas {#etapas}

- A página da campanha ganha a aba **Etapas**, depois de Contatos.
- Ela substitui as abas Ações e Condições, que ficam escondidas.
- Cada ação ou condição é uma linha, na ordem do fluxo (caminho "sim" antes do "não").
- Cada linha mostra, da esquerda para a direita:
  - o status do disparo (Teste, Produção ou Pausado), só nos passos de disparo N8N;
  - o tipo: raio roxo para Ação, interrogação laranja para Condição;
  - três selos: concluídos (verde), falhas (vermelho) e em espera (azul);
  - o nome do passo.
- Os selos mostram a % dos contatos que chegaram ao passo; as três somam cerca de 100%.
- Passe o mouse nos ícones para ver a palavra.
- Clique em **Falhou** ou **Em espera** para listar os contatos daquele estado numa tabela abaixo das linhas.
- Um contato aparece uma vez na lista, mesmo com vários registros.
- Todo contato que ainda não rodou (espera, data ou janela de horário) conta como "em espera".

:::aviso
O selo de concluídos também conta contatos que seguiram o outro caminho de uma condição. Use-o só como referência.
:::

- A contagem de falhas ignora o intervalo de datas da página; as demais seguem o intervalo.
- Sem permissão de edição, a caixa **Recalcular datas** não aparece (veja [Espera e condição](#recalcular)).
