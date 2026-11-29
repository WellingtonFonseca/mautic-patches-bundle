---
id: aparencia-e-temas
titulo: Aparência e temas
grupo: Uso
---

## 10. Botão e janela Aparência {#aparencia}

- Um botão de **sol / lua** fica à esquerda do sino de notificações, em qualquer página.
- Ele abre a janela **Aparência**, com as cores de destaque e os cartões de tema.
- A escolha vale **na hora**.
- Ela fica guardada **no navegador**: nada é salvo no servidor, e cada navegador tem a sua.
- O ícone é uma lua nos temas claros e um sol nos escuros.
- Na página da conta, onde a aba Aparência já existe, o botão fica escondido.
- Se o Mautic ganhar um tema novo, a lista da janela precisa ser atualizada à mão no plugin.

## 11. Correções dos temas escuro e claro {#temas}

- **Escuro e Solarized Dark:**
  - linhas zebradas das tabelas deixam de ficar quase brancas;
  - linhas marcadas como novas (por exemplo, contatos que chegaram depois do carregamento da lista) ganham um tom âmbar escuro;
  - tabelas dentro de tabelas, como os detalhes de uma linha de Auditoria do contato, deixam de ter fundo branco;
  - colunas que eram quase todas brancas (como as telas do Custom Objects) seguem o tema;
  - o botão **Salvar e fechar** e o **Cancelar** não ficam brancos com texto branco ao passar o mouse.
- **Claro:**
  - o fundo da página passa a um cinza claro (#f2f2f2), no lugar do branco puro;
  - as linhas entre as linhas das tabelas continuam visíveis ao passar o mouse;
  - as linhas e os círculos cinza do construtor de campanhas ficam mais fortes.
- Os temas Solarized Light e Freire não mudam.

:::aviso
O texto amarelo que alguns usuários veem no modo escuro **ainda não foi corrigido**.
:::

## 12. Botões, janelas e menus {#botoes-janelas}

- Ao passar o mouse, **Excluir** no menu da linha fica com texto preto sobre o vermelho nos temas escuros.
- Os três pontos do cabeçalho das listas (ações em lote) ficam legíveis nos temas escuros.
- Na janela de confirmação (excluir, desativar campanha, cancelar evento agendado), os botões ficam no rodapé:
  - a ação vem primeiro, **Cancelar** por último;
  - cada botão tem um ícone no fim.
- Em formulários dentro de janelas, **Salvar**, **Salvar e fechar** e **Fechar** dividem o rodapé em partes iguais.
- Cada rodapé tem um único botão principal. Os demais aparecem como secundário ou transparente.
- Janelas com tabela, como detalhes do contato, do segmento e do evento da campanha, têm 1100 px de largura (até 95% da tela).
- Textos longos numa tabela de janela quebram a linha e não alargam a tabela.
- A dica (tooltip) de um botão aparece só ao passar o mouse. Depois de clicar, ela não fica tampando a linha de cima.

## 13. Notificações {#notificacoes}

- A notificação fica fixa no canto da **tela**, mesmo numa lista longa rolada.
- O tempo na tela depende do tipo:

| Tipo | Tempo |
|---|---|
| Aviso comum | 10 s |
| Alerta | 15 s |
| Erro | 20 s |

- O mouse em cima segura a notificação. Ela some 4 s depois que o mouse sai.
- O botão de fechar fecha na hora.
- Nos temas escuros, a notificação ganha fundo escuro e texto legível, com links de alerta e de erro que dá para ler.

## 14. Formulários e outros ajustes {#outros}

- **Campos de data e hora** se formatam enquanto você digita:
  - `1430` vira `14:30`;
  - `202610211430` vira `2026-10-21 14:30`;
  - só entram números, dentro dos limites (hora 00-23, minuto 00-59, mês 01-12, dia 01-31);
  - uma hora incompleta é completada ao sair do campo (`9` vira `09:00`).
- Nos filtros de data do segmento, valores relativos (como os que começam com letra ou sinal) são conferidos ao sair do campo.
- **Tradução:** o plugin corrige textos do pacote pt_BR que apareciam errados. Por exemplo, o botão de voltar mostrava um marcador no lugar do nome da tela.
- **Listas de valores** (opções de campo, campos de formulário, parâmetros): o botão de adicionar fica **embaixo** da lista, onde o novo valor aparece.
- **Construtor de email:** a janela de erros de validação mostra uma lista, uma mensagem por item, e o botão **Fechar**. Cada mensagem diz em que aba corrigir.
- **Menu lateral:** vira uma faixa fina de 15 px com uma seta. Passar o mouse sobre ela abre o menu inteiro **por cima** da página, sem empurrá-la.
  - O foco do teclado dentro do menu também abre.
  - Só vale em telas de 768 px ou mais. Em telas menores vale o botão do próprio Mautic.
- **Ícone do plugin:** cruz vermelha sobre o círculo azul do Mautic, em Configurações > Plugins.
