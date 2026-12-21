# Endereços da API e exemplos de chamadas

Todas as chamadas ficam em `http://localhost:8000/api`. Fora o login, todas pedem o token no cabeçalho
`Authorization: Bearer <token>`.

| Método | Endereço | Para quê |
|---|---|---|
| POST | `/login` | Entrar e receber o token |
| GET | `/obras` | Listar as obras da sua empresa |
| GET | `/obras/{id}/resumo` | Ver o resumo de uma obra |
| GET | `/medicoes` | Listar as medições (aceita `obra_id` e `status` como filtro) |
| POST | `/medicoes` | Registrar uma medição |
| GET | `/medicoes/{id}` | Ver uma medição |
| PUT | `/medicoes/{id}` | Alterar uma medição |
| DELETE | `/medicoes/{id}` | Excluir uma medição |

## Entrar

```sh
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email": "ana@alfa.test", "senha": "senha123"}'
```

A resposta traz o `token`. Guarde para as próximas chamadas:

```sh
TOKEN="cole o token aqui"
```

## Registrar uma medição

```sh
curl -X POST http://localhost:8000/api/medicoes \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"obra_id": 1, "placa": "ABC1D23", "temperatura": 160.5, "medido_em": "2026-12-10 08:00"}'
```

Campos: `obra_id`, `placa`, `temperatura`, `medido_em` e, se quiser, `observacao` e `medicao_original_id`.

## Medir de novo uma carga reprovada

Informe em `medicao_original_id` o id da primeira medição da carga (regra 9 de `docs/regras.md`). A nova medição
precisa ser da mesma obra, ter a mesma placa, ser depois da última medição da carga e até 30 minutos depois da
primeira. No seed, a medição 1 está reprovada, com 149,9 °C, às 08:10 de 01/12:

```sh
curl -X POST http://localhost:8000/api/medicoes \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"obra_id": 1, "placa": "RTA1A10", "temperatura": 158, "medido_em": "2026-12-01 08:25", "medicao_original_id": 1}'
```

A resposta traz o `medicao_original_id`. No resumo da obra, a carga passa a contar uma vez só, pelo resultado da
última medição.

## Listar, ver, alterar e excluir

```sh
curl http://localhost:8000/api/medicoes -H "Authorization: Bearer $TOKEN"

curl "http://localhost:8000/api/medicoes?obra_id=1&status=reprovado" -H "Authorization: Bearer $TOKEN"

curl http://localhost:8000/api/medicoes/1 -H "Authorization: Bearer $TOKEN"

curl -X PUT http://localhost:8000/api/medicoes/1 \
  -H "Content-Type: application/json" \
  -H "Authorization: Bearer $TOKEN" \
  -d '{"observacao": "Medido no fundo da caçamba"}'

curl -X DELETE http://localhost:8000/api/medicoes/1 -H "Authorization: Bearer $TOKEN"
```

## Resumo da obra

```sh
curl http://localhost:8000/api/obras/1/resumo -H "Authorization: Bearer $TOKEN"
```
