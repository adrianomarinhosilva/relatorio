<?php

include ('../../../inc/includes.php');

if (!Session::haveRight('plugin_relatorio', READ)) {
   Html::displayRightError();
   exit();
}

global $DB, $CFG_GLPI;

$dados_relatorio = [];
$dados_grupos_analise = [];
$dados_categorias_analise = [];
$dados_validacoes_analise = [];
$dados_tempo_primeira_resposta = [];
$dados_reincidencia = [];
$dados_complexidade = [];
$dados_padrao_trabalho = [];
$dados_escalacao = [];
$usuarios_selecionados = [];
$entidades_selecionadas = [];
$tipos_selecionados = [];
$data_inicio = '';
$data_fim = '';
$dados_evolucao_temporal = [];
$dados_heatmap = [];
$dados_funil = [];
$dados_periodo_anterior = [];
$dados_sla = [];
$labels_evolucao = [];

if (isset($_POST['gerar_relatorio'])) {
   $usuarios_selecionados = isset($_POST['usuarios']) ? $_POST['usuarios'] : [];
   $entidades_selecionadas = isset($_POST['entidades']) ? $_POST['entidades'] : [];
   $tipos_selecionados = isset($_POST['tipos']) ? $_POST['tipos'] : [1, 2];
   $data_inicio = isset($_POST['data_inicio']) ? $_POST['data_inicio'] : '';
   $data_fim = isset($_POST['data_fim']) ? $_POST['data_fim'] : '';
   
   if (!empty($usuarios_selecionados) && !empty($data_inicio) && !empty($data_fim)) {
   
   // Se nenhuma entidade foi selecionada, carregar todas automaticamente
   if (empty($entidades_selecionadas)) {
      $all_entities_query = $DB->request([
         'SELECT' => ['id'],
         'FROM' => 'glpi_entities',
         'ORDER' => 'id ASC'
      ]);
      
      foreach ($all_entities_query as $entity) {
         $entidades_selecionadas[] = $entity['id'];
      }
   }
      
      $dias_periodo = (strtotime($data_fim) - strtotime($data_inicio)) / (60 * 60 * 24) + 1;
      $data_inicio_anterior = date('Y-m-d', strtotime($data_inicio . " -$dias_periodo days"));
      $data_fim_anterior = date('Y-m-d', strtotime($data_inicio . " -1 day"));
      
      $entidades_string = implode(',', array_map('intval', $entidades_selecionadas));
      $tipos_string = implode(',', array_map('intval', $tipos_selecionados));
      
      foreach ($usuarios_selecionados as $user_id) {
         $user = new User();
         if (!$user->getFromDB($user_id)) {
            continue;
         }
         
         // Consulta de tickets com filtros de entidade e tipo
         $iterator_tickets = $DB->request([
            'SELECT' => ['glpi_tickets.id', 'glpi_tickets.status'],
            'DISTINCT' => true,
            'FROM' => 'glpi_tickets',
            'LEFT JOIN' => [
               'glpi_tickets_users' => [
                  'ON' => [
                     'glpi_tickets_users' => 'tickets_id',
                     'glpi_tickets' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_tickets_users.users_id' => $user_id,
               'glpi_tickets_users.type' => CommonITILActor::ASSIGN,
               'glpi_tickets.is_deleted' => 0,
               'glpi_tickets.entities_id' => $entidades_selecionadas,
               'glpi_tickets.type' => $tipos_selecionados,
               ['glpi_tickets.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_tickets.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_tickets = count($iterator_tickets);
         
         $iterator_tickets_solucionados = $DB->request([
            'SELECT' => ['glpi_tickets.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_tickets',
            'LEFT JOIN' => [
               'glpi_tickets_users' => [
                  'ON' => [
                     'glpi_tickets_users' => 'tickets_id',
                     'glpi_tickets' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_tickets_users.users_id' => $user_id,
               'glpi_tickets_users.type' => CommonITILActor::ASSIGN,
               'glpi_tickets.is_deleted' => 0,
               'glpi_tickets.entities_id' => $entidades_selecionadas,
               'glpi_tickets.type' => $tipos_selecionados,
               'glpi_tickets.status' => [Ticket::SOLVED, Ticket::CLOSED],
               ['glpi_tickets.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_tickets.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_tickets_solucionados = count($iterator_tickets_solucionados);
         
         $iterator_tickets_anterior = $DB->request([
            'SELECT' => ['glpi_tickets.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_tickets',
            'LEFT JOIN' => [
               'glpi_tickets_users' => [
                  'ON' => [
                     'glpi_tickets_users' => 'tickets_id',
                     'glpi_tickets' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_tickets_users.users_id' => $user_id,
               'glpi_tickets_users.type' => CommonITILActor::ASSIGN,
               'glpi_tickets.is_deleted' => 0,
               'glpi_tickets.entities_id' => $entidades_selecionadas,
               'glpi_tickets.type' => $tipos_selecionados,
               ['glpi_tickets.date' => ['>=', $data_inicio_anterior . ' 00:00:00']],
               ['glpi_tickets.date' => ['<=', $data_fim_anterior . ' 23:59:59']]
            ]
         ]);
         $total_tickets_anterior = count($iterator_tickets_anterior);
         
         // Consulta de changes com filtro de entidade
         $iterator_changes = $DB->request([
            'SELECT' => ['glpi_changes.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_changes',
            'LEFT JOIN' => [
               'glpi_changes_users' => [
                  'ON' => [
                     'glpi_changes_users' => 'changes_id',
                     'glpi_changes' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_changes_users.users_id' => $user_id,
               'glpi_changes_users.type' => CommonITILActor::ASSIGN,
               'glpi_changes.is_deleted' => 0,
               'glpi_changes.entities_id' => $entidades_selecionadas,
               ['glpi_changes.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_changes.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_changes = count($iterator_changes);
         
         $iterator_changes_solucionados = $DB->request([
            'SELECT' => ['glpi_changes.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_changes',
            'LEFT JOIN' => [
               'glpi_changes_users' => [
                  'ON' => [
                     'glpi_changes_users' => 'changes_id',
                     'glpi_changes' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_changes_users.users_id' => $user_id,
               'glpi_changes_users.type' => CommonITILActor::ASSIGN,
               'glpi_changes.is_deleted' => 0,
               'glpi_changes.entities_id' => $entidades_selecionadas,
               'glpi_changes.status' => [CommonITILObject::SOLVED, CommonITILObject::CLOSED],
               ['glpi_changes.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_changes.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_changes_solucionados = count($iterator_changes_solucionados);
         
         $iterator_changes_anterior = $DB->request([
            'SELECT' => ['glpi_changes.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_changes',
            'LEFT JOIN' => [
               'glpi_changes_users' => [
                  'ON' => [
                     'glpi_changes_users' => 'changes_id',
                     'glpi_changes' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_changes_users.users_id' => $user_id,
               'glpi_changes_users.type' => CommonITILActor::ASSIGN,
               'glpi_changes.is_deleted' => 0,
               'glpi_changes.entities_id' => $entidades_selecionadas,
               ['glpi_changes.date' => ['>=', $data_inicio_anterior . ' 00:00:00']],
               ['glpi_changes.date' => ['<=', $data_fim_anterior . ' 23:59:59']]
            ]
         ]);
         $total_changes_anterior = count($iterator_changes_anterior);
         
         // Consulta de problems com filtro de entidade
         $iterator_problems = $DB->request([
            'SELECT' => ['glpi_problems.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_problems',
            'LEFT JOIN' => [
               'glpi_problems_users' => [
                  'ON' => [
                     'glpi_problems_users' => 'problems_id',
                     'glpi_problems' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_problems_users.users_id' => $user_id,
               'glpi_problems_users.type' => CommonITILActor::ASSIGN,
               'glpi_problems.is_deleted' => 0,
               'glpi_problems.entities_id' => $entidades_selecionadas,
               ['glpi_problems.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_problems.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_problems = count($iterator_problems);
         
         $iterator_problems_solucionados = $DB->request([
            'SELECT' => ['glpi_problems.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_problems',
            'LEFT JOIN' => [
               'glpi_problems_users' => [
                  'ON' => [
                     'glpi_problems_users' => 'problems_id',
                     'glpi_problems' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_problems_users.users_id' => $user_id,
               'glpi_problems_users.type' => CommonITILActor::ASSIGN,
               'glpi_problems.is_deleted' => 0,
               'glpi_problems.entities_id' => $entidades_selecionadas,
               'glpi_problems.status' => [CommonITILObject::SOLVED, CommonITILObject::CLOSED],
               ['glpi_problems.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_problems.date' => ['<=', $data_fim . ' 23:59:59']]
            ]
         ]);
         $total_problems_solucionados = count($iterator_problems_solucionados);
         
         $iterator_problems_anterior = $DB->request([
            'SELECT' => ['glpi_problems.id'],
            'DISTINCT' => true,
            'FROM' => 'glpi_problems',
            'LEFT JOIN' => [
               'glpi_problems_users' => [
                  'ON' => [
                     'glpi_problems_users' => 'problems_id',
                     'glpi_problems' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_problems_users.users_id' => $user_id,
               'glpi_problems_users.type' => CommonITILActor::ASSIGN,
               'glpi_problems.is_deleted' => 0,
               'glpi_problems.entities_id' => $entidades_selecionadas,
               ['glpi_problems.date' => ['>=', $data_inicio_anterior . ' 00:00:00']],
               ['glpi_problems.date' => ['<=', $data_fim_anterior . ' 23:59:59']]
            ]
         ]);
         $total_problems_anterior = count($iterator_problems_anterior);
         
         // Consulta SLA com filtros
         $sql_sla = "SELECT 
                        AVG(CASE 
                           WHEN t.takeintoaccountdate IS NOT NULL AND t.date IS NOT NULL 
                           THEN TIMESTAMPDIFF(SECOND, t.date, t.takeintoaccountdate) 
                           ELSE NULL 
                        END) as tempo_inicio,
                        AVG(CASE 
                           WHEN t.solvedate IS NOT NULL AND t.takeintoaccountdate IS NOT NULL 
                           THEN TIMESTAMPDIFF(SECOND, t.takeintoaccountdate, t.solvedate) 
                           ELSE NULL 
                        END) as tempo_solucao,
                        AVG(CASE 
                           WHEN t.waiting_duration IS NOT NULL AND t.waiting_duration > 0 
                           THEN t.waiting_duration 
                           ELSE 0 
                        END) as tempo_pausado,
                        COUNT(CASE 
                           WHEN t.takeintoaccountdate IS NOT NULL 
                           THEN 1 
                           ELSE NULL 
                        END) as total_com_inicio,
                        COUNT(CASE 
                           WHEN t.solvedate IS NOT NULL 
                           THEN 1 
                           ELSE NULL 
                        END) as total_solucionados
                     FROM glpi_tickets t
                     INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id
                     WHERE tu.users_id = " . intval($user_id) . "
                     AND tu.type = 2
                     AND t.is_deleted = 0
                     AND t.entities_id IN ($entidades_string)
                     AND t.type IN ($tipos_string)
                     AND t.date >= '" . $data_inicio . " 00:00:00'
                     AND t.date <= '" . $data_fim . " 23:59:59'";
         
         $result_sla = $DB->query($sql_sla);
         $sla_data = null;
         $tempo_inicio_minutos = 0;
         $tempo_solucao_minutos = 0;
         $tempo_pausado_minutos = 0;
         
         if ($result_sla && $result_sla->num_rows > 0) {
            $sla_data = $result_sla->fetch_assoc();
            
            if ($sla_data['tempo_inicio'] !== null && $sla_data['total_com_inicio'] > 0) {
               $tempo_inicio_minutos = round($sla_data['tempo_inicio'] / 60, 1);
            }
            
            if ($sla_data['tempo_solucao'] !== null && $sla_data['total_solucionados'] > 0) {
               $tempo_solucao_minutos = round($sla_data['tempo_solucao'] / 60, 1);
            }
            
            if ($sla_data['tempo_pausado'] !== null) {
               $tempo_pausado_minutos = round($sla_data['tempo_pausado'] / 60, 1);
            }
         }
         
         $perc_tickets = $total_tickets > 0 ? round(($total_tickets_solucionados / $total_tickets) * 100, 1) : 0;
         $perc_changes = $total_changes > 0 ? round(($total_changes_solucionados / $total_changes) * 100, 1) : 0;
         $perc_problems = $total_problems > 0 ? round(($total_problems_solucionados / $total_problems) * 100, 1) : 0;
         
         $var_tickets = $total_tickets_anterior > 0 ? round((($total_tickets - $total_tickets_anterior) / $total_tickets_anterior) * 100, 1) : 0;
         $var_changes = $total_changes_anterior > 0 ? round((($total_changes - $total_changes_anterior) / $total_changes_anterior) * 100, 1) : 0;
         $var_problems = $total_problems_anterior > 0 ? round((($total_problems - $total_problems_anterior) / $total_problems_anterior) * 100, 1) : 0;
         
         $dados_relatorio[] = [
            'usuario' => $user->fields['name'],
            'user_id' => $user_id,
            'tickets_total' => $total_tickets,
            'tickets_solucionados' => $total_tickets_solucionados,
            'tickets_percentual' => $perc_tickets,
            'tickets_anterior' => $total_tickets_anterior,
            'tickets_variacao' => $var_tickets,
            'changes_total' => $total_changes,
            'changes_solucionados' => $total_changes_solucionados,
            'changes_percentual' => $perc_changes,
            'changes_anterior' => $total_changes_anterior,
            'changes_variacao' => $var_changes,
            'problems_total' => $total_problems,
            'problems_solucionados' => $total_problems_solucionados,
            'problems_percentual' => $perc_problems,
            'problems_anterior' => $total_problems_anterior,
            'problems_variacao' => $var_problems,
            'total_geral' => $total_tickets + $total_changes + $total_problems,
            'sla_tempo_inicio' => $tempo_inicio_minutos,
            'sla_tempo_solucao' => $tempo_solucao_minutos,
            'sla_tempo_pausado' => $tempo_pausado_minutos
         ];
      }
      
      // NOVOS GRAFICOS - TEMPO DE PRIMEIRA RESPOSTA
      $sql_primeira_resposta = "SELECT 
                                   u.name as tecnico,
                                   AVG(CASE 
                                      WHEN t.takeintoaccountdate IS NOT NULL AND t.date IS NOT NULL 
                                      THEN TIMESTAMPDIFF(HOUR, t.date, t.takeintoaccountdate) 
                                      ELSE NULL 
                                   END) as tempo_medio_horas,
                                   COUNT(CASE 
                                      WHEN t.takeintoaccountdate IS NOT NULL 
                                      THEN 1 
                                      ELSE NULL 
                                   END) as total_com_resposta,
                                   COUNT(t.id) as total_tickets
                                FROM glpi_tickets t
                                INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                                INNER JOIN glpi_users u ON u.id = tu.users_id
                                WHERE tu.users_id IN (" . implode(',', array_map('intval', $usuarios_selecionados)) . ")
                                AND t.is_deleted = 0
                                AND t.entities_id IN ($entidades_string)
                                AND t.type IN ($tipos_string)
                                AND t.date >= '" . $data_inicio . " 00:00:00'
                                AND t.date <= '" . $data_fim . " 23:59:59'
                                GROUP BY tu.users_id, u.name
                                ORDER BY tempo_medio_horas ASC";
      
      $result_primeira_resposta = $DB->query($sql_primeira_resposta);
      if ($result_primeira_resposta) {
         while ($row = $result_primeira_resposta->fetch_assoc()) {
            $taxa_resposta = $row['total_tickets'] > 0 ? round(($row['total_com_resposta'] / $row['total_tickets']) * 100, 1) : 0;
            $dados_tempo_primeira_resposta[] = [
               'tecnico' => $row['tecnico'],
               'tempo_medio_horas' => $row['tempo_medio_horas'] ? round($row['tempo_medio_horas'], 1) : 0,
               'total_com_resposta' => (int)$row['total_com_resposta'],
               'total_tickets' => (int)$row['total_tickets'],
               'taxa_resposta' => $taxa_resposta
            ];
         }
      }
      
      // TAXA DE REINCIDENCIA
      $sql_reincidencia = "SELECT 
                              u.name as tecnico,
                              COUNT(DISTINCT t.id) as total_tickets,
                              COUNT(DISTINCT CASE 
                                 WHEN tt.tickets_id_2 IS NOT NULL 
                                 THEN t.id 
                              END) as tickets_reincidentes,
                              COUNT(DISTINCT tt.tickets_id_2) as total_reincidencias
                           FROM glpi_tickets t
                           INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                           INNER JOIN glpi_users u ON u.id = tu.users_id
                           LEFT JOIN glpi_tickets_tickets tt ON tt.tickets_id_1 = t.id
                           WHERE tu.users_id IN (" . implode(',', array_map('intval', $usuarios_selecionados)) . ")
                           AND t.is_deleted = 0
                           AND t.entities_id IN ($entidades_string)
                           AND t.type IN ($tipos_string)
                           AND t.date >= '" . $data_inicio . " 00:00:00'
                           AND t.date <= '" . $data_fim . " 23:59:59'
                           GROUP BY tu.users_id, u.name
                           ORDER BY tickets_reincidentes DESC";
      
      $result_reincidencia = $DB->query($sql_reincidencia);
      if ($result_reincidencia) {
         while ($row = $result_reincidencia->fetch_assoc()) {
            $taxa_reincidencia = $row['total_tickets'] > 0 ? round(($row['tickets_reincidentes'] / $row['total_tickets']) * 100, 1) : 0;
            $dados_reincidencia[] = [
               'tecnico' => $row['tecnico'],
               'total_tickets' => (int)$row['total_tickets'],
               'tickets_reincidentes' => (int)$row['tickets_reincidentes'],
               'total_reincidencias' => (int)$row['total_reincidencias'],
               'taxa_reincidencia' => $taxa_reincidencia
            ];
         }
      }
      
      // DISTRIBUICAO DE COMPLEXIDADE
      $sql_complexidade = "SELECT 
                              u.name as tecnico,
                              COUNT(CASE WHEN t.priority = 1 THEN 1 END) as muito_baixa,
                              COUNT(CASE WHEN t.priority = 2 THEN 1 END) as baixa,
                              COUNT(CASE WHEN t.priority = 3 THEN 1 END) as media,
                              COUNT(CASE WHEN t.priority = 4 THEN 1 END) as alta,
                              COUNT(CASE WHEN t.priority = 5 THEN 1 END) as muito_alta,
                              COUNT(CASE WHEN t.priority = 6 THEN 1 END) as maior,
                              AVG(t.priority) as complexidade_media,
                              COUNT(t.id) as total_tickets
                           FROM glpi_tickets t
                           INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                           INNER JOIN glpi_users u ON u.id = tu.users_id
                           WHERE tu.users_id IN (" . implode(',', array_map('intval', $usuarios_selecionados)) . ")
                           AND t.is_deleted = 0
                           AND t.entities_id IN ($entidades_string)
                           AND t.type IN ($tipos_string)
                           AND t.date >= '" . $data_inicio . " 00:00:00'
                           AND t.date <= '" . $data_fim . " 23:59:59'
                           GROUP BY tu.users_id, u.name
                           ORDER BY complexidade_media DESC";
      
      $result_complexidade = $DB->query($sql_complexidade);
      if ($result_complexidade) {
         while ($row = $result_complexidade->fetch_assoc()) {
            $dados_complexidade[] = [
               'tecnico' => $row['tecnico'],
               'muito_baixa' => (int)$row['muito_baixa'],
               'baixa' => (int)$row['baixa'],
               'media' => (int)$row['media'],
               'alta' => (int)$row['alta'],
               'muito_alta' => (int)$row['muito_alta'],
               'maior' => (int)$row['maior'],
               'complexidade_media' => $row['complexidade_media'] ? round($row['complexidade_media'], 2) : 0,
               'total_tickets' => (int)$row['total_tickets']
            ];
         }
      }
      
      // PADRAO DE TRABALHO POR TECNICO
      foreach ($usuarios_selecionados as $user_id) {
         $user = new User();
         $user->getFromDB($user_id);
         
         $sql_padrao_trabalho = "SELECT 
                                    HOUR(t.date) as hora,
                                    COUNT(t.id) as total_tickets
                                 FROM glpi_tickets t
                                 INNER JOIN glpi_tickets_users tu ON tu.tickets_id = t.id AND tu.type = 2
                                 WHERE tu.users_id = " . intval($user_id) . "
                                 AND t.is_deleted = 0
                                 AND t.entities_id IN ($entidades_string)
                                 AND t.type IN ($tipos_string)
                                 AND t.date >= '" . $data_inicio . " 00:00:00'
                                 AND t.date <= '" . $data_fim . " 23:59:59'
                                 GROUP BY HOUR(t.date)
                                 ORDER BY hora";
         
         $result_padrao = $DB->query($sql_padrao_trabalho);
         $padrao_horas = array_fill(0, 24, 0);
         
         if ($result_padrao) {
            while ($row = $result_padrao->fetch_assoc()) {
               $padrao_horas[(int)$row['hora']] = (int)$row['total_tickets'];
            }
         }
         
         $dados_padrao_trabalho[] = [
            'tecnico' => $user->fields['name'],
            'user_id' => $user_id,
            'dados_horas' => $padrao_horas,
            'total_geral' => array_sum($padrao_horas)
         ];
      }
      
      // TAXA DE ESCALACAO
      $sql_escalacao = "SELECT 
                           u.name as tecnico,
                           COUNT(DISTINCT t.id) as total_tickets,
                           COUNT(DISTINCT CASE 
                              WHEN tu2.users_id != tu1.users_id AND tu2.id > tu1.id 
                              THEN t.id 
                           END) as tickets_escalados
                        FROM glpi_tickets t
                        INNER JOIN glpi_tickets_users tu1 ON tu1.tickets_id = t.id AND tu1.type = 2
                        INNER JOIN glpi_users u ON u.id = tu1.users_id
                        LEFT JOIN glpi_tickets_users tu2 ON tu2.tickets_id = t.id AND tu2.type = 2 AND tu2.id > tu1.id
                        WHERE tu1.users_id IN (" . implode(',', array_map('intval', $usuarios_selecionados)) . ")
                        AND t.is_deleted = 0
                        AND t.entities_id IN ($entidades_string)
                        AND t.type IN ($tipos_string)
                        AND t.date >= '" . $data_inicio . " 00:00:00'
                        AND t.date <= '" . $data_fim . " 23:59:59'
                        GROUP BY tu1.users_id, u.name
                        ORDER BY tickets_escalados DESC";
      
      $result_escalacao = $DB->query($sql_escalacao);
      if ($result_escalacao) {
         while ($row = $result_escalacao->fetch_assoc()) {
            $taxa_escalacao = $row['total_tickets'] > 0 ? round(($row['tickets_escalados'] / $row['total_tickets']) * 100, 1) : 0;
            $dados_escalacao[] = [
               'tecnico' => $row['tecnico'],
               'total_tickets' => (int)$row['total_tickets'],
               'tickets_escalados' => (int)$row['tickets_escalados'],
               'taxa_escalacao' => $taxa_escalacao
            ];
         }
      }
      
      // DADOS ADICIONAIS PARA ANALISES AVANCADAS (mantendo os existentes)
      
      // Analise de Grupos com filtros
      $sql_grupos = "SELECT 
                        g.name as grupo,
                        COUNT(DISTINCT t.id) as total_tickets,
                        COUNT(DISTINCT CASE WHEN t.status IN (5,6) THEN t.id END) as tickets_resolvidos,
                        AVG(CASE 
                           WHEN t.solvedate IS NOT NULL AND t.date IS NOT NULL 
                           THEN TIMESTAMPDIFF(HOUR, t.date, t.solvedate)
                           ELSE NULL 
                        END) as tempo_medio_resolucao,
                        COUNT(DISTINCT tu1.users_id) as tecnicos_envolvidos,
                        COUNT(DISTINCT CASE 
                           WHEN gt2.groups_id != g.id 
                           THEN t.id 
                        END) as tickets_colaborativos
                     FROM glpi_groups g
                     LEFT JOIN glpi_groups_tickets gt ON gt.groups_id = g.id AND gt.type = 2
                     LEFT JOIN glpi_tickets t ON t.id = gt.tickets_id 
                        AND t.is_deleted = 0 
                        AND t.entities_id IN ($entidades_string)
                        AND t.type IN ($tipos_string)
                        AND t.date >= '" . $data_inicio . " 00:00:00' 
                        AND t.date <= '" . $data_fim . " 23:59:59'
                     LEFT JOIN glpi_tickets_users tu1 ON tu1.tickets_id = t.id AND tu1.type = 2
                     LEFT JOIN glpi_groups_tickets gt2 ON gt2.tickets_id = t.id AND gt2.type = 2
                     WHERE g.is_assign = 1
                     GROUP BY g.id, g.name
                     HAVING total_tickets > 0
                     ORDER BY tickets_resolvidos DESC
                     LIMIT 10";
      
      $result_grupos = $DB->query($sql_grupos);
      if ($result_grupos) {
         while ($row = $result_grupos->fetch_assoc()) {
            $eficiencia = $row['total_tickets'] > 0 ? round(($row['tickets_resolvidos'] / $row['total_tickets']) * 100, 1) : 0;
            $colaboracao = $row['total_tickets'] > 0 ? round(($row['tickets_colaborativos'] / $row['total_tickets']) * 100, 1) : 0;
            
            $dados_grupos_analise[] = [
               'grupo' => $row['grupo'],
               'total_tickets' => (int)$row['total_tickets'],
               'tickets_resolvidos' => (int)$row['tickets_resolvidos'],
               'eficiencia' => $eficiencia,
               'tempo_medio' => $row['tempo_medio_resolucao'] ? round($row['tempo_medio_resolucao'], 1) : 0,
               'tecnicos_envolvidos' => (int)$row['tecnicos_envolvidos'],
               'colaboracao' => $colaboracao
            ];
         }
      }
      
      // Analise de Categorias com filtros - consulta oficial GLPI
      $sql_categorias = "SELECT 
                           COALESCE(ic.name, 'Sem categoria') as categoria,
                           COUNT(DISTINCT t.id) as total_tickets,
                           COUNT(DISTINCT CASE WHEN t.status IN (5,6) THEN t.id END) as tickets_resolvidos,
                           AVG(CASE 
                              WHEN t.solvedate IS NOT NULL AND t.date IS NOT NULL 
                              THEN TIMESTAMPDIFF(HOUR, t.date, t.solvedate) 
                              ELSE NULL 
                           END) as tempo_medio_resolucao,
                           COUNT(DISTINCT tu.users_id) as tecnicos_especializados,
                           AVG(COALESCE(t.urgency, 3)) as urgencia_media,
                           AVG(COALESCE(t.impact, 3)) as impacto_medio
                        FROM glpi_tickets t
                        INNER JOIN glpi_tickets_users tu ON (tu.tickets_id = t.id AND tu.type = 2)
                        LEFT JOIN glpi_itilcategories ic ON (ic.id = t.itilcategories_id)
                        WHERE t.is_deleted = 0 
                           AND t.entities_id IN ($entidades_string)
                           AND t.type IN ($tipos_string)
                           AND t.date >= '" . $data_inicio . " 00:00:00' 
                           AND t.date <= '" . $data_fim . " 23:59:59'
                           AND tu.users_id IN (" . implode(',', array_map('intval', $usuarios_selecionados)) . ")
                        GROUP BY COALESCE(ic.id, 0), COALESCE(ic.name, 'Sem categoria')
                        HAVING total_tickets > 0
                        ORDER BY tempo_medio_resolucao DESC
                        LIMIT 15";
      
      $result_categorias = $DB->query($sql_categorias);
      if ($result_categorias) {
         while ($row = $result_categorias->fetch_assoc()) {
            $eficiencia = $row['total_tickets'] > 0 ? round(($row['tickets_resolvidos'] / $row['total_tickets']) * 100, 1) : 0;
            $complexidade = round(($row['urgencia_media'] + $row['impacto_medio']) / 2, 1);
            
            $dados_categorias_analise[] = [
               'categoria' => $row['categoria'],
               'total_tickets' => (int)$row['total_tickets'],
               'tickets_resolvidos' => (int)$row['tickets_resolvidos'],
               'eficiencia' => $eficiencia,
               'tempo_medio' => $row['tempo_medio_resolucao'] ? round($row['tempo_medio_resolucao'], 1) : 0,
               'tecnicos_especializados' => (int)$row['tecnicos_especializados'],
               'complexidade' => $complexidade
            ];
         }
      }
      
      // Evolucao temporal com filtros
      if (!empty($usuarios_selecionados)) {
         $start = new DateTime($data_inicio);
         $end = new DateTime($data_fim);
         $interval = new DateInterval('P1D');
         $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
         
         foreach ($usuarios_selecionados as $user_id) {
            $user = new User();
            $user->getFromDB($user_id);
            
            $dados_usuario = [
               'user_id' => $user_id,
               'usuario' => $user->fields['name'],
               'aberturas' => [],
               'fechamentos' => []
            ];
            
            foreach ($period as $date) {
               $dia = $date->format('Y-m-d');
               
               $sql_aberturas = "SELECT COUNT(DISTINCT t.id) as total
                                FROM glpi_tickets t
                                LEFT JOIN glpi_tickets_users tu ON tu.tickets_id = t.id
                                WHERE tu.users_id = " . intval($user_id) . "
                                AND tu.type = 2
                                AND t.is_deleted = 0
                                AND t.entities_id IN ($entidades_string)
                                AND t.type IN ($tipos_string)
                                AND DATE(t.date) = '$dia'";
               
               $result_aberturas = $DB->query($sql_aberturas);
               $total_aberturas = 0;
               if ($result_aberturas && $row = $result_aberturas->fetch_assoc()) {
                  $total_aberturas = (int)$row['total'];
               }
               
               $sql_fechamentos = "SELECT COUNT(DISTINCT t.id) as total
                                  FROM glpi_tickets t
                                  LEFT JOIN glpi_tickets_users tu ON tu.tickets_id = t.id
                                  WHERE tu.users_id = " . intval($user_id) . "
                                  AND tu.type = 2
                                  AND t.is_deleted = 0
                                  AND t.entities_id IN ($entidades_string)
                                  AND t.type IN ($tipos_string)
                                  AND t.status IN (5, 6)
                                  AND (DATE(t.solvedate) = '$dia' OR DATE(t.closedate) = '$dia')";
               
               $result_fechamentos = $DB->query($sql_fechamentos);
               $total_fechamentos = 0;
               if ($result_fechamentos && $row = $result_fechamentos->fetch_assoc()) {
                  $total_fechamentos = (int)$row['total'];
               }
               
               $dados_usuario['aberturas'][] = $total_aberturas;
               $dados_usuario['fechamentos'][] = $total_fechamentos;
            }
            
            $dados_evolucao_temporal[] = $dados_usuario;
         }
         
         $start = new DateTime($data_inicio);
         $end = new DateTime($data_fim);
         $interval = new DateInterval('P1D');
         $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
         $labels_evolucao = [];
         foreach ($period as $date) {
            $labels_evolucao[] = $date->format('d/m');
         }
      }
      
      // Heatmap com filtros
      if (!empty($usuarios_selecionados)) {
         $start = new DateTime($data_inicio);
         $end = new DateTime($data_fim);
         $interval = new DateInterval('P1D');
         $period = new DatePeriod($start, $interval, $end->modify('+1 day'));
         
         $usuarios_ids_string = implode(',', array_map('intval', $usuarios_selecionados));
         
         foreach ($period as $date) {
            $dia = $date->format('Y-m-d');
            $dia_semana_num = (int)$date->format('w');
            
            $sql_heatmap_dia = "SELECT 
                                   HOUR(t.date) as hora,
                                   COUNT(DISTINCT t.id) as total
                                FROM glpi_tickets t
                                LEFT JOIN glpi_tickets_users tu ON tu.tickets_id = t.id
                                WHERE tu.users_id IN ($usuarios_ids_string)
                                AND tu.type = 2
                                AND t.is_deleted = 0
                                AND t.entities_id IN ($entidades_string)
                                AND t.type IN ($tipos_string)
                                AND DATE(t.date) = '$dia'
                                GROUP BY HOUR(t.date)";
            
            $result_heatmap_dia = $DB->query($sql_heatmap_dia);
            
            $dados_hora = array_fill(0, 24, 0);
            
            if ($result_heatmap_dia) {
               while ($row = $result_heatmap_dia->fetch_assoc()) {
                  $dados_hora[(int)$row['hora']] = (int)$row['total'];
               }
            }
            
            $matriz_dia = [];
            for ($hora = 0; $hora < 24; $hora++) {
               $matriz_dia[] = [
                  'hora' => $hora,
                  'dia' => $dia_semana_num,
                  'total' => $dados_hora[$hora]
               ];
            }
            
            $dados_heatmap[] = [
               'data' => $dia,
               'data_formatada' => $date->format('d/m/Y'),
               'dia_semana' => $dia_semana_num,
               'dia_semana_nome' => $date->format('l'),
               'matriz' => $matriz_dia
            ];
         }
      }
      
      // Funil com filtros
      if (!empty($usuarios_selecionados)) {
         $status_counts = [
            'novo' => 0,
            'atendimento' => 0,
            'pendente' => 0,
            'solucionado' => 0,
            'fechado' => 0
         ];
         
         $tickets_por_status = $DB->request([
            'SELECT' => ['glpi_tickets.status', new \QueryExpression('COUNT(DISTINCT glpi_tickets.id) as total')],
            'FROM' => 'glpi_tickets',
            'LEFT JOIN' => [
               'glpi_tickets_users' => [
                  'ON' => [
                     'glpi_tickets_users' => 'tickets_id',
                     'glpi_tickets' => 'id'
                  ]
               ]
            ],
            'WHERE' => [
               'glpi_tickets_users.users_id' => $usuarios_selecionados,
               'glpi_tickets_users.type' => CommonITILActor::ASSIGN,
               'glpi_tickets.is_deleted' => 0,
               'glpi_tickets.entities_id' => $entidades_selecionadas,
               'glpi_tickets.type' => $tipos_selecionados,
               ['glpi_tickets.date' => ['>=', $data_inicio . ' 00:00:00']],
               ['glpi_tickets.date' => ['<=', $data_fim . ' 23:59:59']]
            ],
            'GROUPBY' => 'glpi_tickets.status'
         ]);
         
         foreach ($tickets_por_status as $row) {
            switch ($row['status']) {
               case Ticket::INCOMING:
                  $status_counts['novo'] = $row['total'];
                  break;
               case Ticket::ASSIGNED:
                  $status_counts['atendimento'] = $row['total'];
                  break;
               case Ticket::WAITING:
                  $status_counts['pendente'] = $row['total'];
                  break;
               case Ticket::SOLVED:
                  $status_counts['solucionado'] = $row['total'];
                  break;
               case Ticket::CLOSED:
                  $status_counts['fechado'] = $row['total'];
                  break;
            }
         }
         
         $dados_funil = [
            ['status' => 'Novo', 'total' => $status_counts['novo']],
            ['status' => 'Em Atendimento', 'total' => $status_counts['atendimento']],
            ['status' => 'Pendente', 'total' => $status_counts['pendente']],
            ['status' => 'Solucionado', 'total' => $status_counts['solucionado']],
            ['status' => 'Fechado', 'total' => $status_counts['fechado']]
         ];
      }
   }
}

// Consulta de usuarios ativos
$usuarios = [];
$users_query = $DB->request([
   'SELECT' => ['glpi_users.id', 'glpi_users.name', 'glpi_users.realname', 'glpi_users.firstname', 'glpi_users.phone', 'glpi_profiles.name as profile_name'],
   'FROM' => 'glpi_users',
   'LEFT JOIN' => [
      'glpi_profiles_users' => [
         'ON' => [
            'glpi_profiles_users' => 'users_id',
            'glpi_users' => 'id'
         ]
      ],
      'glpi_profiles' => [
         'ON' => [
            'glpi_profiles' => 'id',
            'glpi_profiles_users' => 'profiles_id'
         ]
      ]
   ],
   'WHERE' => [
      'glpi_users.is_active' => 1,
      'glpi_users.is_deleted' => 0,
      'OR' => [
         ['glpi_profiles.name' => ['LIKE', '[Função]%']],
         ['glpi_profiles.name' => 'Super-Admin']
      ]
   ],
   'GROUPBY' => 'glpi_users.id',
   'ORDER' => 'glpi_users.name ASC'
]);

foreach ($users_query as $usuario) {
   $nome_completo = trim($usuario['firstname'] . ' ' . $usuario['realname']);
   $nome_display = !empty($nome_completo) ? $nome_completo : $usuario['name'];
   $usuarios[] = [
      'id' => $usuario['id'],
      'name' => $nome_display,
      'username' => $usuario['name'],
      'profile' => $usuario['profile_name'] ?? 'Sem perfil',
      'phone' => $usuario['phone'] ?? ''
   ];
}

// Consulta de entidades ativas com permissao do usuario
$entidades = [];

// Usar a classe Entity do GLPI para respeitar permissoes de visibilidade
$entity = new Entity();
$entities_list = $entity->find([
   'ORDER' => 'completename ASC'
]);

// Filtrar apenas entidades que o usuario tem acesso
foreach ($entities_list as $entidade) {
   // Verificar se o usuario tem acesso a entidade
   if (Entity::canView() && Session::haveAccessToEntity($entidade['id'])) {
      $nome_original = !empty($entidade['completename']) ? $entidade['completename'] : $entidade['name'];
      $nome_limpo = str_replace('&#62;', '>', $nome_original);
      
      $entidades[] = [
         'id' => $entidade['id'],
         'name' => $nome_limpo
      ];
   }
}

// Fallback caso nao encontre entidades com permissao, buscar diretamente
if (empty($entidades)) {
   $entities_query = $DB->request([
      'SELECT' => ['id', 'name', 'completename'],
      'FROM' => 'glpi_entities',
      'ORDER' => 'completename ASC'
   ]);
   
   foreach ($entities_query as $entidade) {
      $nome_original = !empty($entidade['completename']) ? $entidade['completename'] : $entidade['name'];
      $nome_limpo = str_replace('&#62;', '>', $nome_original);
      
      $entidades[] = [
         'id' => $entidade['id'],
         'name' => $nome_limpo
      ];
   }
}

Html::header(
   __("Relatórios Comparativos", "relatorio"),
   $_SERVER["PHP_SELF"],
   "tools", 
   "pluginrelatorioMenu"
);

?>

<style>
<?php
// Carregar CSS inline
$css_content = file_get_contents(__DIR__ . '/css/relatorio.css');
echo $css_content;
?>
</style>

<!-- Usar html2pdf.js que integra html2canvas + jsPDF -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<style id="relatorio-inline-css">
<?php
$css_content = file_get_contents(__DIR__ . '/css/relatorio.css');
echo $css_content;
?>
</style>

<div class='relatorio-container'>
   <div class='form-section-accordion'>
      <div class='accordion-header' id='filtrosHeader'>
         <h3><i class='fas fa-filter'></i> Filtros de Pesquisa</h3>
         <div class='accordion-summary'>
            <span id='summary-tecnicos'></span>
            <span id='summary-entidades'></span>
            <span id='summary-tipos'></span>
         </div>
         <i class='fas fa-chevron-down accordion-icon'></i>
      </div>
      <div class='accordion-content' id='filtrosContent'>
         <form method='post' action='<?php echo $_SERVER["PHP_SELF"]; ?>' id='formRelatorio'>
            <div class='form-grid'>
               <div class='form-group'>
                  <label for='usuarios'>Técnicos <span class='required'>*</span>:</label>
                  <select class='usuarios-select' id='usuarios' name='usuarios[]' multiple='multiple' required>
                     <?php foreach ($usuarios as $usuario): ?>
                        <option value='<?php echo $usuario['id']; ?>' 
                           data-profile='<?php echo htmlspecialchars($usuario['profile']); ?>'
                           data-username='<?php echo htmlspecialchars($usuario['username']); ?>'
                           <?php echo in_array($usuario['id'], $usuarios_selecionados) ? 'selected' : ''; ?>>
                           <?php echo htmlspecialchars($usuario['name']); ?>
                        </option>
                     <?php endforeach; ?>
                  </select>
                  <small class='help-text selection-count'>
                     <i class='fas fa-info-circle'></i>
                     <span id='count-usuarios'>0 técnicos selecionados</span>
                  </small>
               </div>
               
               <div class='form-group has-all-entities'>
                  <label for='entidades'>Entidades:</label>
                  <div class='entity-controls'>
                     <button type='button' id='btn-todas-entidades' class='btn-entity-control active'>Todas</button>
                     <button type='button' id='btn-limpar-entidades' class='btn-entity-control'>Nenhuma</button>
                  </div>
                  <select class='entidades-select' id='entidades' name='entidades[]' multiple='multiple'>
                     <?php foreach ($entidades as $entidade): ?>
                        <option value='<?php echo $entidade['id']; ?>' selected>
                           <?php echo htmlspecialchars($entidade['name']); ?>
                        </option>
                     <?php endforeach; ?>
                  </select>
                  <small class='help-text selection-count'>
                     <i class='fas fa-info-circle'></i>
                     <span id='count-entidades'><?php echo count($entidades); ?> entidades selecionadas</span>
                  </small>
               </div>
               
               <div class='form-group'>
                  <label for='tipos'>Tipos (Tickets) <span class='required'>*</span>:</label>
                  <select class='tipos-select' id='tipos' name='tipos[]' multiple='multiple' required>
                     <option value='1' <?php echo in_array('1', $tipos_selecionados) ? 'selected' : ''; ?>>Incidente</option>
                     <option value='2' <?php echo in_array('2', $tipos_selecionados) ? 'selected' : ''; ?>>Requisição</option>
                  </select>
                  <small class='help-text selection-count'>
                     <i class='fas fa-info-circle'></i>
                     <span id='count-tipos'>2 tipos selecionados</span>
                  </small>
               </div>
               
               <div class='form-group'>
                  <label for='data_inicio'>Data Início <span class='required'>*</span>:</label>
                  <input type='date' name='data_inicio' id='data_inicio' 
                         value='<?php echo htmlspecialchars($data_inicio); ?>' required>
               </div>
               
               <div class='form-group'>
                  <label for='data_fim'>Data Fim <span class='required'>*</span>:</label>
                  <input type='date' name='data_fim' id='data_fim' 
                         value='<?php echo htmlspecialchars($data_fim); ?>' required>
               </div>
            </div>
            
            <div class='btn-container'>
               <input type='hidden' name='_glpi_csrf_token' value='<?php echo Session::getNewCSRFToken(); ?>'>
               <button type='submit' name='gerar_relatorio' class='btn-gerar'>
                  <i class='fas fa-chart-line'></i> Consultar Banco de Dados
               </button>
               <button type='button' id='btn-exportar-pdf' class='btn-exportar'>
                  <i class='fas fa-file-pdf'></i> Exportar para PDF
               </button>
            </div>
         </form>
      </div>
   </div>

   <?php if (!empty($dados_relatorio)): ?>
   <?php
   $total_geral_tickets = array_sum(array_column($dados_relatorio, 'tickets_total'));
   $total_geral_tickets_solucionados = array_sum(array_column($dados_relatorio, 'tickets_solucionados'));
   $total_geral_changes = array_sum(array_column($dados_relatorio, 'changes_total'));
   $total_geral_changes_solucionados = array_sum(array_column($dados_relatorio, 'changes_solucionados'));
   $total_geral_problems = array_sum(array_column($dados_relatorio, 'problems_total'));
   $total_geral_problems_solucionados = array_sum(array_column($dados_relatorio, 'problems_solucionados'));
   $total_itens = $total_geral_tickets + $total_geral_changes + $total_geral_problems;
   
   $total_anterior_tickets = array_sum(array_column($dados_relatorio, 'tickets_anterior'));
   $total_anterior_changes = array_sum(array_column($dados_relatorio, 'changes_anterior'));
   $total_anterior_problems = array_sum(array_column($dados_relatorio, 'problems_anterior'));
   
   $var_geral_tickets = $total_anterior_tickets > 0 ? round((($total_geral_tickets - $total_anterior_tickets) / $total_anterior_tickets) * 100, 1) : 0;
   $var_geral_changes = $total_anterior_changes > 0 ? round((($total_geral_changes - $total_anterior_changes) / $total_anterior_changes) * 100, 1) : 0;
   $var_geral_problems = $total_anterior_problems > 0 ? round((($total_geral_problems - $total_anterior_problems) / $total_anterior_problems) * 100, 1) : 0;
   
   $perc_geral_tickets = $total_geral_tickets > 0 ? round(($total_geral_tickets_solucionados / $total_geral_tickets) * 100, 1) : 0;
   $perc_geral_changes = $total_geral_changes > 0 ? round(($total_geral_changes_solucionados / $total_geral_changes) * 100, 1) : 0;
   $perc_geral_problems = $total_geral_problems > 0 ? round(($total_geral_problems_solucionados / $total_geral_problems) * 100, 1) : 0;
   
   $dias_periodo = (strtotime($data_fim) - strtotime($data_inicio)) / (60 * 60 * 24) + 1;
   $media_diaria_tickets = $dias_periodo > 0 ? round($total_geral_tickets / $dias_periodo, 1) : 0;
   
   $media_equipe = count($dados_relatorio) > 0 ? round($total_itens / count($dados_relatorio), 1) : 0;
   
   $ranking = $dados_relatorio;
   usort($ranking, function($a, $b) {
      return $b['total_geral'] - $a['total_geral'];
   });
   
   // Criar texto resumido das entidades selecionadas
   $total_entidades_disponiveis = count($entidades);
   $total_entidades_selecionadas = count($entidades_selecionadas);

   if ($total_entidades_selecionadas >= $total_entidades_disponiveis) {
      $entidades_texto = "TODAS AS ENTIDADES (" . $total_entidades_selecionadas . ")";
   } elseif ($total_entidades_selecionadas > 5) {
      $entidades_texto = $total_entidades_selecionadas . " ENTIDADES SELECIONADAS";
   } else {
      // Mostrar nomes apenas se forem poucas
      $nomes_entidades = [];
      foreach ($entidades_selecionadas as $ent_id) {
         foreach ($entidades as $entidade) {
            if ($entidade['id'] == $ent_id) {
               $nomes_entidades[] = $entidade['name'];
               break;
            }
         }
      }
      $entidades_texto = implode(', ', $nomes_entidades);
   }
   
   // Criar string com tipos selecionados
   $tipos_texto = [];
   if (in_array('1', $tipos_selecionados)) $tipos_texto[] = 'Incidentes';
   if (in_array('2', $tipos_selecionados)) $tipos_texto[] = 'Requisições';
   $tipos_string = implode(' e ', $tipos_texto);
   ?>
   
   <div class='results-section' id='conteudo-relatorio'>
      <div class='periodo-info'>
         <div>
            <i class='fas fa-calendar-alt'></i>
            <strong>Período analisado:</strong> 
            <?php echo date('d/m/Y', strtotime($data_inicio)); ?> até 
            <?php echo date('d/m/Y', strtotime($data_fim)); ?>
            (<?php echo $dias_periodo; ?> dias - Média diária: <?php echo $media_diaria_tickets; ?> tickets)
         </div>
         <div class='periodo-anterior-info'>
            <strong>Comparação com período anterior:</strong> 
            <?php echo date('d/m/Y', strtotime($data_inicio_anterior)); ?> até 
            <?php echo date('d/m/Y', strtotime($data_fim_anterior)); ?>
         </div>
         <div style='font-size: 12px; margin-top: 8px;'>
            <strong>Filtros aplicados:</strong> 
            Entidades: <?php echo $entidades_texto; ?> | 
            Tipos de Tickets: <?php echo $tipos_string; ?>
         </div>
      </div>
      
      <h3>Resumo Executivo - KPIs Principais</h3>
      <div class='info-box'>
         <strong>Métricas calculadas:</strong> Dados extraídos das tabelas glpi_tickets, glpi_changes, glpi_problems e suas relações com glpi_users através de glpi_tickets_users, glpi_changes_users e glpi_problems_users (type=2 para técnicos responsáveis). Filtrado por entidades e tipos selecionados.
      </div>
      <div class='stats-grid'>
         <div class='stat-group'>
            <div class='stat-group-title'><i class='fas fa-ticket-alt'></i> Tickets (<?php echo $tipos_string; ?>)</div>
            <div class='stat-row'>
               <span class='stat-label'>Total Abertos</span>
               <span class='stat-value primary'>
                  <?php echo $total_geral_tickets; ?>
                  <?php 
                  $var_class = $var_geral_tickets > 0 ? 'positive' : ($var_geral_tickets < 0 ? 'negative' : 'neutral');
                  $var_icon = $var_geral_tickets > 0 ? '↑' :
                  ($var_geral_tickets < 0 ? '↓' : '→');
                  ?>
                  <span class='stat-variation <?php echo $var_class; ?>'>
                     <?php echo $var_icon; ?> <?php echo abs($var_geral_tickets); ?>%
                  </span>
               </span>
            </div>
            <div class='stat-row'>
               <span class='stat-label'>Taxa de Resolução</span>
               <span class='stat-value success'>
                  <?php echo $total_geral_tickets_solucionados; ?> resolvidos
                  <span class='stat-percent'>(<?php echo $perc_geral_tickets; ?>%)</span>
               </span>
            </div>
         </div>
         
         <div class='stat-group'>
            <div class='stat-group-title'><i class='fas fa-exchange-alt'></i> Mudanças (Changes)</div>
            <div class='stat-row'>
               <span class='stat-label'>Total Abertas</span>
               <span class='stat-value primary'>
                  <?php echo $total_geral_changes; ?>
                  <?php 
                  $var_class = $var_geral_changes > 0 ? 'positive' : ($var_geral_changes < 0 ? 'negative' : 'neutral');
                  $var_icon = $var_geral_changes > 0 ? '↑' : ($var_geral_changes < 0 ? '↓' : '→');
                  ?>
                  <span class='stat-variation <?php echo $var_class; ?>'>
                     <?php echo $var_icon; ?> <?php echo abs($var_geral_changes); ?>%
                  </span>
               </span>
            </div>
            <div class='stat-row'>
               <span class='stat-label'>Taxa de Implementação</span>
               <span class='stat-value success'>
                  <?php echo $total_geral_changes_solucionados; ?> implementadas
                  <span class='stat-percent'>(<?php echo $perc_geral_changes; ?>%)</span>
               </span>
            </div>
         </div>
         
         <div class='stat-group'>
            <div class='stat-group-title'><i class='fas fa-exclamation-triangle'></i> Problemas (Problems)</div>
            <div class='stat-row'>
               <span class='stat-label'>Total Identificados</span>
               <span class='stat-value primary'>
                  <?php echo $total_geral_problems; ?>
                  <?php 
                  $var_class = $var_geral_problems > 0 ? 'positive' : ($var_geral_problems < 0 ? 'negative' : 'neutral');
                  $var_icon = $var_geral_problems > 0 ? '↑' : ($var_geral_problems < 0 ? '↓' : '→');
                  ?>
                  <span class='stat-variation <?php echo $var_class; ?>'>
                     <?php echo $var_icon; ?> <?php echo abs($var_geral_problems); ?>%
                  </span>
               </span>
            </div>
            <div class='stat-row'>
               <span class='stat-label'>Taxa de Solução</span>
               <span class='stat-value success'>
                  <?php echo $total_geral_problems_solucionados; ?> solucionados
                  <span class='stat-percent'>(<?php echo $perc_geral_problems; ?>%)</span>
               </span>
            </div>
         </div>
      </div>
      
      <h3><i class='fas fa-trophy'></i> Ranking de Performance Individual</h3>
      <div class='info-box'>
         Ranking baseado no volume total de itens ITIL processados por técnico. Média da equipe: <?php echo $media_equipe; ?> itens por técnico.
      </div>
      <div class='ranking-section'>
         <div class='ranking-list'>
            <?php foreach ($ranking as $index => $tecnico): ?>
               <div class='ranking-item'>
                  <div class='ranking-position <?php echo $index === 0 ? 'top1' : ($index === 1 ? 'top2' : ($index === 2 ? 'top3' : '')); ?>'>
                     <?php echo ($index + 1); ?>º
                  </div>
                  <div class='ranking-details'>
                     <div class='ranking-name'><?php echo htmlspecialchars($tecnico['usuario']); ?></div>
                     <div class='ranking-stats'>
                        <?php echo $tecnico['tickets_total']; ?> tickets (<?php echo $tecnico['tickets_percentual']; ?>% resolvidos)<br>
                        <?php echo $tecnico['changes_total']; ?> mudanças (<?php echo $tecnico['changes_percentual']; ?>% implementadas)<br>
                        <?php echo $tecnico['problems_total']; ?> problemas (<?php echo $tecnico['problems_percentual']; ?>% solucionados)
                        <?php if ($tecnico['total_geral'] > $media_equipe): ?>
                           <br><span style='color: rgba(25, 135, 84, 0.9); font-weight: 600;'>▲ Acima da média da equipe</span>
                        <?php elseif ($tecnico['total_geral'] < $media_equipe): ?>
                           <br><span style='color: rgba(220, 53, 69, 0.9); font-weight: 600;'>▼ Abaixo da média da equipe</span>
                        <?php endif; ?>
                     </div>
                     <div class='ranking-score'>
                        <?php echo $tecnico['total_geral']; ?> total
                     </div>
                  </div>
               </div>
            <?php endforeach; ?>
         </div>
      </div>

      <h3>Dashboard de Gráficos Analíticos</h3>
      <div class='charts-grid-container'>
         <!-- Primeira linha - Gráfico de evolução temporal -->
         <div class='chart-row full-width'>
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-chart-line'></i> Evolução Temporal Diária - Abertura vs Fechamento</span>
                  <button class='chart-info-btn' onclick='openModal("modalEvolucao")'>?</button>
               </div>
               <canvas id='chartEvolucao' height='70'></canvas>
            </div>
         </div>
         
         <!-- Segunda linha - 3 gráficos -->
         <div class='chart-row three-columns'>
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-clock'></i> Tempo de Primeira Resposta</span>
                  <button class='chart-info-btn' onclick='openModal("modalPrimeiraResposta")'>?</button>
               </div>
               <canvas id='chartPrimeiraResposta'></canvas>
            </div>
            
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-chart-bar'></i> Volume Consolidado por Técnico</span>
                  <div class='chart-controls'>
                     <button class='chart-control-btn active' data-chart='chartVolumes' data-type='bar'>Barras</button>
                     <button class='chart-control-btn' data-chart='chartVolumes' data-type='line'>Linhas</button>
                     <button class='chart-info-btn' onclick='openModal("modalVolumes")'>?</button>
                  </div>
               </div>
               <canvas id='chartVolumes'></canvas>
            </div>
            
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-repeat'></i> Taxa de Reincidência</span>
                  <button class='chart-info-btn' onclick='openModal("modalReincidencia")'>?</button>
               </div>
               <canvas id='chartReincidencia'></canvas>
            </div>
         </div>
         
         <!-- Terceira linha - 2 gráficos -->
         <div class='chart-row two-columns'>
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-layer-group'></i> Distribuição de Complexidade</span>
                  <button class='chart-info-btn' onclick='openModal("modalComplexidade")'>?</button>
               </div>
               <canvas id='chartComplexidade'></canvas>
            </div>
            
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-exchange-alt'></i> Taxa de Escalação</span>
                  <button class='chart-info-btn' onclick='openModal("modalEscalacao")'>?</button>
               </div>
               <canvas id='chartEscalacao'></canvas>
            </div>
         </div>
         
         <!-- Quarta linha - 2 gráficos -->
         <div class='chart-row two-columns'>
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-th'></i> Heatmap de Distribuição Horária</span>
                  <button class='chart-info-btn' onclick='openModal("modalHeatmap")'>?</button>
               </div>
               <canvas id='chartHeatmap'></canvas>
               <div class='heatmap-navigator'>
                  <button id='heatmapPrev'>◄ Anterior</button>
                  <span id='heatmapData'>Carregando...</span>
                  <button id='heatmapNext'>Próximo ►</button>
               </div>
            </div>
            
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-clock'></i> Métricas de SLA (Minutos)</span>
                  <button class='chart-info-btn' onclick='openModal("modalSLA")'>?</button>
               </div>
               <canvas id='chartSLA'></canvas>
            </div>
         </div>
         
         <!-- Quinta linha - Padrão de trabalho -->
         <div class='chart-row full-width'>
            <div class='chart-container'>
               <div class='chart-title'>
                  <span><i class='fas fa-business-time'></i> Padrão de Trabalho Comparativo por Horário</span>
                  <button class='chart-info-btn' onclick='openModal("modalPadraoTrabalho")'>?</button>
               </div>
               <canvas id='chartPadraoTrabalho' height='70'></canvas>
            </div>
         </div>
      </div>

      <?php if (!empty($dados_categorias_analise)): ?>
      <div class='analise-avancada'>
         <div class='analise-title'><i class='fas fa-tags'></i> Análise de Categorias ITIL Mais Problemáticas</div>
         <div class='info-box'>
            <strong>Metodologia:</strong> Análise das categorias com maior tempo médio de resolução. Dados extraídos de glpi_tickets relacionados com glpi_itilcategories. Ordenado por tempo decrescente para identificar gargalos. Filtrado pelas entidades e tipos selecionados.
         </div>
         
         <div class='table-responsive'>
            <h4 class='analise-subtitle'><i class='fas fa-list'></i> Categorias com Maiores Desafios de Resolução</h4>
            <div class='table-info'>
               <strong>Legenda:</strong> Eficiência ≥80% (Verde) | 60-79% (Amarelo) | <60% (Vermelho). Tempo >24h (Amarelo) | ≤24h (Azul). Complexidade baseada na média de urgência + impacto.
            </div>
            <table class='relatorio-table'>
               <thead>
                  <tr>
                     <th>Categoria ITIL</th>
                     <th class='text-center'>Total de Tickets</th>
                     <th class='text-center'>Tickets Resolvidos</th>
                     <th class='text-center'>Eficiência</th>
                     <th class='text-center'>Tempo Médio (h)</th>
                     <th class='text-center'>Técnicos Especializados</th>
                     <th class='text-center'>Complexidade</th>
                  </tr>
               </thead>
               <tbody>
                  <?php foreach ($dados_categorias_analise as $categoria): ?>
                     <tr>
                        <td><strong><?php echo htmlspecialchars($categoria['categoria']); ?></strong></td>
                        <td class='text-center'>
                           <span class='badge badge-primary'><?php echo $categoria['total_tickets']; ?></span>
                        </td>
                        <td class='text-center'>
                           <span class='badge badge-success'><?php echo $categoria['tickets_resolvidos']; ?></span>
                        </td>
                        <td class='text-center'>
                           <span class='badge <?php 
                              echo $categoria['eficiencia'] >= 80 ? 'badge-success' : 
                                   ($categoria['eficiencia'] >= 60 ? 'badge-warning' : 'badge-danger'); 
                           ?>'>
                              <?php echo $categoria['eficiencia']; ?>%
                           </span>
                        </td>
                        <td class='text-center'>
                           <span class='badge <?php echo $categoria['tempo_medio'] > 24 ? 'badge-warning' : 'badge-info'; ?>'>
                              <?php echo $categoria['tempo_medio']; ?>h
                           </span>
                        </td>
                        <td class='text-center'>
                           <span class='badge badge-info'><?php echo $categoria['tecnicos_especializados']; ?> técnicos</span>
                        </td>
                        <td class='text-center'>
                           <span class='badge <?php echo $categoria['complexidade'] > 3.5 ? 'badge-warning' : 'badge-info'; ?>'>
                              <?php echo $categoria['complexidade']; ?>/5
                           </span>
                        </td>
                     </tr>
                  <?php endforeach; ?>
               </tbody>
            </table>
         </div>
      </div>
      <?php endif; ?>
      
      <h3>Detalhamento Individual por Técnico</h3>
      <div class='info-box'>
         <strong>Dados detalhados:</strong> Relatório completo por técnico com links diretos para visualização dos itens no GLPI. Variação calculada comparando com período anterior de mesma duração. Dados filtrados pelas entidades e tipos selecionados.
      </div>
      <div class='table-responsive'>
         <table class='relatorio-table' id='tabelaRelatorio'>
            <thead>
               <tr>
                  <th class='sortable' data-column='0'>Técnico Responsável</th>
                  <th class='text-center sortable' data-column='1'>Tickets<br><small>Total / Resolvidos / Taxa</small></th>
                  <th class='text-center sortable' data-column='2'>Mudanças<br><small>Total / Implementadas / Taxa</small></th>
                  <th class='text-center sortable' data-column='3'>Problemas<br><small>Total / Solucionados / Taxa</small></th>
                  <th class='text-center sortable' data-column='4'>Volume<br>Total</th>
                  <th class='text-center'>Variação<br>Período</th>
                  <th class='text-center'>Acesso Direto</th>
               </tr>
            </thead>
            <tbody>
               <?php foreach ($dados_relatorio as $dado): ?>
                  <tr>
                     <td><strong><?php echo htmlspecialchars($dado['usuario']); ?></strong></td>
                     <td class='text-center' data-sort='<?php echo $dado['tickets_total']; ?>'>
                        <span class='badge badge-primary'><?php echo $dado['tickets_total']; ?></span>
                        /
                        <span class='badge badge-success'><?php echo $dado['tickets_solucionados']; ?></span>
                        <br><small>(<?php echo $dado['tickets_percentual']; ?>% eficiência)</small>
                     </td>
                     <td class='text-center' data-sort='<?php echo $dado['changes_total']; ?>'>
                        <span class='badge badge-primary'><?php echo $dado['changes_total']; ?></span>
                        /
                        <span class='badge badge-success'><?php echo $dado['changes_solucionados']; ?></span>
                        <br><small>(<?php echo $dado['changes_percentual']; ?>% implementação)</small>
                     </td>
                     <td class='text-center' data-sort='<?php echo $dado['problems_total']; ?>'>
                        <span class='badge badge-primary'><?php echo $dado['problems_total']; ?></span>
                        /
                        <span class='badge badge-success'><?php echo $dado['problems_solucionados']; ?></span>
                        <br><small>(<?php echo $dado['problems_percentual']; ?>% solução)</small>
                     </td>
                     <td class='text-center' data-sort='<?php echo $dado['total_geral']; ?>'>
                        <span class='badge badge-info' style='font-size: 12px;'><?php echo $dado['total_geral']; ?> itens</span>
                        <?php if ($dado['total_geral'] > $media_equipe): ?>
                           <br><small style='color: rgba(25, 135, 84, 0.9);'>▲ Acima da média (<?php echo $media_equipe; ?>)</small>
                        <?php elseif ($dado['total_geral'] < $media_equipe): ?>
                           <br><small style='color: rgba(220, 53, 69, 0.9);'>▼ Abaixo da média (<?php echo $media_equipe; ?>)</small>
                        <?php else: ?>
                           <br><small style='color: rgba(108, 117, 125, 0.9);'>→ Na média (<?php echo $media_equipe; ?>)</small>
                        <?php endif; ?>
                     </td>
                     <td class='text-center'>
                        <?php
                        $total_atual = $dado['tickets_total'] + $dado['changes_total'] + $dado['problems_total'];
                        $total_anterior = $dado['tickets_anterior'] + $dado['changes_anterior'] + $dado['problems_anterior'];
                        $variacao = $total_anterior > 0 ? round((($total_atual - $total_anterior) / $total_anterior) * 100, 1) : 0;
                        $var_class = $variacao > 0 ? 'positive' : ($variacao < 0 ? 'negative' : 'neutral');
                        $var_icon = $variacao > 0 ? '↑' : ($variacao < 0 ? '↓' : '→');
                        ?>
                        <span class='stat-variation <?php echo $var_class; ?>'>
                           <?php echo $var_icon; ?> <?php echo abs($variacao); ?>%
                        </span>
                        <br><small style='color: rgba(108, 117, 125, 0.8);'>Base: <?php echo $total_anterior; ?> itens</small>
                     </td>
                     <td class='text-center'>
                        <?php
                        $base_url = rtrim($CFG_GLPI['url_base'], '/');
                        $data_inicio_formatada = date('Y-m-d', strtotime($data_inicio)) . ' 00:00:00';
                        $data_fim_formatada = date('Y-m-d', strtotime($data_fim)) . ' 23:59:59';
                        $entidades_url = implode(',', $entidades_selecionadas);
                        $tipos_url = implode(',', $tipos_selecionados);
                        
                        $url_tickets = $base_url . "/front/ticket.php?is_deleted=0&criteria[0][link]=AND&criteria[0][field]=12&criteria[0][searchtype]=equals&criteria[0][value]=all&criteria[1][link]=AND&criteria[1][field]=15&criteria[1][searchtype]=morethan&criteria[1][value]=" . urlencode($data_inicio_formatada) . "&criteria[2][link]=AND&criteria[2][field]=15&criteria[2][searchtype]=lessthan&criteria[2][value]=" . urlencode($data_fim_formatada) . "&criteria[3][link]=AND&criteria[3][field]=5&criteria[3][searchtype]=equals&criteria[3][value]=" . $dado['user_id'] . "&criteria[4][link]=AND&criteria[4][field]=80&criteria[4][searchtype]=equals&criteria[4][value]=" . $entidades_url . "&criteria[5][link]=AND&criteria[5][field]=14&criteria[5][searchtype]=equals&criteria[5][value]=" . $tipos_url . "&itemtype=Ticket&start=0";
                        
                        $url_changes = $base_url . "/front/change.php?is_deleted=0&criteria[0][link]=AND&criteria[0][field]=12&criteria[0][searchtype]=equals&criteria[0][value]=all&criteria[1][link]=AND&criteria[1][field]=15&criteria[1][searchtype]=morethan&criteria[1][value]=" . urlencode($data_inicio_formatada) . "&criteria[2][link]=AND&criteria[2][field]=15&criteria[2][searchtype]=lessthan&criteria[2][value]=" . urlencode($data_fim_formatada) . "&criteria[3][link]=AND&criteria[3][field]=5&criteria[3][searchtype]=equals&criteria[3][value]=" . $dado['user_id'] . "&criteria[4][link]=AND&criteria[4][field]=80&criteria[4][searchtype]=equals&criteria[4][value]=" . $entidades_url . "&itemtype=Change&start=0";
                        
                        $url_problems = $base_url . "/front/problem.php?is_deleted=0&criteria[0][link]=AND&criteria[0][field]=12&criteria[0][searchtype]=equals&criteria[0][value]=all&criteria[1][link]=AND&criteria[1][field]=201&criteria[1][searchtype]=morethan&criteria[1][value]=" . urlencode($data_inicio_formatada) . "&criteria[2][link]=AND&criteria[2][field]=201&criteria[2][searchtype]=lessthan&criteria[2][value]=" . urlencode($data_fim_formatada) . "&criteria[3][link]=AND&criteria[3][field]=5&criteria[3][searchtype]=equals&criteria[3][value]=" . $dado['user_id'] . "&criteria[4][link]=AND&criteria[4][field]=80&criteria[4][searchtype]=equals&criteria[4][value]=" . $entidades_url . "&itemtype=Problem&start=0";
                        ?>
                        <a href='<?php echo $url_tickets; ?>' target='_blank' class='link-detalhes' title='Ver Tickets no GLPI'>
                           <i class='fas fa-ticket-alt'></i>
                        </a>
                        <a href='<?php echo $url_changes; ?>' target='_blank' class='link-detalhes' title='Ver Mudanças no GLPI'>
                           <i class='fas fa-exchange-alt'></i>
                        </a>
                        <a href='<?php echo $url_problems; ?>' target='_blank' class='link-detalhes' title='Ver Problemas no GLPI'>
                           <i class='fas fa-exclamation-triangle'></i>
                        </a>
                     </td>
                  </tr>
               <?php endforeach; ?>
            </tbody>
            <tfoot>
               <tr>
                  <td><strong>TOTAIS CONSOLIDADOS</strong></td>
                  <td class='text-center'>
                     <strong><?php echo $total_geral_tickets; ?></strong> / 
                     <strong><?php echo $total_geral_tickets_solucionados; ?></strong>
                     <br><small>(<?php echo $perc_geral_tickets; ?>% eficiência)</small>
                  </td>
                  <td class='text-center'>
                     <strong><?php echo $total_geral_changes; ?></strong> / 
                     <strong><?php echo $total_geral_changes_solucionados; ?></strong>
                     <br><small>(<?php echo $perc_geral_changes; ?>% implementação)</small>
                  </td>
                  <td class='text-center'>
                     <strong><?php echo $total_geral_problems; ?></strong> / 
                     <strong><?php echo $total_geral_problems_solucionados; ?></strong>
                     <br><small>(<?php echo $perc_geral_problems; ?>% solução)</small>
                  </td>
                  <td class='text-center'><strong><?php echo $total_itens; ?> itens</strong></td>
                  <td class='text-center'>
                     <small>Média da equipe: <?php echo $media_equipe; ?> itens</small>
                  </td>
                  <td class='text-center'>-</td>
               </tr>
            </tfoot>
         </table>
      </div>
   </div>

   <!-- Modais de Informações dos Gráficos -->
   <div id='modalEvolucao' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Evolução Temporal - Abertura vs Fechamento</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Visualizar o padrão diário de trabalho da equipe, identificando picos de demanda e capacidade de resolução.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Linhas sólidas = aberturas diárias, linhas tracejadas = fechamentos. Idealmente, fechamentos devem acompanhar ou superar aberturas.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (campo date para aberturas)<br>
            • glpi_tickets (campos solvedate, closedate para fechamentos)<br>
            • glpi_tickets_users (type=2 para técnicos responsáveis)<br>
            • glpi_users (informações dos técnicos)<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalPrimeiraResposta' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Tempo de Primeira Resposta por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Medir a agilidade dos técnicos para começar o atendimento após abertura do ticket.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Tempo entre 'date' e 'takeintoaccountdate'. Menores tempos indicam maior responsividade.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (campos: date, takeintoaccountdate)<br>
            • glpi_tickets_users (type=2 para responsáveis)<br>
            • glpi_users (nomes dos técnicos)<br>
            • Cálculo: TIMESTAMPDIFF em horas<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalVolumes' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Volume Consolidado por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Comparar a distribuição de carga de trabalho entre técnicos, identificando desequilíbrios na alocação.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Barras/linhas por categoria ITIL (Tickets, Mudanças, Problemas). Volumes muito desiguais podem indicar necessidade de redistribuição.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets + glpi_tickets_users (type=2)<br>
            • glpi_changes + glpi_changes_users (type=2)<br>
            • glpi_problems + glpi_problems_users (type=2)<br>
            • glpi_users (nomes dos técnicos)<br>
            • Filtros: entities_id em todas, type apenas em tickets
         </div>
      </div>
   </div>

   <div id='modalReincidencia' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Taxa de Reincidência por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Identificar técnicos com alta taxa de tickets reabertos, indicando qualidade de resolução.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Cruzamento de glpi_tickets com glpi_tickets_tickets. Altas taxas podem indicar correções superficiais.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (tickets originais)<br>
            • glpi_tickets_tickets (campo link para relacionamentos)<br>
            • glpi_tickets_users (type=2 para responsáveis)<br>
            • glpi_users (nomes dos técnicos)<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalComplexidade' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Distribuição de Complexidade por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Analisar se há distribuição equilibrada de tickets por nível de prioridade entre técnicos.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Usando campos urgency, impact e priority. Verifica se alguns técnicos ficam só com casos fáceis.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (campos: urgency, impact, priority)<br>
            • glpi_tickets_users (type=2 para responsáveis)<br>
            • glpi_users (nomes dos técnicos)<br>
            • Prioridades: 1=Muito Baixa até 6=Maior<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalEscalacao' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Taxa de Escalação por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Identificar técnicos que frequentemente transferem tickets para outros, indicando possível sobrecarga ou falta de conhecimento.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Mudanças de responsável via glpi_tickets_users. Altas taxas podem indicar necessidade de treinamento.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets_users (múltiplos registros type=2 por ticket)<br>
            • glpi_users (nomes dos técnicos)<br>
            • Lógica: contagem de tickets com múltiplos responsáveis<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalPadraoTrabalho' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Padrão de Trabalho Comparativo</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Comparar padrões de trabalho entre técnicos por horário, útil para dimensionamento de plantões.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Linhas mostram atividade por hora de cada técnico. Identifica quem trabalha em que horários.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (função HOUR() no campo date)<br>
            • glpi_tickets_users (filtro por técnicos selecionados)<br>
            • Agrupamento por técnico e hora do dia (0-23h)<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalHeatmap' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Heatmap de Distribuição Horária</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Identificar padrões de demanda por horário, auxiliando no dimensionamento de equipes e plantões.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Intensidade da cor indica volume de tickets abertos por hora. Navegar entre dias para identificar padrões semanais.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (função HOUR() no campo date)<br>
            • glpi_tickets_users (filtro por técnicos selecionados)<br>
            • Agrupamento por hora do dia (0-23h)<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <div id='modalSLA' class='modal'>
      <div class='modal-content'>
         <span class='modal-close'>&times;</span>
         <h3 class='modal-title'>Métricas de SLA por Técnico</h3>
         <p class='modal-text'><strong>Finalidade:</strong> Avaliar performance individual em métricas de tempo: início do atendimento, resolução e pausas.</p>
         <p class='modal-text'><strong>Como interpretar:</strong> Tempo Início = date até takeintoaccountdate. Tempo Solução = takeintoaccountdate até solvedate. Tempo Pausado = waiting_duration.</p>
         <div class='modal-tables'>
            <strong>Tabelas utilizadas:</strong><br>
            • glpi_tickets (campos: date, takeintoaccountdate, solvedate, waiting_duration)<br>
            • glpi_tickets_users (type=2 para responsáveis)<br>
            • Cálculo: TIMESTAMPDIFF em segundos convertido para minutos<br>
            • Filtros: entities_id e type para tickets
         </div>
      </div>
   </div>

   <script>
   // Passar dados do PHP para JavaScript
   window.dadosRelatorio = <?php echo json_encode($dados_relatorio); ?>;
   window.dadosGruposAnalise = <?php echo json_encode($dados_grupos_analise); ?>;
   window.dadosCategoriasAnalise = <?php echo json_encode($dados_categorias_analise); ?>;
   window.dadosValidacoesAnalise = <?php echo json_encode($dados_validacoes_analise); ?>;
   window.dadosEvolucao = <?php echo json_encode($dados_evolucao_temporal); ?>;
   window.labelsEvolucao = <?php echo json_encode($labels_evolucao); ?>;
   window.dadosHeatmap = <?php echo json_encode($dados_heatmap); ?>;
   window.dadosFunil = <?php echo json_encode($dados_funil); ?>;
   window.dadosTempoResposta = <?php echo json_encode($dados_tempo_primeira_resposta); ?>;
   window.dadosReincidencia = <?php echo json_encode($dados_reincidencia); ?>;
   window.dadosComplexidade = <?php echo json_encode($dados_complexidade); ?>;
   window.dadosPadraoTrabalho = <?php echo json_encode($dados_padrao_trabalho); ?>;
   window.dadosEscalacao = <?php echo json_encode($dados_escalacao); ?>;
   window.usuariosSelecionados = <?php echo json_encode($usuarios_selecionados); ?>;
   window.entidadesSelecionadas = <?php echo json_encode($entidades_selecionadas); ?>;
   window.tiposSelecionados = <?php echo json_encode($tipos_selecionados); ?>;
   </script>
   
   <?php elseif (isset($_POST['gerar_relatorio'])): ?>
   <div class='results-section'>
      <div class='no-results'>
         <i class='fas fa-info-circle'></i>
         <p>Nenhum registro encontrado para os filtros selecionados.</p>
         <small>Verifique se os técnicos selecionados possuem tickets, mudanças ou problemas atribuídos no período informado, nas entidades e tipos selecionados.</small>
      </div>
   </div>
   <?php endif; ?>
</div>

<script src="<?php echo $CFG_GLPI['root_doc']; ?>/plugins/relatorio/front/js/relatorio.js"></script>

<?php Html::footer(); ?>