---
id: segmentos
titulo: Segmentos e prefixo
grupo: Uso
---

## 28. Botão Atualizar {#atualizar}

- Segmentos e campanhas ganham o botão **Atualizar**, no menu de três pontos da lista e no menu da página.
- Ele recalcula o segmento (ou a campanha) na hora, sem esperar o cron.
- Aparece só para quem pode editar e só com o item publicado. Ativar ou desativar na lista mostra ou esconde o botão sem recarregar.
- Depois do clique, o botão daquele item fica travado e a linha mostra "Atualizando..." com um indicador girando.
- Os outros itens continuam livres.
- Ao terminar, a lista (ou a página) recarrega sozinha. A trava solta em no máximo 2 minutos.
- Recarregar a página também solta o botão.
- Um segundo clique na campanha em andamento avisa "já está sendo atualizada".
- Na página do segmento, o selo de contatos e a linha de data também trocam para "Atualizando".
- Na lista de segmentos, sob o nome, aparece "Atualizado em ..." (ou "Ainda não atualizado").
- A data usa o seu idioma e o seu fuso, por exemplo "2 de outubro de 2026 às 02:42".
- A campanha não tem essa linha, porque não guarda data de atualização.

## 29. Atualizar pela API {#api}

- Para integrações: `POST /api/segments/{id}/rebuild`, com a mesma autenticação das outras rotas `/api`, sem corpo.
- Responde `202` assim que a atualização começa. Não espera o fim.
- Erros: `404` segmento inexistente, `403` sem permissão de edição, `409` segmento não publicado, `500` falha ao iniciar, `401` sem autenticação.
- Para acompanhar, consulte `GET /api/segments/{id}` e observe a data da última construção ou o total de contatos.
- Se o mesmo segmento já está sendo recalculado, a segunda execução sai sem fazer nada.

## 30. Página e detalhes do segmento {#pagina}

- O título da página e da aba do navegador mostram `PREFIXO - Nome`.
- O gráfico "Contatos ao longo do tempo" vai para o fim da página.
- A primeira aba é **Detalhes**, aberta ao entrar. Ao lado ficam as configurações do segmento, só para leitura.
- A aba **Filtros** mostra os filtros do segmento numa tabela só de leitura: ligação (e / ou), campo, operador e valor.
- Valores de "está em" e "não está em" aparecem como selos cinza.
- Na lista, clicar no nome abre um modal de detalhes, com abas Detalhes, Filtros e Compartilhamento em campanhas.
- No modal, o selo de contatos abre a lista de contatos.
- Ctrl, Cmd, Shift ou botão do meio abrem a página normal.
- O menu de três pontos ganha **Detalhes**.
- Na campanha, o cabeçalho mostra o mesmo conjunto de selos (status e reentrada), sem a linha "Atualizado".

## 31. Editor de filtros {#filtros}

- Na edição do segmento, a aba **Filtros** tem um editor próprio. Cada linha tem E/OU, campo, condição, valor e os selos **Mover**, **Clonar**, **Duplicar** e **Remover**.
- **Duplicar** copia o filtro logo abaixo, com campo, operador, valor e ligação iguais.
- Uma barra flutuante adiciona filtros. Ao escolher o campo, o filtro só entra quando você clica em **Adicionar**.
- Os filtros ficam no alto e o seletor para adicionar fica por último.
- Em filtros de data, o **Tipo** pode ser: Data fixa, Relativo, Período ou Aniversário.
- Aniversário aceita folga em dias.
- Se o editor falhar ao desenhar, a tela original do Mautic volta sozinha.
- O editor pode ser desligado no parâmetro `patches_segment_filters_ui` (padrão ligado).

## 32. Está em / Não está em em campos de texto {#chips}

- Campos de texto, email, telefone, URL e área de texto ganham os operadores **está em** e **não está em**.
- Vale para contato e empresa, e para campos de Custom Object (com o plugin Custom Objects).
- Vários valores num único critério, em vez de um critério por valor.
- Os valores viram "chips":
  - Enter adiciona o texto digitado;
  - colar separa por quebra de linha, tab ou `|`;
  - `x` ou Backspace remove.
- Um botão de copiar ao lado copia os valores, um por linha.
- Ao digitar, aparecem sugestões dos valores já existentes (até 50), para quem pode ver contatos.
- Vírgula e ponto e vírgula não separam valores. Um valor com `|` não pode ser um valor único.

## 33. Prefixo {#prefixo}

- Todo segmento e toda campanha exige um **Prefixo** (uma unidade de negócio, por exemplo).
- Cadastre os prefixos antes de criar itens:
  - segmentos: Configurações > Configurações de Segmento > Prefixos;
  - campanhas: Configurações > Configurações de Campanha > Prefixos.
- Um por linha. Não pode ter espaço nem `|`, nem repetir.
- Com a lista vazia, nenhum segmento ou campanha pode ser criado.
- No formulário, o campo Prefixo aparece antes do Nome.
- A lista ganha uma coluna Prefixo, ordenável (seta para cima = A a Z).
- O nome público do segmento é sempre `prefixo - nome`, a cada salvamento. Segmentos antigos mantêm o nome público até serem salvos de novo.
- Se o alias do segmento ficar vazio, ele é feito de prefixo + nome, em minúsculas, só com a-z e 0-9.
- Na campanha, o nome salvo não muda, mas títulos, lista, fonte de contatos e a aba Prévia mostram `PREFIXO - Nome`.
- Segmentos e campanhas já existentes ficam sem prefixo. O formulário pede um na próxima edição.
- Na API, envie `prefix`: ausente ou não cadastrado dá `400`. Num PATCH sem `prefix`, o atual é mantido.

:::aviso
Integrações que criam segmentos ou campanhas pela API (n8n, scripts) precisam enviar `prefix`.
:::
