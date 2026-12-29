<?php

// ===================== CONFIGURAÇÃO =====================
// datas no mesmo fuso em que o seu GLPI grava no banco (normalmente UTC)
const VXP_SINCE         = '2026-01-01 00:00:00'; // só contam chamados solucionados a partir daqui
const VXP_BASE          = 10;  // por chamado solucionado
const VXP_SLA           = 5;   // dentro do "Tempo para solução"
const VXP_FAST          = 10;  // solucionado em até VXP_FAST_MIN minutos
const VXP_FAST_MIN      = 10;
const VXP_DOC           = 3 * VXP_BASE; // por artigo criado na base de conhecimento/FAQ
const VXP_SOLVER_PCT    = 70;  // com ajudantes atribuídos: parte de quem registrou a solução
const VXP_REOPEN_PCT    = 50;  // quanto do XP sobra se o chamado foi reaberto
const VXP_DEFAULT_SLA_H = 4;   // quando o chamado não tem prazo
const VXP_LEVEL1        = 50;  // L1=50, L2=150, L3=250...
const VXP_STEP          = 100;
const VXP_SHOW_RANKING  = true;
// logins que começam com estes textos não aparecem no ranking (contas de sistema)
const VXP_HIDE_PREFIXES = [];
// ========================================================
