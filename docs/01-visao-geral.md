---
id: visao-geral
titulo: Mautic Patches
grupo: Visão geral
---

## 1. O que é o plugin {#o-que-e}

- O Mautic Patches reúne **correções de tela e pequenas melhorias** para o Mautic 5.
- Ele cuida do que é do próprio Mautic, e não dos plugins Custom Objects ou n8n.
- Serve para tudo em geral: ajustes de visual, telas novas e pequenas adições à API.
- Cada melhoria entra por conta própria, sem que vocês precisem configurar nada.

## 2. Áreas cobertas {#areas}

| Área | O que muda para quem usa |
|---|---|
| Listas e status | Selo Ativo / Inativo, coluna **Status** e item **Ativar / Desativar** no menu da linha |
| Aparência e temas | Botão sol / lua, janela **Aparência** e correções dos temas escuro e claro |
| Campanhas | Construtor, aba **Etapas**, passo **Esperar** por data do contato e condição **Campos do contato** |
| Segmentos | Página do segmento, aba **Filtros**, botão **Atualizar** e **Prefixo** obrigatório |
| Contatos | Detalhes abertos por padrão, **Preferências** no menu da linha e **Excluir em lote** |
| Emails | Aba **Histórico** e selos de tipo na lista |
| Campos personalizados | **Exportar / Importar definição** na lista de campos |
| Desempenho | Tela **Performance** e comandos de diagnóstico |
| Formulários e outros | Campos de data e hora, tradução, janela de erro do construtor de email, ícone do plugin e menu lateral |

- Cada área tem a sua página neste guia.
- Esta documentação cobre todas as áreas acima: listas e status, aparência e temas, campanhas (com espera e condição), segmentos, contatos e emails, campos personalizados, desempenho, e formulários e outros.

## 3. Funciona sozinho {#sozinho}

- O plugin **não altera arquivos do núcleo** do Mautic.
- Ele funciona sem o n8n Dispatch e sem o Custom Objects.
- Os outros plugins também funcionam sem ele. Por isso alguns visuais existem nos dois lados, de propósito.
- A configuração fica em **Configurações > Plugins > Mautic Patches**. A janela tem uma aba com o histórico de mudanças (CHANGELOG).
- O ícone do plugin é uma cruz vermelha sobre o círculo azul do Mautic.
