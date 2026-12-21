# Regras do Pista

Estas são as regras que o sistema deveria seguir. Quando o sistema e este documento discordarem, vale o documento.

## Medição

1. **Faixa de aprovação.** A carga é aprovada quando a temperatura está entre 150 °C e 170 °C, incluindo 150 e
   170. Fora disso, é reprovada.
2. **Quem define o status.** O status (`aprovado` ou `reprovado`) é sempre calculado pelo sistema, ao criar a
   medição e toda vez que a temperatura mudar. Ninguém informa o status.
3. **Temperatura.** É um número entre 0 e 300 °C, com no máximo uma casa decimal. Qualquer outro valor é
   recusado e nada é gravado.
4. **Data e hora.** `medido_em` não pode estar no futuro.
5. **Placa.** Tem 7 caracteres, sem hífen, no formato `ABC1D23` ou `ABC1234`.

## Acesso

6. **Cada empresa vê só o que é dela.** Uma pessoa só vê, cria, altera e exclui medições das obras da própria
   empresa. Para as obras e medições das outras empresas, o sistema responde como se não existissem (404).

## Resumo da obra

7. O resumo mostra o total de cargas da obra, quantas foram aprovadas, quantas foram reprovadas, o percentual
   de aprovação e a temperatura média das cargas, aprovadas e reprovadas. Cada carga conta uma vez só, pela
   temperatura e pelo resultado da última medição (regra 9). Carga que não foi medida de novo tem uma medição só.
   Uma obra sem medição mostra tudo zerado.

## Erros

8. Dado inválido recebe resposta 422 com a explicação do que está errado. O sistema nunca responde 500 por
   causa de um dado que a pessoa enviou.

## Nova medição da mesma carga

9. **Remedição.** Uma carga reprovada pode ser medida de novo, informando no registro o `medicao_original_id` da
   primeira medição da carga. A nova medição precisa ser da mesma obra, ter a mesma placa, ser feita depois da
   última medição da carga e até 30 minutos depois da primeira. Pode medir de novo quantas vezes precisar,
   enquanto a carga continuar reprovada. No resumo vale a última medição, e as anteriores ficam como histórico.
   Apagar a primeira medição apaga as remedições da carga. Depois que a carga tem remedição, a obra, a placa e o
   horário das medições dela não mudam pela edição; a temperatura e a observação continuam editáveis.
