# Entrega do desafio – Cauã

Aqui conto o que fiz, o que deixei de fora e onde usei IA. Os detalhes de cada defeito estão nas issues, e os de
cada correção, nos pull requests.

## Resumo

| Parte | O que entreguei |
|---|---|
| 1. Achar | 23 issues (#2 a #22, #29 e #34), uma por defeito (os do #32 são a exceção, explicada abaixo), todas reproduzidas antes de abrir |
| 2. Corrigir e evoluir | 4 PRs de correção (#23, #25, #26, #28), com teste, o pedido novo (#30) e a correção do que a revisão achou nele (#32 e #35) |
| 3. Padrão de qualidade | [`QUALIDADE.md`](QUALIDADE.md) (#27) e os testes rodando em todo PR pelo GitHub Actions (#24) |

| Severidade | Encontradas | Fechadas |
|---|---|---|
| crítica | 6 | 6 |
| alta | 4 | 4 |
| média | 9 | 6 |
| baixa | 4 | 1 |
| **Total** | **23** | **17** |

A suíte de testes foi de 8 para 85. Os 8 testes originais passavam todos, mas não pegavam nenhum desses defeitos.

## Como achei os defeitos

1. Subi o sistema no Docker e li o `docs/regras.md` inteiro.
2. Comparei regra por regra com o código e com o que a API responde de verdade.
3. Só abri issue depois de reproduzir o defeito. Todas as provas estão em
   [`docs/evidencias/provas.sh`](docs/evidencias/provas.sh) e rodam com um comando
   (`bash docs/evidencias/provas.sh N`).
4. Uma suspeita não se confirmou rodando (arredondamento da temperatura), então ela não virou issue.
5. Os três defeitos corrigidos no #32 não têm issue. Eram defeitos da remedição que eu tinha acabado de entregar,
   achados na revisão antes da entrega e corrigidos em seguida, com teste. O #32 descreve cada um.

Cada issue tem a regra violada, o ambiente, os passos, o esperado, o obtido, a severidade com o porquê e a causa
provável no código.

## O que corrigi e por quê

Corrigi primeiro o que permitia fraude ou vazamento de dados, depois o que dava resultado errado.

| PR | Issues | O que resolve |
|---|---|---|
| #23 | #2, #3, #4, #5, #16 | Uma empresa via, alterava e apagava medições de outra, e trocava o autor |
| #25 | #6, #9, #10, #11 | 150 e 170 °C reprovados; temperatura, data e placa inválidas aceitas no registro |
| #26 | #7, #8, #12, #15 | O PUT aprovava carga reprovada e não validava nada |
| #28 | #13, #14 | Média do resumo só com as aprovadas; obra sem medição dava 500 |
| #32 | sem issue (item 5 acima) | A edição quebrava a carga medida de novo; `medicao_original_id: 0` e `obra_id` em lista davam 500 |
| #33 | #19 | Link errado no README; exemplo da remedição na documentação da API |
| #35 | #34 | Reenviar no PUT o horário que a própria API devolve (sem os segundos) dava 422 |
| #36 | sem issue (como no #32) | Um horário com fuso mudava o horário de uma carga medida de novo pela edição |

Em todo PR de correção de código, o teste vem num commit antes da correção. Assim dá para ver o teste falhando sem a
correção. A exceção é o `docker/iniciar.sh` (#33), que é script de ambiente: provei à mão, desfazendo uma migration e
subindo o container de novo. Algumas
issues médias saíram junto com as críticas porque tinham a mesma causa no código.

## Pedido novo: medir de novo a mesma carga

Está no PR #30 e virou a regra 9 do `docs/regras.md`. A nova medição é lançada no mesmo `POST /api/medicoes`, com
o campo `medicao_original_id` apontando para a primeira medição da carga.

Perguntei para a Sisquali só o que mudava a minha decisão. O Murilo respondeu:

- **No resumo vale a última medição.** A carga conta uma vez só, e a primeira medição fica como histórico.
- **Só carga reprovada pode ser medida de novo.**
- O prazo e quantas vezes pode medir de novo ficaram por minha conta.

O que eu decidi:

- **Prazo de 30 minutos depois da primeira medição.** O pedido fala em "uns minutos", e a massa esfria rápido.
- **Pode medir de novo quantas vezes precisar, enquanto a carga continuar reprovada.** O prazo já limita na
  prática. Depois de aprovada, não pode mais.
- **A ligação é sempre com a primeira medição da carga.** Não existe remedição de remedição.
- **Mesma obra, mesma placa e depois da última medição da carga.** São conferências simples de que é a mesma carga.
- **Apagar a primeira medição apaga as remedições.** Se a remedição ficasse solta, o resumo voltaria a contar duas
  cargas, que é justamente o problema do pedido.
- **A ligação não muda pela edição.** Ela só é feita no registro. E depois que a carga tem remedição, a obra, a
  placa e o horário das medições dela também não mudam (#32). Senão a carga contaria em duas obras, ou o resumo
  pegaria a medição errada como a última. Temperatura e observação continuam editáveis.
- **A média do resumo também usa só a última medição de cada carga.** Se a primeira é histórico, ela sai do resumo
  inteiro.

Fiz em duas etapas, cada uma com o teste num commit antes do código: primeiro a parte que não dependia da resposta
da Sisquali, depois as regras que ela respondeu.

## O que ficou de fora e por quê

Parei as correções depois de fechar todas as críticas e altas, para sobrar tempo para o pedido novo e o
`QUALIDADE.md`. O que ficou:

| Issue | Severidade | Por que ficou |
|---|---|---|
| #20 Login sem limite de tentativas | média | Correção simples (middleware `throttle`), mas é a próxima da fila, não uma regra do sistema |
| #21 Token não expira | média | Precisa de uma decisão de prazo de expiração, que é do time |
| #29 Erro mostra o stack trace | média | É configuração do ambiente de produção (`APP_DEBUG=false`), não código. Está no `QUALIDADE.md` |
| #17 Id não numérico dá 500 | baixa | Não afeta dados |
| #18 Link "obra" quebrado | baixa | Precisa decidir entre remover o link ou criar a rota |
| #22 Mensagens em inglês | baixa | Não afeta dados |

Também deixei de fora:

- **Recalcular as medições antigas do seed** (150,0 e 170,0 °C gravadas como reprovadas). Corrigir registros
  antigos é decisão de negócio, e deixei isso registrado no #25.

Limitações conhecidas do pedido novo, que não corrigi:

- **Data com fuso horário.** Um `medido_em` com fuso (por exemplo, terminando em `Z`) é gravado sem conversão. Isso
  pode deslocar o horário e, com ele, o prazo de 30 minutos. Na edição de uma carga medida de novo isso já está
  bloqueado (#36), mas o certo é definir um fuso único para a API.
- **Duas remedições ao mesmo tempo.** Se duas chegarem juntas para a mesma carga, as duas podem passar pelas
  conferências. Resolver isso pede uma transação com trava no banco, o que é mudança grande para o fim do desafio.

## O que eu mudaria na estrutura

Não refiz, mas mudaria:

- **Validação em Form Requests**, o recurso do Laravel para isso (`StoreMedicaoRequest` e `UpdateMedicaoRequest`).
  Hoje as regras ficam dentro do controller, misturadas com a ação. Com o Form Request, o Laravel valida antes de
  entrar no método, e o controller fica só com o que ele precisa fazer.
- **Isolamento por empresa num lugar só.** O Laravel tem dois recursos para isso: a Policy, uma classe que diz quem
  pode ver, editar ou apagar cada medição, e o escopo global, um filtro que o model aplica sozinho em toda consulta.
  Hoje cada método do controller precisa lembrar de filtrar pela empresa, e foi exatamente esse esquecimento que
  causou os defeitos #2 a #5.
- **O cálculo do status dentro do model `Medicao`.** Com um evento do Eloquent (`saving`), o status seria calculado
  toda vez que a medição fosse gravada, venha de onde vier. Hoje o cálculo está no controller, e foi por isso que o
  PUT conseguia gravar sem passar por ele (#7 e #8).

## Onde usei IA

Usei o Claude Code durante todo o desafio, com uma regra: eu rodo os comandos, eu reviso cada diff e as decisões são
minhas. A IA ajudou a:

- ler o código e levantar as suspeitas;
- escrever o script de provas, os rascunhos das issues, os testes, as correções e os textos dos PRs;
- organizar o `QUALIDADE.md` e este documento.

No fim, pedi uma revisão independente numa sessão separada, com três agentes em paralelo (código contra as regras,
pedido novo e entregáveis contra o enunciado). Ela achou o defeito da edição na carga medida de novo, que virou o
#32. Conferi cada achado no código e com teste antes de corrigir.

Eu rodei todas as provas e todos os testes no meu terminal, revisei os diffs antes de cada commit, tomei as decisões
de negócio e fiz as perguntas para a Sisquali.

## Onde a IA errou ou eu não aceitei

- **Revisão incompleta.** A IA trabalhou sobre uma lista de suspeitas como se ela estivesse completa. Quando pedi
  para reler, apareceram defeitos novos (PUT com `user_id`, temperatura inválida, obra inexistente). Cobrei uma
  revisão completa, arquivo por arquivo e regra por regra, até fechar um número exato.
- **Suspeita que não se confirmou.** Pela leitura do código, a IA disse que 169,96 °C seria arredondado para 170,0.
  Rodando, não aconteceu: o SQLite não arredonda. Não abri issue.
- **Ordem do CI.** A IA deixou a verificação automática para o fim e foi direto para o primeiro PR de correção. Eu
  perguntei do CI, e o certo era ter feito antes. Por isso o #23 foi o único PR de correção mergeado sem o check rodando.
- **Teste falhando pelo motivo errado.** No teste do resumo, a IA comparou `50.0` com `50` e o teste falhava antes
  de chegar na média, que era o defeito de verdade. Pegamos isso conferindo o motivo de cada falha, não só se falhou.
- **Prova manual pulada.** No PR do pedido novo, a IA passou direto dos testes para o PR, sem a prova na API de
  verdade. Quando rodei o exemplo depois, ele respondeu 500: o meu banco local não tinha a coluna nova, porque o
  `docker/iniciar.sh` só rodava as migrations na primeira subida. Os testes não pegam isso, porque criam o banco do
  zero. Corrigi o `iniciar.sh` para aplicar as migrations novas a cada subida. Na prova dessa correção, a IA errou
  de novo: disse que bastava reiniciar o container, porque a pasta é montada. Não bastava, porque o `Dockerfile`
  copia o script para dentro da imagem. Só funcionou depois do `docker compose up -d --build`.
- **Achado da revisão descrito errado.** A revisão disse que `medicao_original_id: 0` virava uma medição comum.
  Escrevendo o teste, vimos que na verdade dava 500, porque o banco recusava o id 0. O defeito existia, mas era
  outro.
- **Ambiente.** A IA assumiu que eu tinha Ubuntu no WSL. Não tinha. Passei a rodar as provas pelo Git Bash.

Também conferi de onde vinham os dados usados nas provas (empresas, pessoas e ids). Eles vêm do seed oficial do
projeto, não foram inventados.

## Como rodar

```bash
docker compose up -d --build                    # o --build é preciso se você já tinha a imagem antiga
docker compose exec app php artisan test        # os 85 testes
docker compose exec app composer recomecar      # volta os dados do seed
bash docs/evidencias/provas.sh 1                # repete a prova de um defeito
bash docs/evidencias/provas.sh remedicao        # mede de novo a carga 1 e mostra o resumo antes e depois
```
