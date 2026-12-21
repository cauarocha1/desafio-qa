# Desafio prático de QA: Pista

> **Entrega do Cauã:** o que fiz, o que ficou de fora e onde usei IA estão em [`ENTREGA.md`](ENTREGA.md).
> O guia de qualidade para o time está em [`QUALIDADE.md`](QUALIDADE.md).

Este é o desafio prático da vaga de QA Engineer Júnior da Sisquali.

**Pista** é um sistema de exemplo, pequeno, feito só para este desafio. Ele registra a temperatura da massa
asfáltica de cada caminhão que chega à obra e diz se a carga foi aprovada. É uma API em Laravel, sem tela.

O sistema tem defeitos. Achar, provar e corrigir faz parte do desafio.

## O que fazer

| Parte | O que fazer | O que entregar |
|---|---|---|
| 1. Achar | Rode o sistema, compare com as [regras](docs/regras.md) e registre os defeitos que encontrar. | Uma issue por defeito, no seu repositório |
| 2. Corrigir e evoluir | Corrija pelo menos um defeito, com um teste que prove a correção. Depois atenda ao [pedido novo](docs/pedido-novo.md). | Pull requests para a sua `main` |
| 3. Padrão de qualidade | Escreva como a qualidade deve funcionar neste sistema daqui para a frente e deixe uma verificação rodando sozinha. | `QUALIDADE.md` e a verificação configurada |

### Parte 1: achar

Não dizemos quantos defeitos existem. Em cada issue, escreva o que outra pessoa precisa para repetir o problema
e decidir o que fazer com ele: o que você fez, o que aconteceu, o que era esperado e o quanto isso é grave.

### Parte 2: corrigir e evoluir

Escolha o que corrigir e diga por que escolheu. O [pedido novo](docs/pedido-novo.md) chegou incompleto de
propósito: decida as regras que faltam e deixe escrito o que decidiu.

Se achar que a estrutura do código deveria ser diferente, não precisa refazer tudo. Diga o que mudaria e por quê.

### Parte 3: padrão de qualidade

Imagine que você é a pessoa de QA de um time de quatro devs que mantém este sistema. Escreva o `QUALIDADE.md`
(até duas páginas) para quem chegar depois de você. Use as ferramentas e a organização que preferir. Queremos
ver, do seu jeito:

- o que precisa passar antes de todo merge;
- que tipo de mudança exige teste de segurança, de API ou de links;
- como registrar um defeito;
- o que você automatizaria primeiro e o que deixaria para depois.

Deixe pelo menos uma verificação rodando sozinha, por exemplo os testes a cada pull request.

## Regras

- **Prazo:** 5 dias corridos, contados do dia em que você recebeu o desafio.
- **Tempo:** o desafio foi pensado para 4 a 6 horas no total. Se passar disso, pare e conte o que ficou de fora.
  Saber cortar conta a favor.
- **IA e ferramentas:** use o que quiser. É assim que trabalhamos. Conte onde usou e cite pelo menos uma vez em
  que a resposta da IA estava errada ou você não aceitou. Você precisa saber explicar tudo o que entregar.
- **Dúvidas:** pergunte. Perguntar faz parte do trabalho. Contato: WhatsApp **+55 19 99233-2904**.
- Não existe resposta única. Queremos ver como você investiga, decide e registra.

## Como rodar

Com Docker:

```sh
docker compose up
```

Sem Docker, com PHP 8.3 ou mais novo e Composer:

```sh
composer preparar
php artisan serve
```

O sistema responde em http://localhost:8000. A primeira subida demora alguns minutos.

| Para | Com Docker | Sem Docker |
|---|---|---|
| Rodar os testes | `docker compose exec app php artisan test` | `php artisan test` |
| Voltar os dados ao começo | `docker compose exec app composer recomecar` | `composer recomecar` |

Pessoas já cadastradas, todas com a senha `senha123`:

| E-mail | Empresa |
|---|---|
| `ana@alfa.test` | Construtora Alfa |
| `bruno@alfa.test` | Construtora Alfa |
| `carla@beta.test` | Construtora Beta |

Os endereços da API e exemplos de chamadas estão em [docs/exemplos-de-chamadas.md](docs/exemplos-de-chamadas.md).

## Como entregar

1. Crie o seu repositório a partir deste, pelo botão **Use this template**. Não use o fork: nele as issues vêm
   desligadas e os pull requests apontam para este repositório.
2. O repositório pode ser público. Se preferir privado, dê acesso de leitura à conta **muriloSisquali**.
3. Trabalhe como trabalharia num time: commits, issues e pull requests.
4. Ao terminar, mande o link do repositório para o contato acima.

## O que olhamos

| Olhamos | Não olhamos |
|---|---|
| Como você achou e provou cada defeito | Quantidade de código |
| Se outra pessoa entende suas issues, commits e pull requests | Telas ou visual |
| Se você separa o que é grave do que pode esperar | Ter resolvido tudo |
| Seu cuidado com as regras do sistema | Qual ferramenta ou IA você usou |
| Sua proposta de qualidade para o time | |

## Depois da entrega

Marcamos uma conversa de 30 minutos. Você mostra o que fez e a gente pede uma mudança pequena ao vivo.
