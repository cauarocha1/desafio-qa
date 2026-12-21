#!/usr/bin/env bash
# Provas dos defeitos encontrados na API Pista.
#
# Como usar:
#   1. Volte os dados ao começo:  docker compose exec app composer recomecar
#   2. Rode uma prova por vez:    bash docs/evidencias/provas.sh 1
#
# Dados do seed usados aqui:
#   - Obra 1 "Recapeamento" e obra 2 "Duplicação" são da Construtora Alfa (ana, bruno).
#   - Obra 3 "Restauração" é da Construtora Beta (carla).
#   - Medições 1 a 10 são da Alfa; medições 11 a 14 são da Beta.
#
# Os números são das suspeitas que investiguei, não das issues: cada issue diz qual prova a reproduz.
# A suspeita 8 não se confirmou e não virou issue; ficou aqui como registro.
# A prova "remedicao" é do pedido novo e só funciona no código atual (depois do #30).
# As provas mostram os defeitos no código original (main em e44d554). Depois das correções, a maioria
# responde o esperado pela regra.

API="http://localhost:8000/api"

# Faz login e devolve só o token.
# O sed pega o texto entre "token":" e a próxima aspa (sem depender do jq).
token() {
    curl -s -X POST "$API/login" \
        -H "Content-Type: application/json" -H "Accept: application/json" \
        -d "{\"email\":\"$1\",\"senha\":\"senha123\"}" | sed -E 's/.*"token":"([^"]+)".*/\1/'
}

# Faz uma chamada autenticada e mostra o status HTTP e a resposta.
# Uso: chamar TOKEN METODO CAMINHO [CORPO_JSON]
chamar() {
    local tk="$1" metodo="$2" caminho="$3" corpo="$4"
    echo ">>> $metodo $caminho ${corpo:+$corpo}"
    curl -s -X "$metodo" "$API$caminho" \
        -H "Authorization: Bearer $tk" \
        -H "Content-Type: application/json" -H "Accept: application/json" \
        ${corpo:+-d "$corpo"} \
        -w "\n<<< HTTP %{http_code}\n"
    echo
}

# Suspeita 1 (regra 6): pessoa da Beta vê, altera e exclui medição da Alfa.
# Esperado pela regra: 404 nas três chamadas.
prova_1() {
    local carla; carla=$(token carla@beta.test)
    chamar "$carla" GET    /medicoes/1
    chamar "$carla" PUT    /medicoes/1 '{"observacao":"alterado pela Beta"}'
    chamar "$carla" DELETE /medicoes/1
}

# Suspeita 2 (regra 6): pessoa da Beta cria medição numa obra da Alfa (obra 1).
# Esperado pela regra: 404.
prova_2() {
    local carla; carla=$(token carla@beta.test)
    chamar "$carla" POST /medicoes '{"obra_id":1,"placa":"SFC1912","temperatura":160,"medido_em":"2026-12-10 08:00"}'
}

# Suspeita 3 (regras 2 e 6): o PUT aceita qualquer campo, sem validar nem recalcular.
# Ana (Alfa) mexe em medições da própria empresa.
prova_3() {
    local ana; ana=$(token ana@alfa.test)
    # Medição 1 está reprovada (149,9). Esperado: status recusado (ninguém informa status).
    chamar "$ana" PUT /medicoes/1 '{"status":"aprovado"}'
    # Medição 3 está aprovada (152,3). Esperado: com 200 °C o status vira reprovado.
    chamar "$ana" PUT /medicoes/3 '{"temperatura":200}'
    # Medição 4 é da obra 1 (Alfa). Esperado: recusar mover para a obra 3 (Beta).
    chamar "$ana" PUT /medicoes/4 '{"obra_id":3}'
}

# Suspeita 4 (regra 1): 150 e 170 devem ser aprovados (a faixa inclui os limites).
# 149,9 e 170,1 entram só como referência: devem ser reprovados.
prova_4() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"LIM1A49","temperatura":149.9,"medido_em":"2026-12-10 08:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"LIM1A50","temperatura":150,"medido_em":"2026-12-10 08:10"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"LIM1A70","temperatura":170,"medido_em":"2026-12-10 08:20"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"LIM1A71","temperatura":170.1,"medido_em":"2026-12-10 08:30"}'
}

# Suspeita 5 (regra 7): a temperatura média deve considerar TODAS as medições da obra.
# Rode logo após "composer recomecar". Pelo seed, a obra 1 tem 10 medições:
#   média de todas = 161,7 | média só das aprovadas = 160,4
prova_5() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" GET /obras/1/resumo
}

# Suspeita 6 (regras 7 e 8): obra sem medição deve mostrar tudo zerado, sem erro 500.
# A obra 2 "Duplicação" (Alfa) não tem medições no seed.
prova_6() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" GET /obras/2/resumo
}

# Suspeita 7 (regras 3 e 8): temperatura inválida deve receber 422 e nada ser gravado.
prova_7() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"TMP1A01","temperatura":"abc","medido_em":"2026-12-10 09:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"TMP1A02","temperatura":-5,"medido_em":"2026-12-10 09:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"TMP1A03","temperatura":999,"medido_em":"2026-12-10 09:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"TMP1A04","temperatura":160.55,"medido_em":"2026-12-10 09:00"}'
}

