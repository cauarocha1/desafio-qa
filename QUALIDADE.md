# Qualidade no Pista

Escrevi este guia para quem entrar no time depois de mim. A regra principal é simples: quem manda é o
`docs/regras.md`. Se o sistema faz uma coisa e o documento diz outra, o sistema está errado. Tudo o que está
aqui serve para pegar essa diferença antes do merge, e não depois, na obra.

## 1. O que precisa passar antes de todo merge

- **O check `testes` precisa estar verde.** O GitHub Actions (`.github/workflows/testes.yml`) roda
  `php artisan test` em todo PR e em todo push na `main`. Se ficou vermelho, não entra.
- **Toda correção vem com um teste que prova o defeito.** O teste vem primeiro e precisa falhar sem a correção.
  Faço sempre dois commits, um com o teste e outro com a correção, para quem revisa conseguir ver a falha
  acontecendo.
- **Mudou uma regra? Atualize o `docs/regras.md` no mesmo PR.** Regra que só existe no código ninguém consegue
  conferir.
- **Outra pessoa revisa.** Ela olha o diff, o teste e a descrição do PR.
- **O PR explica:** o que muda, por que, como foi feito, como testar, as decisões tomadas e o `Closes #N`.
- **Nada de 500 por causa de dado enviado.** Dado inválido responde 422, dizendo o que está errado (regra 8).

## 2. Que mudança exige teste de segurança, de API ou de links

| Se a mudança mexe em... | Precisa de | O que testar, no mínimo |
|---|---|---|
| Rota que lê, altera ou apaga dado pelo id, ou que recebe `obra_id` / `user_id` | Segurança | Alguém de **outra empresa** faz o mesmo pedido e recebe 404, sem nada mudar no banco. `user_id` e empresa enviados pelo cliente são ignorados. |
| Login, token, middleware, `config/auth.php`, `config/sanctum.php`, `.env.example` | Segurança | Sem token dá 401. O login tem limite de tentativas (hoje não tem, ver #20). Em produção, `APP_DEBUG=false` (com o debug ligado, qualquer erro mostra o stack trace inteiro). |
| Validação, cálculo do status, resumo, qualquer regra do `docs/regras.md` | API | Valores no limite (149,9 / 150 / 170 / 170,1) e valores inválidos (texto, vazio, negativo, data no futuro, id que não existe). Inválido dá 422, nunca 500. O status nunca vem do cliente. |
| Formato da resposta (`app/Http/Resources`) ou `routes/api.php` | API e links | Todo endereço que aparece em `links` responde 200 com o mesmo token. Se uma rota sai ou muda de nome, a resposta para de anunciar ela. |
| `README.md` ou `docs/` | Links | Todo link aponta para um arquivo que existe. |

Os defeitos mais graves que encontrei (#2 a #5: uma empresa via, alterava e apagava dados de outra) teriam sido
pegos só pela primeira linha dessa tabela.

## 3. Como registrar um defeito

1. **Reproduza antes de registrar.** Se a suspeita não se confirma rodando, não vira issue. Se ainda parecer um
   risco, cite dentro da issue relacionada como "risco a verificar".
2. **Uma issue por defeito.** Título no formato `[Área] Comportamento errado em uma frase`.
3. **O que vai na issue:**
   - **Regra violada:** o número e o texto no `docs/regras.md`, ou "fora das regras" e o motivo.
   - **Ambiente:** o commit, como subiu (Docker), os dados (`composer recomecar`) e o usuário usado.
   - **Passos:** as chamadas `curl` ou o `bash docs/evidencias/provas.sh N`.
   - **Esperado** e **obtido**: o código HTTP e um trecho da resposta.
   - **Severidade e prioridade**, explicando o porquê.
   - **Causa provável** (arquivo e linha), se souber.
4. **Labels:** uma de severidade e uma de tipo (`defeito`, `segurança`, `melhoria` ou `documentação`).

| Severidade | Quando usar |
|---|---|
| crítica | Fraude, vazamento entre empresas ou regra central quebrada (status, isolamento) |
| alta | Resultado errado que afeta o negócio (ex.: média errada no resumo) |
| média | Erro com contorno ou impacto pequeno (ex.: 500 com dado inválido) |
| baixa | Incomoda, mas não mexe nos dados (ex.: link quebrado na documentação) |

5. **A prova fica no repositório.** Coloque a chamada no `docs/evidencias/provas.sh`, para qualquer pessoa repetir
   com um comando só.

## 4. O que automatizar primeiro e o que deixar para depois

**Já está rodando:** os testes em todo PR, e a proteção da branch `main`, que só deixa mergear com o check
`testes` verde. Ela não vale para quem administra o repositório: quem é admin consegue passar por cima, então use
isso só em emergência.

**Primeiro**, porque pega o tipo de defeito que já aconteceu aqui:

1. **Teste de isolamento em toda rota com id:** a mesma chamada feita por outra empresa precisa dar 404. Sem isso,
   qualquer rota nova pode repetir os defeitos #2 a #5.
2. **Teste "nunca 500":** uma lista de entradas inválidas para cada endpoint (texto, vazio, id não numérico, id
   que não existe), esperando 4xx. Teria pegado os defeitos #14 a #17.
3. **Teste de links:** passar pelos `links` de cada resposta e chamar cada endereço. Teria pegado o #18.
4. **Análise estática no mesmo workflow:** Pint para o estilo do código e Larastan para os tipos.

**Depois**, porque hoje custa muito para o que entrega:

- Relatório de cobertura, só como informação. Sem meta mínima no começo, para ninguém escrever teste vazio só
  para bater número.
- Teste de desempenho do resumo da obra. Só faz sentido quando tiver muita medição de verdade.
- Teste de tela. Este repositório não tem frontend.
- Deploy automático. Ainda não tem um ambiente para publicar.

## O que os testes antigos deixaram passar

Fica de alerta para os próximos testes:

- **A factory já criava a medição com `status = 'aprovado'`.** Os testes usavam um status que o sistema nunca
  calculou. O melhor é criar os dados pela própria API ou calcular o status dentro da factory.
- **Nenhum teste usava alguém de outra empresa.** Só o caminho feliz do dono era testado.
- **Nenhum teste olhava os limites.** A faixa de 150 a 170 era testada com 160, 140 e 185. O erro estava
  justamente nos limites, que ninguém testava.
