---
id: listas-e-status
titulo: Listas e status
grupo: Uso
---

## 4. Ativar e desativar nas listas {#ativar}

- Nas listas de **segmentos, campanhas, usuários e emails**, o menu de três pontos da linha ganha **Ativar / Desativar** como primeiro item.
- Só aparece para quem pode editar o item.
- O selo muda na hora e gira enquanto o Mautic trabalha.
- Ao desativar uma campanha, o Mautic pergunta antes: isso para os contatos e os eventos agendados. Ativar não pergunta.
- Um segmento usado por qualquer campanha (mesmo parada) ou pelo filtro de outro segmento **não pode ser desativado**. O motivo aparece na notificação.
- Na lista de usuários, a linha de quem está logado fica sempre **Ativo** e não tem o item no menu.
- Um email publicado, mas fora das datas de publicação, conta como **Ativo**.

## 5. Coluna Status {#coluna-status}

- As listas de segmentos, campanhas, usuários, emails e campos personalizados têm uma coluna **Status**, logo depois do menu.
- Ela mostra um selo só com ícone: **Ativo** (verde) ou **Inativo** (vermelho).
- O interruptor antigo do Mautic fica escondido atrás do selo.
- A descrição que ficava sob o nome da linha também some nessas listas. Ela continua no formulário e na página.
- Na lista de campos, um campo que o Mautic não deixa desativar (como o `email`) ganha um selo **cinza**, sem item no menu.
- Na lista de campanhas há ainda um selo de reentrada.

## 6. Selos do segmento {#segmento}

- O nome do segmento mostra o selo de status antes do nome, sem o `(alias)`.
- O total de contatos (**Ver N Contatos**) vira um selo: azul quando há contatos, cinza quando está vazio.
- Os ícones que o Mautic punha ao lado do nome viram selos depois do status.

| Selo | Significa |
|---|---|
| Global | Segmento visível para outros usuários |
| Filtros | Segmento tem filtros |
| Sem atualizar há N h | Não é reconstruído há muitas horas (vermelho) |
| Montagem lenta: N s | A montagem demora (vermelho) |

- Os avisos vermelhos usam os limites do próprio Mautic: 30 horas e 30 segundos.

## 7. Status na lista de contatos {#contatos}

- Só a lista em **Contatos** tem a coluna **Status**. As abas de contatos de segmentos e campanhas não têm.
- Há um selo por canal: **Email**, **SMS** e **HSM**.
- Verde quer dizer que o contato pode receber. Vermelho quer dizer que ele está em **Não contatar** naquele canal.
- O HSM acompanha o SMS: se o SMS está bloqueado, os dois ficam vermelhos.
- Os mesmos três selos aparecem na página do contato, ao lado do título.
- Os rótulos vermelhos de "Não contatar" ao lado do nome ficam escondidos.

## 8. Selos da lista de emails {#emails}

- Depois do status, cada email mostra o seu **tipo**: **Campanha** ou **Broadcast** (segmento). Os dois são verdes-azulados.
- Quando existe, aparecem também: **A/B test** (roxo), **Tradução** (azul) e **Rascunho** (cinza-azulado).
- Os contadores de envios, leituras e filas continuam como no Mautic.
- O selo de rascunho só aparece se o recurso de rascunho de email estiver ligado, o que não é o padrão.

## 9. Outros ajustes das listas {#extras}

- Em **Configurações > Plugins**, a cor do bloco do plugin muda ao salvar o interruptor **Ativo**. Antes era preciso recarregar a página.
- O botão de modo ao vivo da lista de contatos mostra um ícone girando enquanto está ligado.
- O modo ao vivo só traz contatos **novos** e se perde ao trocar de página.
- Nas listas que ainda mostram o interruptor do Mautic, o próprio interruptor gira enquanto o Mautic responde.
- As cores dos selos seguem um mapa único: verde, vermelho, laranja, azul, roxo, verde-azulado e cinza.
- Um selo de significado desconhecido fica cinza.