# Suspeita 8 (regras 1 e 3): com duas casas, o status é calculado com o valor cheio,
# mas o banco pode gravar arredondado. Cria 169,96 e depois lê o que ficou gravado.
# Resultado: NÃO se confirmou. O SQLite gravou 169.96, sem arredondar. Não virou issue.
prova_8() {
    local ana id; ana=$(token ana@alfa.test)
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"ARR1A96","temperatura":169.96,"medido_em":"2026-12-10 09:00"}'
    id=$(curl -s "$API/medicoes?obra_id=1" -H "Authorization: Bearer $ana" -H "Accept: application/json" \
        | sed -E 's/.*"id":([0-9]+),"obra_id":1,"placa":"ARR1A96".*/\1/')
    chamar "$ana" GET "/medicoes/$id"
}

# Suspeita 9 (regra 4): medido_em no futuro deve receber 422.
prova_9() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"FUT1A30","temperatura":160,"medido_em":"2030-01-01 08:00"}'
}

# Suspeita 10 (regra 5): placa fora do formato ABC1D23 / ABC1234 deve receber 422.
prova_10() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"ABC-1234","temperatura":160,"medido_em":"2026-12-10 09:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"X","temperatura":160,"medido_em":"2026-12-10 09:00"}'
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"12345678","temperatura":160,"medido_em":"2026-12-10 09:00"}'
}

# Suspeita 11 (regra 8): PUT com data inválida deve receber 422, nunca 500.
prova_11() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" PUT /medicoes/1 '{"medido_em":"xyz"}'
}

# Suspeita 12: o link "obra" de cada medição deve levar a um endereço que existe.
# A medição 1 aponta para /api/obras/1. Esperado: 200 com os dados da obra.
prova_12() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" GET /obras/1
}

# Suspeita 15 (regra 6): o PUT troca o autor da medição (user_id), até para alguém de outra empresa.
# Medição 5 foi registrada por Ana. user_id 3 é a Carla (Beta). Esperado: recusar.
prova_15() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" PUT /medicoes/5 '{"user_id":3}'
}

# Suspeita 16 (regras 3, 4 e 5): o PUT não valida temperatura, data nem placa.
# Esperado: 422 em todas.
prova_16() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" PUT /medicoes/6 '{"temperatura":"abc"}'
    chamar "$ana" PUT /medicoes/7 '{"medido_em":"2030-01-01 08:00"}'
    chamar "$ana" PUT /medicoes/9 '{"placa":"X"}'
}

# Suspeita 17 (regra 8): o PUT com obra ou pessoa inexistente deve dar 422, nunca 500.
prova_17() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" PUT /medicoes/10 '{"obra_id":999}'
    chamar "$ana" PUT /medicoes/10 '{"user_id":999}'
}

# Suspeita 18 (regra 8): id que não é número no endereço deve dar 404 ou 422, nunca 500.
prova_18() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" GET /medicoes/abc
    chamar "$ana" GET /obras/abc/resumo
}

# Controle (regra 6): o que DEVE funcionar, para delimitar os defeitos de isolamento.
# Esperado: 404 no resumo e na obra alheia; lista vazia ao filtrar obra alheia.
# Também mostra a mensagem de um 422 (regra 8: explicar o que está errado).
prova_controle() {
    local carla; carla=$(token carla@beta.test)
    chamar "$carla" GET /obras/1/resumo
    chamar "$carla" GET "/medicoes?obra_id=1"
    chamar "$carla" POST /medicoes '{"obra_id":3}'
}

# Melhoria de segurança (fora das regras): o login não limita tentativas.
# 20 tentativas com senha errada. Esperado numa API protegida: 429 depois de algumas.
prova_seg() {
    local i codigo
    for i in $(seq 1 20); do
        codigo=$(curl -s -o /dev/null -w "%{http_code}" -X POST "$API/login" \
            -H "Content-Type: application/json" -H "Accept: application/json" \
            -d '{"email":"ana@alfa.test","senha":"errada"}')
        echo "tentativa $i: HTTP $codigo"
    done
}

# Pedido novo (regra 9): mede de novo a carga da medição 1 (reprovada, 149,9 °C às 08:10).
# Esperado: a nova medição sai aprovada e ligada à 1; o resumo continua com 10 cargas,
# com uma reprovada a menos e uma aprovada a mais.
prova_remedicao() {
    local ana; ana=$(token ana@alfa.test)
    chamar "$ana" GET /obras/1/resumo
    chamar "$ana" POST /medicoes '{"obra_id":1,"placa":"RTA1A10","temperatura":158,"medido_em":"2026-12-01 08:25","medicao_original_id":1}'
    chamar "$ana" GET /obras/1/resumo
}

case "$1" in
    1) prova_1 ;;
    2) prova_2 ;;
    3) prova_3 ;;
    4) prova_4 ;;
    5) prova_5 ;;
    6) prova_6 ;;
    7) prova_7 ;;
    8) prova_8 ;;
    9) prova_9 ;;
    10) prova_10 ;;
    11) prova_11 ;;
    12) prova_12 ;;
    15) prova_15 ;;
    16) prova_16 ;;
    17) prova_17 ;;
    18) prova_18 ;;
    controle) prova_controle ;;
    seg) prova_seg ;;
    remedicao) prova_remedicao ;;
    *) echo "Uso: bash docs/evidencias/provas.sh <1 a 12 | 15 a 18 | controle | seg | remedicao>"; exit 1 ;;
esac
