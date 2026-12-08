---
id: espera
titulo: Espera e condição
grupo: Uso
---

## 22. Ação Esperar (data relativa) {#esperar}

- Nova ação **Esperar** (`patches.wait_relative`): segura o contato até uma data contada a partir de um campo de data.
- O campo pode ser do contato ou de um item de Custom Object. Exemplo: "12 dias depois de disciplina.inicio".
- Todos com a mesma data saem juntos, não importa quando entraram na campanha.
- As esperas do núcleo contam a partir do momento em que o contato chega ao passo. Quem entrou 4 dias atrasado saía 4 dias atrasado.
- A ação não envia nada. Os passos seguintes rodam quando a data chega.
- No formulário você escolhe:
  - o campo de data (agrupado: contato e depois cada Custom Object);
  - **antes**, **na data** ou **depois** do campo;
  - a quantidade (maior que zero; não aceita negativo);
  - a unidade: minutos, horas, dias, semanas, meses ou anos.
- Com **na data**, o contato espera até a própria data do campo: quantidade e unidade somem. Exemplo: um disparo "8 dias antes" e outro "na data".
- No canvas, o passo tem o ícone de pausa.

## 23. Como a data é calculada {#datas}

- Campo de **data e hora**: vale o instante exato.
- Campo de **data**: vale o dia, a partir da meia-noite do fuso do sistema.
- Sem data no contato, ou data já passada: o contato sai na hora, na próxima execução da campanha.
- Com vários itens de Custom Object, vale o de data **mais recente**.
- Com o plugin Custom Objects, só entram os itens que os segmentos de origem da campanha selecionam para o contato.
- Se há condição nos segmentos e nenhum item serve, o contato não tem data e sai agora.
- Meses e anos somam como no núcleo: 1 mês depois de 31 de janeiro cai em 3 de março.

:::aviso
A data é calculada quando o contato chega ao passo. Mudar a regra ou a data de início não altera quem já está esperando. Use **Recalcular datas**.
:::

## 24. Recalcular datas {#recalcular}

- Na aba **Etapas**, clique no selo de **Em espera** de um passo Esperar (data relativa).
- Aparece a caixa **Recalcular datas** acima da tabela, só para quem pode editar a campanha.
- **Recalcular** mostra uma simulação, sem gravar nada. Cada contato aparece como mudou, sai agora ou não mudou.
- Depois só restam **Aplicar** e **Cancelar**.
- **Aplicar** grava as novas datas e recarrega a tabela.
- Durante o cálculo a linha mostra "Recalculando...".
- A caixa some ao trocar para a lista de falhas ou outro passo.
- Se a página estava aberta durante uma atualização do plugin, recarregue-a.
- Por comando: `mautic:patches:wait:recalculate --event-id=N`, com `--dry-run` e `--list`.

## 25. Linhas de horário no passo {#horarios}

- A faixa de espera do passo (construtor e Prévia) mostra o texto da espera e, abaixo, uma linha por regra de horário.
- As linhas, nesta ordem:
  - hora fixa: "Às 9h30m";
  - janela de horas: "Entre 10h e 16h20m";
  - dias da semana: "Seg, Qua, Qui".
- A janela só aparece com as duas pontas preenchidas.
- Os dias começam pela segunda. Três ou mais seguidos viram faixa ("Seg–Sex").
- Nenhum dia, ou os sete, não gera linha.
- Esperas "até uma data" não têm essas linhas.
- Ao editar o evento no construtor, as linhas já atualizam logo após salvar o modal.
- Em português, o texto começa com maiúscula: "Esperar 3 dias", "Esperar até ...".

## 26. Data da espera no seu idioma {#data}

- O texto "esperar até ..." usa o idioma e o fuso horário do seu perfil.
- Sem fuso no perfil, vale o do sistema. Sem nenhum dos dois, a data termina em UTC ("às 17:00 UTC").
- Para corrigir, defina o fuso no perfil ou em Configurações > Sistema.
- O núcleo escrevia só em inglês e no fuso do sistema.
- Se o navegador não aceitar o idioma ou o fuso, o texto original do núcleo permanece.

## 27. Condição Campos de contato {#campos-contato}

- Nova condição **Campos de contato** (`lead.field_values`), ao lado da condição de campo do núcleo, que continua igual.
- Vários critérios na mesma condição: **todos** precisam ser verdadeiros.
- Cada critério tem campo (do contato ou da empresa), operador e valor.
- O campo é escolhido em dois grupos: Contato e Empresa.
- Os operadores são os do filtro de segmento, incluindo "está em" e "não está em".
- O valor muda conforme o campo: texto, lista, lista múltipla, calendário ou nenhum (vazio / não vazio).
- Em campo de data ou data e hora, o valor tem o seletor **Tipo** dos filtros de segmento: Data fixa, Relativo (hoje, ontem, esta semana, este mês...), Período e Aniversário.
- Em "está em" com texto, o valor vira "chips" separados por `|`.
- Os critérios se comportam como em um segmento:
  - "vazio" em número também vale para 0;
  - "não está em" numa empresa exclui quem **tem** uma das empresas da lista.
- Campo que não existe mais torna a condição falsa.
- Uma condição logo após a fonte de contatos nunca roda, como qualquer condição. Coloque uma ação antes.
- O nó da condição no canvas (editor e visualização) lista os critérios abaixo do nome, também para quem não pode editar.

## 26. Ação Quando (data do calendário) {#quando}

- Nova ação **Quando** (`patches.wait_calendar`): segura o contato até a próxima data do calendário que bate com a regra.
- A conta começa na chegada do contato ao passo. Se o dia da chegada já bate com a regra, o contato sai na hora.
- A regra pode ser:
  - **Dia do mês** (de 1 a 31): "Todo dia 10";
  - **Dias da semana**: uma ou mais, ou "Dias úteis" (segunda a sexta): "Toda semana: Seg, Sex".
- Não há janela de horário: o horário de saída é o dos disparos que vêm depois (email, SMS, HSM).
- A ação não envia nada. Os passos seguintes rodam quando a data chega.
- O nome do passo vem da regra e não é renomeado.

:::aviso
Mês sem o dia escolhido (29, 30 ou 31) usa o último dia do mês. O dia 31 vira 30 de abril e 28 de fevereiro (ou 29).
:::

:::aviso
A data usa o fuso do sistema, não o de cada contato.
:::

:::aviso
Mudar a regra não reagenda quem já está esperando. Use **Recalcular datas** na aba **Etapas**: vale para o Quando e para o Esperar, e a nova data conta a partir da chegada do contato. O mesmo aviso aparece no formulário do Esperar.
:::
