---
id: campos-desempenho
titulo: Campos e desempenho
grupo: Uso
---

## 41. Exportar definição dos campos {#exportar}

- Em Configurações > Campos personalizados, a lista ganha dois botões: **Exportar definição** e **Importar definição**.
- Exige a permissão `lead:fields:full`.
- **Exportar definição** mostra, em JSON somente para leitura, todos os campos de contato e de empresa.
- Entram campos ativos e inativos, nativos e criados.
- O botão **Copiar** leva o texto para a área de transferência e mostra um aviso.
- O arquivo não guarda ids, datas nem criadores.
- Serve para clonar os campos para outra instância do Mautic.
- Com o plugin MCP instalado, o JSON traz também a descrição de cada campo. Sem ele, não há descrição.

## 42. Importar definição dos campos {#importar}

- Na outra instância, cole o JSON em **Importar definição**.
- O processo tem dois passos:
  1. **Conferir**: nada é salvo, e a página lista o que seria feito.
  2. **Confirmar**: aplica o que foi conferido e mostra o resultado em alertas.
- **Limpar** esvazia o texto e traz o **Conferir** de volta.
- Um check sem nenhuma mudança esconde o botão de salvar.
- Alias novo: o campo é criado com todos os valores do arquivo.
- Alias que já existe: só muda o status ativo/inativo. Rótulo, tipo, grupo, opções e ordem ficam como estão.
- Com o plugin MCP, campo novo sem descrição bloqueia a importação inteira: nada é salvo e a conferência lista os campos. Preencha a descrição no JSON e importe de novo.
- Alias que já existe: a descrição do arquivo só é copiada se o campo estiver sem descrição. Se já tem uma, ela é mantida. A conferência avisa nos dois casos.
- Tipo diferente do arquivo vira um aviso.
- O mesmo alias no outro objeto (contato ou empresa) é um erro.
- Identificadores únicos (como `email` e `companyname`) nunca são desativados. A conferência avisa.
- Ao desativar um campo, a conferência lista os segmentos que filtram por ele. Campanhas que o usam não são listadas.
- Todos os problemas do arquivo aparecem juntos, e nada é salvo se houver algum: JSON inválido, versão ou formato errado, alias repetido, tipo ou grupo desconhecido, entre outros.

:::aviso
A aplicação não é uma transação única. Criar um campo adiciona uma coluna no banco, e isso não se desfaz. O arquivo é todo validado antes do primeiro campo, mas uma falha de banco no meio deixa os campos já criados.
:::

- Com a criação de campos em segundo plano ligada, a coluna só nasce depois, e a importação avisa quais campos ficaram nessa fila.

## 43. Monitor de desempenho {#monitor}

- Responde "é o banco, o Mautic ou o servidor?" sem acesso ao console.
- Toda chamada à API (`/api/`) é medida: tempo total, tempo em SQL, número de consultas e pico de memória.
- Cada resposta da API traz o cabeçalho `Server-Timing` com `db`, `app`, `total` e `queries`.
- Veja no navegador, em Network > Timing, ou com `curl -D -`.
- O registro fica em `var/logs/performance/`, um arquivo por dia, com 7 dias de histórico.
- Dos parâmetros da consulta, só os **nomes** são guardados, nunca os valores.
- Do SQL, só o texto das 3 consultas mais lentas, e só de chamadas lentas. Nunca guarda dados de contatos.
- Variáveis de ambiente:
  - `MAUTIC_PERF_SLOW_MS`: limite de lentidão em ms (padrão 500);
  - `MAUTIC_PERF_DISABLED=1`: desliga a medição.

## 44. Tela Desempenho e diagnóstico {#tela}

- Menu de administração (engrenagem) > **Desempenho**, só para administradores.
- A tela tem duas abas: **Uso da API** e **Segmentos** (próxima seção).
- A aba Uso da API traz:
  - filtro de período: 1h, 6h, 24h ou 7d;
  - um veredito;
  - totais e uma linha por rota, da mais lenta para a mais rápida;
  - as 20 requisições mais lentas, com o SQL mais pesado, o tamanho da resposta e os nomes dos parâmetros.
- O botão **Executar diagnóstico** roda as sondas e mostra o resultado na própria página.
- Vereditos:

| Situação | Veredito |
| --- | --- |
| p95 abaixo do limite | saudável |
| SQL em 60% ou mais do tempo, com 50 ou mais consultas por chamada | consultas demais |
| SQL em 60% ou mais, com menos consultas | consultas lentas (índice, varredura) |
| SQL em 30% ou menos | aplicação ou servidor (CPU, workers PHP, opcache) |
| entre os dois | misto |

- O diagnóstico, somente leitura, mede o tempo de ida e volta ao banco, a carga do servidor, conexões e buffer do MySQL, as consultas de listagem de Custom Objects, as 5 maiores tabelas e informações do PHP.
- Quando o usuário do banco não pode ler dados do MySQL, aparece só como informação.
- Pelo terminal:
  - `mautic:performance:report --hours=24`: os mesmos números da aba Uso da API;
  - `mautic:performance:report --segments`: o ranking da aba Segmentos;
  - `mautic:performance:diagnose`: as sondas; sai com código 1 se alguma falhar.
- Aba **Segmentos**:
  - mede o `mautic:segments:update` (o cron e o botão Atualizar do segmento); o registro fica em `var/logs/performance/`, 7 dias;
  - filtro de período e um veredito geral (saudável, passada do cron perto do intervalo, segmentos pesados ou sem dados);
  - ranking, do que mais gasta SQL para o que menos gasta: contatos, execuções, média, p95, máximo, SQL e consultas por execução, contatos que entram e saem, e o veredito do segmento com o ajuste sugerido (índice, filtro de comportamento, DISTINCT, vai e volta de contatos);
  - o botão **Analisar filtros** roda EXPLAIN nos 10 segmentos mais pesados e mostra varreduras completas (só leitura; pode levar alguns segundos);
  - só mede: nada aqui muda o cron. Segmento lento é a partir de 5 s (`MAUTIC_PERF_SEGMENT_SLOW_MS` muda o limite).
- Mesmo uma resposta 404 leva cerca de 410 ms em ambiente de desenvolvimento. Compare produção com a própria linha de base, não com esses números.
