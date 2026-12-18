---
id: contatos-emails
titulo: Contatos e emails
grupo: Uso
---

## 34. Páginas de detalhe {#detalhe}

- Na página do contato, o bloco **Detalhes** já abre aberto. Se você fechar, ele não reabre sozinho.
- Em toda página de detalhe há o botão **Mais >** no alto da coluna principal.
- Ele mostra ou oculta a coluna lateral, que **sempre começa oculta**. A escolha nunca é lembrada.
- Com a coluna oculta, a coluna principal ocupa a largura toda.
- Nos formulários de edição, o botão não existe (a coluna lateral tem configurações).
- Nos formulários de segmento, a coluna lateral só aparece na aba Detalhes.
- O cabeçalho das páginas de detalhe dá mais espaço ao título.

## 35. Detalhes do contato na lista {#modal-contato}

- Na lista de contatos, clicar no **nome** abre um modal com a tabela de Detalhes da página do contato.
- O título mostra "registro acadêmico - Nome" (ou só um dos dois, se faltar), com os selos Email, SMS e HSM.
- O selo do canal fica vermelho quando o contato pediu para não ser contatado (Do Not Contact).
- O rodapé tem **Editar** (só com permissão), **Detalhes** (a página do contato) e **Fechar**.
- Ctrl, Cmd ou Shift no nome, e a opção **Detalhes** do menu de três pontos, abrem a página do contato em nova aba.
- O modal existe só na lista de contatos em si. Em segmentos e campanhas, o nome abre a página em nova aba.
- Valores longos sem espaço quebram dentro da célula e não esticam a tabela.
- Quem não pode ver o contato recebe erro de acesso.

## 36. Tabelas de contatos {#tabelas}

- A aba de contatos do segmento mostra uma **tabela**, e não mais cartões.
- As colunas são as de Configurações > Configurações de Contato, incluindo campos personalizados.
- Os cabeçalhos ordenam. A primeira célula (caixa e menu) fica oculta.
- Há uma barra de busca sobre a tabela:
  - a busca digitada mantém o texto e o foco;
  - texto livre cobre nome, email, empresa, cidade, estado, CEP e país;
  - comandos como `email:x` também funcionam.
- A busca sempre começa vazia, mesmo que você tenha filtrado na visita anterior.
- A página da campanha não tem aba Contatos: use a aba **Etapas**.
- No modal de detalhes do segmento, a tabela de contatos é um pouco mais larga.
- Empresas não foram alteradas: a tabela delas tem colunas fixas.

## 37. Preferências no menu da linha {#preferencias}

- O menu de três pontos de cada contato ganha **Preferências**.
- Abre o modal do Mautic: canais Email e SMS ligados ou desligados, frequência e canal preferido.
- Canal desmarcado vira registro de Do Not Contact (motivo manual).
- Os canais aparecem numa tabela (Alterar, Preferido, Ativo, Canais, Frequência), no mesmo tamanho do modal de detalhes do segmento.
- Ao salvar, você continua na lista, na mesma página e com a mesma busca.
- Salvar pela página do contato funciona como antes.
- Só aparece para quem pode editar o contato.
- A opção existe só na lista de contatos, não nas tabelas de segmento ou campanha.
- No cabeçalho da lista, **Alterar Preferências** (em lote) usa a mesma tabela: só os canais com **Alterar** marcado são mudados; os demais ficam como estão. Em um contato só, Alterar vem marcado e travado.

## 38. Excluir em lote {#excluir-lote}

- Para limpar importações erradas. Na engrenagem da lista de contatos, o item vermelho **Excluir em lote** abre a página.
- Exige a permissão de excluir contatos de outros (`lead:leads:deleteother`).
- A página tem duas abas:
  - **Filtros**: monte os filtros como no segmento (campo, condição e valor).
  - **Contatos**: a tabela de quem será excluído. Ao abrir, um aviso vermelho mostra o total dos filtros.
- Sem nenhum filtro, nada é contado nem excluído.
- A busca da tabela só reduz o que aparece. O total e a exclusão seguem sempre os filtros.
- Visitantes anônimos ficam fora, como na lista.
- Ao clicar em **Excluir**, uma confirmação pede para digitar a palavra do idioma (EXCLUIR ou DELETE). Enter confirma.
- A exclusão roda em lotes (de 200 em 200). Uma barra mostra "N de M excluídos".
- No fim, volta a aba Filtros e um aviso verde mostra o resultado.
- Se um lote falhar, um aviso vermelho diz quantos foram excluídos antes. Confira os filtros e repita.

:::aviso
A exclusão não tem volta. Confira o total do aviso vermelho antes de confirmar.
:::

## 39. Falhas no histórico do contato {#falhas}

- No Histórico do contato, uma ação de campanha com erro tem um selo vermelho redondo. Passe o mouse para ver "Falhou".
- Ao expandir a linha, o texto do erro aparece num alerta vermelho, e não mais como texto solto.
- Vale para as ações de campanha do núcleo e as do N8N.
- Linhas de SMS mantêm o erro vermelho antigo.

## 40. Página do email {#email}

- Na página do email, as abas Contagem de cliques e Contatos vêm primeiro. O bloco Estatísticas e Mapa vai para depois.
- O cabeçalho é o mesmo de segmentos e campanhas: nome, status e selos (tipo, teste A/B, tradução, rascunho), como na lista.
- Nova aba **Histórico**, a última, na página e na edição de um email já salvo.
- Ela mostra o log de auditoria em tabela: Data, Usuário, Ação, Campo, Antes e Depois.
- Valores são cortados em 300 caracteres.
- A aba mostra os campos como o Mautic os grava, com nomes técnicos e sem filtrar ruído.
- A data do Histórico segue o formato em inglês do Mautic.
- A ordem é por data ao segundo: uma edição no mesmo segundo da criação pode aparecer primeiro.
- Email novo ainda não salvo não tem a aba.

- Na edição do email (novo ou salvo), o painel da direita fica oculto e só aparece na aba **Avançado**. Nas outras abas o formulário ocupa a largura toda.
- Se o salvamento volta com erro dentro desse painel, a aba Avançado abre sozinha.
