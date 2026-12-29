# Ticket XP

Gamificação para o **GLPI 11**: os técnicos ganham XP ao solucionar chamados e documentar soluções,
sobem de level, desbloqueiam medalhas e veem frases animadas quando resolvem vários chamados em sequência.

Não cria tabelas: tudo é calculado a partir dos chamados e artigos que já existem.

![Demonstração do Ticket XP: XP, level up, frases animadas, medalhas e ranking](docs/demo.gif)

[Ver o vídeo completo (MP4)](docs/demo.mp4). Os dados são fictícios; o plugin atual tem também as medalhas O Escriba e Tiro Certeiro.

## Instalação

> **Baixou o ZIP?** Ele cria a pasta `ticketxp-main`. Renomeie para `ticketxp`, senão o GLPI não reconhece o plugin.

1. Copie esta pasta para `plugins/ticketxp` (ou `marketplace/ticketxp`) do GLPI. O nome precisa ser `ticketxp`.
2. Ajuste `inc/config.php`, principalmente `VXP_SINCE`.
3. Em **Configurar > Plug-ins**, instale e ative o **Ticket XP**.

Em Docker: `docker cp ticketxp <container>:<pasta de plugins>/` e dê a posse ao usuário do servidor web.

## Regras

| Ação | XP |
|---|---|
| Chamado solucionado | 10 |
| Dentro do tempo para solução (4 h se o chamado não tiver prazo) | +5 |
| Solucionado em até 10 minutos | +10 |
| Artigo criado na base de conhecimento | 30 |

- Conta o técnico **atribuído** ao chamado.
- Com mais de um técnico atribuído, quem registrou a solução fica com 70% e os demais dividem 30%.
- Chamado reaberto (solução recusada ou resolvido mais de uma vez) vale 50%.
- Level 2 com 50 XP; cada level seguinte pede 100 XP a mais que o anterior.

Os valores ficam em `inc/config.php`.

## Medalhas

Resolvedor, Velocista, Guardião do SLA, O Escriba, Tiro Certeiro e Veterano,
em bronze, prata, ouro e diamante.

## Onde aparece

Só na interface padrão (técnicos); o self-service não vê nada. O ranking fica em
`/plugins/ticketxp/front/ranking.php`, com link na própria barra de XP.

## Limitações

- Textos apenas em português.
- Sem tela de configuração.
- Reabertura feita só mudando o status, sem nova solução, não é detectada.
- Qualquer artigo criado conta, sem exigir tamanho mínimo ou vínculo com chamado.

## Testes

```
php test.php
```

## Licença

GPLv2 ou posterior.
