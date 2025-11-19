(function() {
   'use strict';

   // Suprimir erros conhecidos do GLPI
   const originalConsoleError = console.error;
   console.error = function() {
      const args = Array.from(arguments);
      const message = args.join(' ');
      
      if (message.includes('$.widget') || 
          message.includes('fileupload') || 
          message.includes('[Script Loader]')) {
         return;
      }
      
      originalConsoleError.apply(console, arguments);
   };
   
   window.addEventListener('error', function(e) {
      if (e.message && (e.message.includes('$.widget') || 
                       e.message.includes('fileupload') || 
                       e.message.includes('[Script Loader]'))) {
         e.stopImmediatePropagation();
         e.preventDefault();
         return true;
      }
   }, true);

   // Configurações de cores para gráficos
   const colors = {
      primary: 'rgba(58, 86, 147, 0.8)',
      success: 'rgba(34, 197, 94, 0.8)',
      warning: 'rgba(245, 158, 11, 0.8)',
      info: 'rgba(14, 165, 233, 0.8)',
      danger: 'rgba(239, 68, 68, 0.8)',
      purple: 'rgba(147, 51, 234, 0.8)',
      orange: 'rgba(249, 115, 22, 0.8)',
      teal: 'rgba(20, 184, 166, 0.8)',
      pink: 'rgba(236, 72, 153, 0.8)',
      emerald: 'rgba(16, 185, 129, 0.8)',
      primaryLight: 'rgba(58, 86, 147, 0.15)',
      successLight: 'rgba(34, 197, 94, 0.15)',
      warningLight: 'rgba(245, 158, 11, 0.15)',
      infoLight: 'rgba(14, 165, 233, 0.15)',
      dangerLight: 'rgba(239, 68, 68, 0.15)',
      purpleLight: 'rgba(147, 51, 234, 0.15)',
      orangeLight: 'rgba(249, 115, 22, 0.15)',
      tealLight: 'rgba(20, 184, 166, 0.15)',
      pinkLight: 'rgba(236, 72, 153, 0.15)',
      emeraldLight: 'rgba(16, 185, 129, 0.15)'
   };

   const paletaCores = [
      colors.primary,
      colors.success,
      colors.warning,
      colors.info,
      colors.danger,
      colors.purple,
      colors.orange,
      colors.teal,
      colors.pink,
      colors.emerald
   ];

   const paletaCoresLight = [
      colors.primaryLight,
      colors.successLight,
      colors.warningLight,
      colors.infoLight,
      colors.dangerLight,
      colors.purpleLight,
      colors.orangeLight,
      colors.tealLight,
      colors.pinkLight,
      colors.emeraldLight
   ];

   // Variáveis globais para instâncias de gráficos
   let chartInstances = {
      evolucao: null,
      volumes: null,
      heatmap: null,
      sla: null,
      primeiraResposta: null,
      reincidencia: null,
      complexidade: null,
      escalacao: null,
      padraoTrabalho: null
   };

   let heatmapCurrentIndex = 0;

   // Funções de utilidade
   function destroyChart(chartName) {
      if (chartInstances[chartName]) {
         chartInstances[chartName].destroy();
         chartInstances[chartName] = null;
      }
   }

   function openModal(modalId) {
      const modal = document.getElementById(modalId);
      if (modal) {
         modal.style.display = 'block';
      }
   }

   function closeModal(modalId) {
      const modal = document.getElementById(modalId);
      if (modal) {
         modal.style.display = 'none';
      }
   }

   // Configurar eventos de modal
   function setupModalEvents() {
      document.querySelectorAll('.modal-close').forEach(function(closeBtn) {
         closeBtn.addEventListener('click', function() {
            this.closest('.modal').style.display = 'none';
         });
      });

      window.addEventListener('click', function(event) {
         if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
         }
      });

      // Tornar openModal global para os botões
      window.openModal = openModal;
   }

   // Criar gráfico de evolução temporal
   function criarGraficoEvolucao() {
      const canvas = document.getElementById('chartEvolucao');
      if (!canvas || !window.dadosEvolucao || !window.labelsEvolucao) return;

      destroyChart('evolucao');

      const datasets = [];
      
      window.dadosEvolucao.forEach((usuario, index) => {
         const cor = paletaCores[index % paletaCores.length];
         const corLight = paletaCoresLight[index % paletaCoresLight.length];
         
         datasets.push({
            label: usuario.usuario + ' (Aberturas)',
            data: usuario.aberturas,
            borderColor: cor,
            backgroundColor: corLight,
            tension: 0.3,
            fill: false,
            pointRadius: 3,
            pointHoverRadius: 5,
            borderWidth: 2
         });
         
         datasets.push({
            label: usuario.usuario + ' (Fechamentos)',
            data: usuario.fechamentos,
            borderColor: cor,
            backgroundColor: corLight,
            tension: 0.3,
            fill: false,
            pointRadius: 3,
            pointHoverRadius: 5,
            borderWidth: 2,
            borderDash: [5, 5]
         });
      });
      
      chartInstances.evolucao = new Chart(canvas, {
         type: 'line',
         data: {
            labels: window.labelsEvolucao,
            datasets: datasets
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            interaction: {
               mode: 'index',
               intersect: false
            },
            plugins: {
               legend: {
                  position: 'top',
                  labels: {
                     boxWidth: 12,
                     padding: 8,
                     font: {
                        size: 10
                     }
                  }
               },
               tooltip: {
                  mode: 'index',
                  intersect: false
               }
            },
            scales: {
               y: {
                  beginAtZero: true,
                  ticks: {
                     precision: 0,
                     font: {
                        size: 10
                     }
                  }
               },
               x: {
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de tempo de primeira resposta
   function criarGraficoPrimeiraResposta() {
      const canvas = document.getElementById('chartPrimeiraResposta');
      if (!canvas || !window.dadosTempoResposta || window.dadosTempoResposta.length === 0) return;

      destroyChart('primeiraResposta');
      
      const tecnicos = window.dadosTempoResposta.map(d => d.tecnico);
      const tempos = window.dadosTempoResposta.map(d => d.tempo_medio_horas);
      
      chartInstances.primeiraResposta = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: tecnicos,
            datasets: [{
               label: 'Tempo Médio (horas)',
               data: tempos,
               backgroundColor: tempos.map(tempo => 
                  tempo <= 1 ? colors.success : 
                  tempo <= 4 ? colors.warning : colors.danger
               ),
               borderColor: tempos.map(tempo => 
                  tempo <= 1 ? colors.success : 
                  tempo <= 4 ? colors.warning : colors.danger
               ),
               borderWidth: 2
            }]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            plugins: {
               legend: {
                  display: false
               },
               tooltip: {
                  callbacks: {
                     label: function(context) {
                        const data = window.dadosTempoResposta[context.dataIndex];
                        return [
                           'Tempo médio: ' + context.parsed.y.toFixed(1) + 'h',
                           'Taxa de resposta: ' + data.taxa_resposta + '%',
                           'Total com resposta: ' + data.total_com_resposta,
                           'Total de tickets: ' + data.total_tickets
                        ];
                     }
                  }
               }
            },
            scales: {
               y: {
                  beginAtZero: true,
                  ticks: {
                     callback: function(value) {
                        return value.toFixed(1) + 'h';
                     },
                     font: {
                        size: 10
                     }
                  }
               },
               x: {
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de volumes
   function criarGraficoVolumes(tipo = 'bar') {
      const canvas = document.getElementById('chartVolumes');
      if (!canvas || !window.dadosRelatorio) return;

      destroyChart('volumes');
      
      const tecnicos = window.dadosRelatorio.map(d => d.usuario);
      const tickets = window.dadosRelatorio.map(d => d.tickets_total);
      const changes = window.dadosRelatorio.map(d => d.changes_total);
      const problems = window.dadosRelatorio.map(d => d.problems_total);
      
      chartInstances.volumes = new Chart(canvas, {
         type: tipo,
         data: {
            labels: tecnicos,
            datasets: [
               {
                  label: 'Tickets',
                  data: tickets,
                  backgroundColor: colors.primary,
                  borderColor: colors.primary,
                  borderWidth: tipo === 'line' ? 3 : 1,
                  tension: 0.3,
                  fill: false
               },
               {
                  label: 'Mudanças',
                  data: changes,
                  backgroundColor: colors.info,
                  borderColor: colors.info,
                  borderWidth: tipo === 'line' ? 3 : 1,
                  tension: 0.3,
                  fill: false
               },
               {
                  label: 'Problemas',
                  data: problems,
                  backgroundColor: colors.warning,
                  borderColor: colors.warning,
                  borderWidth: tipo === 'line' ? 3 : 1,
                  tension: 0.3,
                  fill: false
               }
            ]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            plugins: {
               legend: {
                  position: 'top',
                  labels: {
                     boxWidth: 12,
                     padding: 6,
                     font: {
                        size: 10
                     }
                  }
               },
               tooltip: {
                  mode: 'index',
                  intersect: false
               }
            },
            scales: {
               x: {
                  stacked: false,
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               },
               y: {
                  beginAtZero: true,
                  ticks: {
                     precision: 0,
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de reincidência
   function criarGraficoReincidencia() {
      const canvas = document.getElementById('chartReincidencia');
      if (!canvas || !window.dadosReincidencia || window.dadosReincidencia.length === 0) return;

      destroyChart('reincidencia');
      
      const tecnicos = window.dadosReincidencia.map(d => d.tecnico);
      const taxas = window.dadosReincidencia.map(d => d.taxa_reincidencia);
      
      chartInstances.reincidencia = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: tecnicos,
            datasets: [{
               label: 'Taxa de Reincidência (%)',
               data: taxas,
               backgroundColor: taxas.map(taxa => 
                  taxa <= 5 ? colors.success : 
                  taxa <= 15 ? colors.warning : colors.danger
               ),
               borderColor: taxas.map(taxa => 
                  taxa <= 5 ? colors.success : 
                  taxa <= 15 ? colors.warning : colors.danger
               ),
               borderWidth: 2
            }]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            plugins: {
               legend: {
                  display: false
               },
               tooltip: {
                  callbacks: {
                     label: function(context) {
                        const data = window.dadosReincidencia[context.dataIndex];
                        return [
                           'Taxa: ' + context.parsed.y + '%',
                           'Tickets reincidentes: ' + data.tickets_reincidentes,
                           'Total de tickets: ' + data.total_tickets
                        ];
                     }
                  }
               }
            },
            scales: {
               y: {
                  beginAtZero: true,
                  ticks: {
                     callback: function(value) {
                        return value + '%';
                     },
                     font: {
                        size: 10
                     }
                  }
               },
               x: {
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de complexidade
   function criarGraficoComplexidade() {
      const canvas = document.getElementById('chartComplexidade');
      if (!canvas || !window.dadosComplexidade || window.dadosComplexidade.length === 0) return;

      destroyChart('complexidade');
      
      const tecnicos = window.dadosComplexidade.map(d => d.tecnico);
      const datasets = [
         {
            label: 'Muito Baixa',
            data: window.dadosComplexidade.map(d => d.muito_baixa),
            backgroundColor: colors.success
         },
         {
            label: 'Baixa',
            data: window.dadosComplexidade.map(d => d.baixa),
            backgroundColor: colors.info
         },
         {
            label: 'Média',
            data: window.dadosComplexidade.map(d => d.media),
            backgroundColor: colors.warning
         },
         {
            label: 'Alta',
            data: window.dadosComplexidade.map(d => d.alta),
            backgroundColor: colors.orange
         },
         {
            label: 'Muito Alta',
            data: window.dadosComplexidade.map(d => d.muito_alta),
            backgroundColor: colors.danger
         },
         {
            label: 'Maior',
            data: window.dadosComplexidade.map(d => d.maior),
            backgroundColor: colors.purple
         }
      ];
      
      chartInstances.complexidade = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: tecnicos,
            datasets: datasets
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            scales: {
               x: {
                  stacked: true,
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               },
               y: {
                  stacked: true,
                  beginAtZero: true,
                  ticks: {
                     precision: 0,
                     font: {
                        size: 10
                     }
                  }
               }
            },
            plugins: {
               legend: {
                  position: 'top',
                  labels: {
                     boxWidth: 12,
                     padding: 6,
                     font: {
                        size: 9
                     }
                  }
               },
               tooltip: {
                  mode: 'index',
                  intersect: false,
                  callbacks: {
                     afterLabel: function(context) {
                        const data = window.dadosComplexidade[context.dataIndex];
                        if (context.datasetIndex === 0) {
                           return 'Complexidade média: ' + data.complexidade_media.toFixed(2);
                        }
                        return '';
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de escalação
   function criarGraficoEscalacao() {
      const canvas = document.getElementById('chartEscalacao');
      if (!canvas || !window.dadosEscalacao || window.dadosEscalacao.length === 0) return;

      destroyChart('escalacao');
      
      const tecnicos = window.dadosEscalacao.map(d => d.tecnico);
      const taxas = window.dadosEscalacao.map(d => d.taxa_escalacao);
      
      chartInstances.escalacao = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: tecnicos,
            datasets: [{
               label: 'Taxa de Escalação (%)',
               data: taxas,
               backgroundColor: taxas.map(taxa => 
                  taxa <= 10 ? colors.success : 
                  taxa <= 25 ? colors.warning : colors.danger
               ),
               borderColor: taxas.map(taxa => 
                  taxa <= 10 ? colors.success : 
                  taxa <= 25 ? colors.warning : colors.danger
               ),
               borderWidth: 2
            }]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            plugins: {
               legend: {
                  display: false
               },
               tooltip: {
                  callbacks: {
                     label: function(context) {
                        const data = window.dadosEscalacao[context.dataIndex];
                        return [
                           'Taxa: ' + context.parsed.y + '%',
                           'Tickets escalados: ' + data.tickets_escalados,
                           'Total de tickets: ' + data.total_tickets
                        ];
                     }
                  }
               }
            },
            scales: {
               y: {
                  beginAtZero: true,
                  ticks: {
                     callback: function(value) {
                        return value + '%';
                     },
                     font: {
                        size: 10
                     }
                  }
               },
               x: {
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico de padrão de trabalho
   function criarGraficoPadraoTrabalho() {
      const canvas = document.getElementById('chartPadraoTrabalho');
      if (!canvas || !window.dadosPadraoTrabalho || window.dadosPadraoTrabalho.length === 0) return;

      destroyChart('padraoTrabalho');

      const horas = Array.from({length: 24}, (_, i) => i + 'h');
      const datasets = [];
      
      window.dadosPadraoTrabalho.forEach((usuario, index) => {
         const cor = paletaCores[index % paletaCores.length];
         
         datasets.push({
            label: usuario.tecnico,
            data: usuario.dados_horas,
            borderColor: cor,
            backgroundColor: paletaCoresLight[index % paletaCoresLight.length],
            tension: 0.3,
            fill: false,
            pointRadius: 2,
            pointHoverRadius: 4,
            borderWidth: 2
         });
      });
      
      chartInstances.padraoTrabalho = new Chart(canvas, {
         type: 'line',
         data: {
            labels: horas,
            datasets: datasets
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            interaction: {
               mode: 'index',
               intersect: false
            },
            plugins: {
               legend: {
                  position: 'top',
                  labels: {
                     boxWidth: 12,
                     padding: 8,
                     font: {
                        size: 10
                     }
                  }
               },
               tooltip: {
                  mode: 'index',
                  intersect: false,
                  callbacks: {
                     label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y + ' tickets';
                     }
                  }
               }
            },
            scales: {
               y: {
                  beginAtZero: true,
                  ticks: {
                     precision: 0,
                     font: {
                        size: 10
                     }
                  }
               },
               x: {
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Atualizar heatmap
   function atualizarHeatmap(index) {
      if (!window.dadosHeatmap || index < 0 || index >= window.dadosHeatmap.length) return;
      
      heatmapCurrentIndex = index;
      const diaAtual = window.dadosHeatmap[index];
      
      const heatmapData = document.getElementById('heatmapData');
      const heatmapPrev = document.getElementById('heatmapPrev');
      const heatmapNext = document.getElementById('heatmapNext');
      
      if (heatmapData) heatmapData.textContent = diaAtual.data_formatada;
      if (heatmapPrev) heatmapPrev.disabled = index === 0;
      if (heatmapNext) heatmapNext.disabled = index === window.dadosHeatmap.length - 1;
      
      const horas = Array.from({length: 24}, (_, i) => i + 'h');
      const diasSemana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
      
      const dadosHora = diaAtual.matriz.map(item => item.total);
      const maxValor = Math.max(...dadosHora, 1);
      
      destroyChart('heatmap');
      
      const canvas = document.getElementById('chartHeatmap');
      if (!canvas) return;
      
      chartInstances.heatmap = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: horas,
            datasets: [{
               label: 'Tickets por Hora',
               data: dadosHora,
               backgroundColor: dadosHora.map(valor => {
                  if (valor === 0) return 'rgba(226, 232, 240, 0.3)';
                  const intensidade = (valor / maxValor);
                  const alpha = 0.3 + (intensidade * 0.5);
                  return `rgba(58, 86, 147, ${alpha})`;
               }),
               borderColor: dadosHora.map(valor => {
                  if (valor === 0) return 'rgba(226, 232, 240, 0.5)';
                  return 'rgba(58, 86, 147, 0.8)';
               }),
               borderWidth: 1
            }]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.8,
            plugins: {
               legend: {
                  display: false
               },
               title: {
                  display: true,
                  text: diasSemana[diaAtual.dia_semana] + ' - ' + diaAtual.data_formatada,
                  font: {
                     size: 12,
                     weight: 'bold'
                  },
                  color: 'rgba(71, 85, 105, 0.9)'
               },
               tooltip: {
                  callbacks: {
                     title: function(context) {
                        return diaAtual.data_formatada + ' - ' + context[0].label;
                     },
                     label: function(context) {
                        if (context.parsed.y === 0) {
                           return 'Nenhum ticket aberto';
                        }
                        return context.parsed.y + ' ticket' + (context.parsed.y > 1 ? 's abertos' : ' aberto');
                     }
                  }
               }
            },
            scales: {
               x: {
                  title: {
                     display: false
                  },
                  grid: {
                     display: false
                  },
                  ticks: {
                     font: {
                        size: 9
                     },
                     color: 'rgba(71, 85, 105, 0.9)'
                  }
               },
               y: {
                  beginAtZero: true,
                  title: {
                     display: false
                  },
                  grid: {
                     color: 'rgba(226, 232, 240, 0.3)'
                  },
                  ticks: {
                     precision: 0,
                     font: {
                        size: 10
                     },
                     color: 'rgba(71, 85, 105, 0.9)',
                     callback: function(value) {
                        return Number.isInteger(value) ? value : '';
                     }
                  }
               }
            }
         }
      });
   }

   // Criar gráfico SLA
   function criarGraficoSLA() {
      const canvas = document.getElementById('chartSLA');
      if (!canvas || !window.dadosRelatorio) return;
      
      const temposInicio = window.dadosRelatorio.map(d => parseFloat(d.sla_tempo_inicio) || 0);
      const temposSolucao = window.dadosRelatorio.map(d => parseFloat(d.sla_tempo_solucao) || 0);
      const temposPausado = window.dadosRelatorio.map(d => parseFloat(d.sla_tempo_pausado) || 0);
      
      destroyChart('sla');
      
      const totalGeral = temposInicio.reduce((a, b) => a + b, 0) + 
                        temposSolucao.reduce((a, b) => a + b, 0) + 
                        temposPausado.reduce((a, b) => a + b, 0);
      
      if (totalGeral === 0) {
         const container = canvas.parentElement;
         const existingMsg = container.querySelector('.no-sla-data');
         if (!existingMsg) {
            const msg = document.createElement('p');
            msg.className = 'no-sla-data';
            msg.style.cssText = 'text-align: center; color: rgba(107, 114, 126, 0.8); padding: 40px; font-size: 14px;';
            msg.innerHTML = '<i class="fas fa-info-circle" style="font-size: 32px; display: block; margin-bottom: 10px;"></i>Sem dados de SLA para exibir no período selecionado<br><small>Verifique se os tickets possuem SLA configurado e tempos registrados</small>';
            container.appendChild(msg);
         }
         canvas.style.display = 'none';
         return;
      } else {
         canvas.style.display = 'block';
         const existingMsg = canvas.parentElement.querySelector('.no-sla-data');
         if (existingMsg) {
            existingMsg.remove();
         }
      }
      
      const tecnicos = window.dadosRelatorio.map(d => d.usuario);
      
      chartInstances.sla = new Chart(canvas, {
         type: 'bar',
         data: {
            labels: tecnicos,
            datasets: [
               {
                  label: 'Tempo para Início (min)',
                  data: temposInicio,
                  backgroundColor: colors.info,
                  borderColor: colors.info,
                  borderWidth: 1
               },
               {
                  label: 'Tempo para Solução (min)',
                  data: temposSolucao,
                  backgroundColor: colors.success,
                  borderColor: colors.success,
                  borderWidth: 1
               },
               {
                  label: 'Tempo Pausado (min)',
                  data: temposPausado,
                  backgroundColor: colors.warning,
                  borderColor: colors.warning,
                  borderWidth: 1
               }
            ]
         },
         options: {
            responsive: true,
            maintainAspectRatio: true,
            aspectRatio: 1.5,
            plugins: {
               legend: {
                  position: 'top',
                  labels: {
                     boxWidth: 12,
                     padding: 6,
                     font: {
                        size: 10
                     }
                  }
               },
               tooltip: {
                  mode: 'index',
                  intersect: false,
                  callbacks: {
                     label: function(context) {
                        return context.dataset.label + ': ' + context.parsed.y.toFixed(1) + ' min';
                     }
                  }
               }
            },
            scales: {
               x: {
                  stacked: false,
                  ticks: {
                     font: {
                        size: 10
                     }
                  }
               },
               y: {
                  beginAtZero: true,
                  ticks: {
                     callback: function(value) {
                        return value.toFixed(0) + ' min';
                     },
                     font: {
                        size: 10
                     }
                  }
               }
            }
         }
      });
   }

   // Configurar controles de gráficos
   function setupChartControls() {
      document.querySelectorAll('.chart-control-btn').forEach(btn => {
         btn.addEventListener('click', function() {
            const chartName = this.dataset.chart;
            const chartType = this.dataset.type;
            
            this.parentElement.querySelectorAll('.chart-control-btn').forEach(b => {
               b.classList.remove('active');
            });
            this.classList.add('active');
            
            if (chartName === 'chartVolumes') {
               criarGraficoVolumes(chartType);
            }
         });
      });
   }

   // Configurar navegação do heatmap
   function setupHeatmapNavigation() {
      const heatmapPrev = document.getElementById('heatmapPrev');
      const heatmapNext = document.getElementById('heatmapNext');

      if (heatmapPrev) {
         heatmapPrev.addEventListener('click', function() {
            if (heatmapCurrentIndex > 0) {
               atualizarHeatmap(heatmapCurrentIndex - 1);
            }
         });
      }

      if (heatmapNext) {
         heatmapNext.addEventListener('click', function() {
            if (window.dadosHeatmap && heatmapCurrentIndex < window.dadosHeatmap.length - 1) {
               atualizarHeatmap(heatmapCurrentIndex + 1);
            }
         });
      }
   }

   // Configurar ordenação de tabela
   function setupTableSorting() {
      document.querySelectorAll('.relatorio-table th.sortable').forEach(th => {
         th.addEventListener('click', function() {
            const table = this.closest('table');
            const tbody = table.querySelector('tbody');
            const rows = Array.from(tbody.querySelectorAll('tr'));
            const columnIndex = parseInt(this.dataset.column);
            
            let isAsc = this.classList.contains('sorted-asc');
            
            table.querySelectorAll('th').forEach(header => {
               header.classList.remove('sorted-asc', 'sorted-desc');
            });
            
            if (isAsc) {
               this.classList.add('sorted-desc');
            } else {
               this.classList.add('sorted-asc');
            }
            
            rows.sort((a, b) => {
               let aValue, bValue;
               
               if (columnIndex === 0) {
                  aValue = a.cells[columnIndex].textContent.trim();
                  bValue = b.cells[columnIndex].textContent.trim();
                  return isAsc ? bValue.localeCompare(aValue) : aValue.localeCompare(bValue);
               } else if (columnIndex === 4) {
                  aValue = parseInt(a.cells[columnIndex].dataset.sort || 0);
                  bValue = parseInt(b.cells[columnIndex].dataset.sort || 0);
                  return isAsc ? bValue - aValue : aValue - bValue;
               } else {
                  aValue = parseInt(a.cells[columnIndex].dataset.sort || 0);
                  bValue = parseInt(b.cells[columnIndex].dataset.sort || 0);
                  return isAsc ? bValue - aValue : aValue - bValue;
               }
            });
            
            rows.forEach(row => tbody.appendChild(row));
         });
      });
   }

   // Atualizar contador de seleções
   function atualizarContadorSelecoes() {
      const countUsuarios = document.getElementById('count-usuarios');
      const countEntidades = document.getElementById('count-entidades');
      const countTipos = document.getElementById('count-tipos');

      if (countUsuarios) {
         const usuariosSelect = document.getElementById('usuarios');
         if (usuariosSelect && window.jQuery) {
            const selecionados = window.jQuery('#usuarios').val();
            const total = selecionados ? selecionados.length : 0;
            countUsuarios.textContent = total + ' técnico' + (total !== 1 ? 's' : '') + ' selecionado' + (total !== 1 ? 's' : '');
         }
      }

      if (countEntidades) {
         const entidadesSelect = document.getElementById('entidades');
         if (entidadesSelect && window.jQuery) {
            const selecionados = window.jQuery('#entidades').val();
            const totalSelecionados = selecionados ? selecionados.length : 0;
            const totalDisponiveis = entidadesSelect.options.length;
            
            if (totalSelecionados === totalDisponiveis) {
               countEntidades.textContent = 'Todas as entidades selecionadas (' + totalSelecionados + ')';
            } else if (totalSelecionados > 0) {
               countEntidades.textContent = totalSelecionados + ' entidade' + (totalSelecionados !== 1 ? 's' : '') + ' selecionada' + (totalSelecionados !== 1 ? 's' : '');
            } else {
               countEntidades.textContent = 'Nenhuma entidade selecionada';
            }
         }
      }

      if (countTipos) {
         const tiposSelect = document.getElementById('tipos');
         if (tiposSelect && window.jQuery) {
            const selecionados = window.jQuery('#tipos').val();
            if (selecionados && selecionados.length > 0) {
               const textos = selecionados.map(val => {
                  return val === '1' ? 'Incidente' : 'Requisição';
               });
               countTipos.textContent = textos.join(' + ') + ' selecionado' + (selecionados.length !== 1 ? 's' : '');
            } else {
               countTipos.textContent = 'Nenhum tipo selecionado';
            }
         }
      }
   }

   // Atualizar summary do acordeon
   function atualizarSummaryAcordeon() {
      const summaryTecnicos = document.getElementById('summary-tecnicos');
      const summaryEntidades = document.getElementById('summary-entidades');
      const summaryTipos = document.getElementById('summary-tipos');

      if (summaryTecnicos) {
         const tecnicosSelect = document.getElementById('usuarios');
         if (tecnicosSelect && window.jQuery) {
            const selecionados = window.jQuery('#usuarios').val();
            const total = selecionados ? selecionados.length : 0;
            summaryTecnicos.textContent = total > 0 ? `${total} técnico${total > 1 ? 's' : ''}` : '';
         }
      }

      if (summaryEntidades) {
         const entidadesSelect = document.getElementById('entidades');
         if (entidadesSelect && window.jQuery) {
            const selecionados = window.jQuery('#entidades').val();
            const totalSelecionados = selecionados ? selecionados.length : 0;
            const totalDisponiveis = entidadesSelect.options.length;
            
            if (totalSelecionados === totalDisponiveis) {
               summaryEntidades.textContent = 'Todas as entidades';
            } else if (totalSelecionados > 0) {
               summaryEntidades.textContent = `${totalSelecionados} entidade${totalSelecionados > 1 ? 's' : ''}`;
            } else {
               summaryEntidades.textContent = '';
            }
         }
      }

      if (summaryTipos) {
         const tiposSelect = document.getElementById('tipos');
         if (tiposSelect && window.jQuery) {
            const selecionados = window.jQuery('#tipos').val();
            if (selecionados && selecionados.length > 0) {
               const textos = selecionados.map(val => {
                  return val === '1' ? 'Incidente' : 'Requisição';
               });
               summaryTipos.textContent = textos.join(' + ');
            } else {
               summaryTipos.textContent = '';
            }
         }
      }
   }

   // Configurar acordeon
   function setupAcordeon() {
      const filtrosHeader = document.getElementById('filtrosHeader');
      const filtrosContent = document.getElementById('filtrosContent');

      if (filtrosHeader && filtrosContent) {
         // Estado inicial baseado em resultados
         const temResultados = window.dadosRelatorio && window.dadosRelatorio.length > 0;
         if (temResultados) {
            filtrosContent.classList.add('collapsed');
            filtrosHeader.classList.add('collapsed');
         }

         filtrosHeader.addEventListener('click', function() {
            const isCollapsed = filtrosContent.classList.contains('collapsed');
            
            if (isCollapsed) {
               filtrosContent.classList.remove('collapsed');
               filtrosHeader.classList.remove('collapsed');
            } else {
               filtrosContent.classList.add('collapsed');
               filtrosHeader.classList.add('collapsed');
            }
         });
      }
   }

   // Configurar controles de entidades
   function setupEntityControls() {
      const btnTodas = document.getElementById('btn-todas-entidades');
      const btnLimpar = document.getElementById('btn-limpar-entidades');
      const entidadesSelect = document.getElementById('entidades');

      if (btnTodas && entidadesSelect && window.jQuery) {
         btnTodas.addEventListener('click', function() {
            window.jQuery('#entidades option').prop('selected', true);
            window.jQuery('#entidades').trigger('change');
            
            btnTodas.classList.add('active');
            btnLimpar.classList.remove('active');
         });
      }

      if (btnLimpar && entidadesSelect && window.jQuery) {
         btnLimpar.addEventListener('click', function() {
            window.jQuery('#entidades').val(null).trigger('change');
            
            btnLimpar.classList.add('active');
            btnTodas.classList.remove('active');
         });
      }
   }

   // Configurar Select2 com correções
function setupSelect2() {
   // Aguardar jQuery e Select2 estarem disponíveis
   setTimeout(function() {
      if (typeof window.jQuery !== 'undefined' && typeof window.jQuery.fn.select2 !== 'undefined') {
         const $ = window.jQuery;

         // Função para formatar usuários
         function formatUser(user) {
            if (!user.id) {
               return user.text;
            }
            
            const userOption = $('<div class="user-option">' +
                  '<div class="user-option-name">' + user.text + '</div>' +
                  '<div class="user-option-details">' +
                     'Login: ' + $(user.element).data('username') + ' | ' +
                     'Perfil: ' + $(user.element).data('profile') +
                  '</div>' +
               '</div>');
            
            return userOption;
         }
         
         function formatUserSelection(user) {
            return user.text;
         }
         
         function customMatcher(params, data) {
            if ($.trim(params.term) === '') {
               return data;
            }
            
            const term = params.term.toLowerCase();
            const text = data.text.toLowerCase();
            const username = $(data.element).data('username');
            const profile = $(data.element).data('profile');
            
            if (text.indexOf(term) > -1 || 
                (username && username.toLowerCase().indexOf(term) > -1) ||
                (profile && profile.toLowerCase().indexOf(term) > -1)) {
               return data;
            }
            
            return null;
         }

         // Configurar Select2 para usuários
         $('#usuarios').select2({
            placeholder: 'Digite para buscar técnicos...',
            allowClear: true,
            width: '100%',
            templateResult: formatUser,
            templateSelection: formatUserSelection,
            matcher: customMatcher,
            closeOnSelect: false
         }).on('select2:select', function (e) {
            // Limpar o campo de busca após seleção
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         }).on('select2:unselect', function (e) {
            // Limpar o campo de busca após remoção
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         });
         
         // Configurar Select2 para entidades
         $('#entidades').select2({
            placeholder: 'Digite para buscar entidades...',
            allowClear: true,
            width: '100%',
            closeOnSelect: false
         }).on('select2:select', function (e) {
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         }).on('select2:unselect', function (e) {
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         });
         
         // Configurar Select2 para tipos
         $('#tipos').select2({
            placeholder: 'Selecione os tipos...',
            allowClear: true,
            width: '100%',
            closeOnSelect: false
         }).on('select2:select', function (e) {
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         }).on('select2:unselect', function (e) {
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 1);
         });

         // Evento global para limpar busca ao fechar dropdown
         $(document).on('select2:close', function() {
            setTimeout(function() {
               $('.select2-search__field').val('');
            }, 50);
         });

         // Selecionar valores padrão
         if ($('#tipos').val() === null || $('#tipos').val().length === 0) {
            $('#tipos').val(['1', '2']).trigger('change');
         }

         // Selecionar todas as entidades por padrão se nenhuma estiver selecionada
         if ($('#entidades').val() === null || $('#entidades').val().length === 0) {
            $('#entidades option').prop('selected', true);
            $('#entidades').trigger('change');
         }

         // Eventos de mudança para atualizar contadores e summary
         $('#usuarios, #entidades, #tipos').on('change', function() {
            atualizarContadorSelecoes();
            atualizarSummaryAcordeon();
            
            // Atualizar estado dos botões de entidades
            if (this.id === 'entidades') {
               const selecionados = $(this).val();
               const totalDisponiveis = this.options.length;
               const btnTodas = document.getElementById('btn-todas-entidades');
               const btnLimpar = document.getElementById('btn-limpar-entidades');
               
               if (selecionados && selecionados.length === totalDisponiveis) {
                  btnTodas.classList.add('active');
                  btnLimpar.classList.remove('active');
               } else if (!selecionados || selecionados.length === 0) {
                  btnLimpar.classList.add('active');
                  btnTodas.classList.remove('active');
               } else {
                  btnTodas.classList.remove('active');
                  btnLimpar.classList.remove('active');
               }
            }
         });

         // Prevenir fechamento ao clicar fora
         $(document).on('select2:open', function() {
            document.querySelector('.select2-search__field').focus();
         });

         // Atualizar contadores inicial
         setTimeout(function() {
            atualizarContadorSelecoes();
            atualizarSummaryAcordeon();
         }, 100);

      } else {
         console.log('Select2 não disponível, usando selects nativos');
      }
   }, 500);
}

   // Configurar validação do formulário
   function setupFormValidation() {
      const formRelatorio = document.getElementById('formRelatorio');
      if (formRelatorio) {
         formRelatorio.addEventListener('submit', function(e) {
            const usuarios = document.getElementById('usuarios').value;
            const tipos = document.getElementById('tipos').value;
            const dataInicio = document.getElementById('data_inicio').value;
            const dataFim = document.getElementById('data_fim').value;
            
            if (!usuarios || (Array.isArray(usuarios) && usuarios.length === 0)) {
               alert('Por favor, selecione pelo menos um técnico.');
               e.preventDefault();
               return false;
            }
            
            if (!tipos || (Array.isArray(tipos) && tipos.length === 0)) {
               alert('Por favor, selecione pelo menos um tipo de ticket.');
               e.preventDefault();
               return false;
            }
            
            if (!dataInicio || !dataFim) {
               alert('Por favor, preencha as datas de início e fim.');
               e.preventDefault();
               return false;
            }
            
            if (new Date(dataInicio) > new Date(dataFim)) {
               alert('A data de início deve ser anterior à data de fim.');
               e.preventDefault();
               return false;
            }

            // Fechar acordeon ao submeter
            const filtrosContent = document.getElementById('filtrosContent');
            const filtrosHeader = document.getElementById('filtrosHeader');
            if (filtrosContent && filtrosHeader) {
               filtrosContent.classList.add('collapsed');
               filtrosHeader.classList.add('collapsed');
            }
            
            return true;
         });
      }
   }

   // Sistema de exportação PDF - versão original
// Sistema de exportação PDF - versão otimizada para layout
function setupPDFExport() {
   const btnExportarPdf = document.getElementById('btn-exportar-pdf');
   if (btnExportarPdf) {
      btnExportarPdf.addEventListener('click', function() {
         // Mostrar loading
         const originalText = this.innerHTML;
         this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Gerando PDF...';
         this.disabled = true;
         
         setTimeout(() => {
            const elemento = document.getElementById('conteudo-relatorio');
            
            if (!elemento) {
               alert('Elemento não encontrado');
               this.innerHTML = originalText;
               this.disabled = false;
               return;
            }
            
            const opt = {
               margin: [10, 10, 10, 10],
               filename: 'relatorio-comparativo-' + new Date().toISOString().split('T')[0] + '.pdf',
               image: { 
                  type: 'jpeg', 
                  quality: 0.98 
               },
               html2canvas: { 
                  scale: 1.5,
                  logging: false,
                  dpi: 150,
                  letterRendering: true,
                  useCORS: true,
                  allowTaint: true,
                  backgroundColor: '#ffffff',
                  width: 1400,
                  height: elemento.scrollHeight + 100,
                  onclone: function(clonedDoc) {
                     // CSS específico para PDF
                     const style = clonedDoc.createElement('style');
                     style.innerHTML = `
                        /* Reset e configurações base */
                        * {
                           box-sizing: border-box;
                           -webkit-print-color-adjust: exact !important;
                           color-adjust: exact !important;
                        }
                        
                        body {
                           font-family: Arial, sans-serif !important;
                           font-size: 12px !important;
                           line-height: 1.4 !important;
                           margin: 0 !important;
                           padding: 15px !important;
                           background: white !important;
                           color: #333 !important;
                           width: 100% !important;
                           max-width: none !important;
                        }
                        
                        /* Container principal */
                        .container, #conteudo-relatorio {
                           width: 100% !important;
                           max-width: 100% !important;
                           margin: 0 !important;
                           padding: 0 !important;
                           overflow: visible !important;
                        }
                        
                        /* Filtros e cabeçalho */
                        .filters-section, .period-info {
                           width: 100% !important;
                           margin-bottom: 15px !important;
                           page-break-inside: avoid !important;
                        }
                        
                        .filters-summary {
                           background: #f8f9fa !important;
                           padding: 10px !important;
                           border: 1px solid #e0e0e0 !important;
                           border-radius: 5px !important;
                           margin-bottom: 15px !important;
                        }
                        
                        /* Títulos */
                        h1, h2, h3, h4 {
                           color: #333 !important;
                           margin: 10px 0 8px 0 !important;
                           font-weight: bold !important;
                           page-break-after: avoid !important;
                        }
                        
                        h1 { font-size: 18px !important; }
                        h2 { font-size: 16px !important; }
                        h3 { font-size: 14px !important; }
                        h4 { font-size: 13px !important; }
                        
                        /* Seções de KPIs */
                        .kpi-section {
                           width: 100% !important;
                           display: flex !important;
                           flex-wrap: wrap !important;
                           gap: 15px !important;
                           margin-bottom: 20px !important;
                           page-break-inside: avoid !important;
                        }
                        
                        .kpi-card {
                           flex: 1 1 30% !important;
                           min-width: 250px !important;
                           background: #f8f9fa !important;
                           border: 1px solid #e0e0e0 !important;
                           border-radius: 5px !important;
                           padding: 15px !important;
                           text-align: center !important;
                        }
                        
                        .kpi-value {
                           font-size: 24px !important;
                           font-weight: bold !important;
                           color: #2c5aa0 !important;
                           margin: 5px 0 !important;
                        }
                        
                        .kpi-label {
                           font-size: 11px !important;
                           color: #666 !important;
                           text-transform: uppercase !important;
                        }
                        
                        /* Tabelas */
                        table {
                           width: 100% !important;
                           border-collapse: collapse !important;
                           margin: 15px 0 !important;
                           font-size: 11px !important;
                           page-break-inside: auto !important;
                        }
                        
                        th, td {
                           border: 1px solid #ddd !important;
                           padding: 8px 6px !important;
                           text-align: left !important;
                           vertical-align: top !important;
                        }
                        
                        th {
                           background-color: #f2f2f2 !important;
                           font-weight: bold !important;
                           font-size: 10px !important;
                           text-align: center !important;
                        }
                        
                        /* Gráficos */
                        .chart-container {
                           width: 100% !important;
                           margin: 15px 0 !important;
                           padding: 10px !important;
                           border: 1px solid #e0e0e0 !important;
                           border-radius: 5px !important;
                           background: white !important;
                           page-break-inside: avoid !important;
                        }
                        
                        .chart-title {
                           font-size: 14px !important;
                           font-weight: bold !important;
                           margin-bottom: 10px !important;
                           text-align: center !important;
                           color: #333 !important;
                        }
                        
                        canvas {
                           max-width: 100% !important;
                           height: auto !important;
                           display: block !important;
                           margin: 0 auto !important;
                        }
                        
                        /* Rankings e listas */
                        .ranking-section {
                           width: 100% !important;
                           margin-bottom: 20px !important;
                           page-break-inside: avoid !important;
                        }
                        
                        .ranking-item {
                           display: flex !important;
                           justify-content: space-between !important;
                           padding: 8px !important;
                           border-bottom: 1px solid #eee !important;
                        }
                        
                        /* Grids responsivos */
                        .dashboard-grid {
                           display: grid !important;
                           grid-template-columns: 1fr 1fr !important;
                           gap: 15px !important;
                           margin-bottom: 20px !important;
                        }
                        
                        .dashboard-item {
                           break-inside: avoid !important;
                           page-break-inside: avoid !important;
                        }
                        
                        /* Quebras de página */
                        .page-break {
                           page-break-before: always !important;
                        }
                        
                        .no-break {
                           page-break-inside: avoid !important;
                        }
                        
                        /* Esconder elementos desnecessários */
                        .modal, .tooltip, .dropdown-menu, 
                        .btn-group, .accordion-toggle,
                        script, .hidden-print {
                           display: none !important;
                        }
                        
                        /* Ajustes específicos para elementos do GLPI */
                        .form-control, .select2-container {
                           display: none !important;
                        }
                        
                        /* Cores específicas para impressão */
                        .text-success { color: #28a745 !important; }
                        .text-danger { color: #dc3545 !important; }
                        .text-warning { color: #ffc107 !important; }
                        .text-info { color: #17a2b8 !important; }
                        .text-primary { color: #007bff !important; }
                        
                        /* Badges e indicadores */
                        .badge {
                           padding: 3px 6px !important;
                           border-radius: 3px !important;
                           font-size: 10px !important;
                           font-weight: bold !important;
                        }
                        
                        .badge-success { background-color: #28a745 !important; color: white !important; }
                        .badge-danger { background-color: #dc3545 !important; color: white !important; }
                        .badge-warning { background-color: #ffc107 !important; color: black !important; }
                        .badge-info { background-color: #17a2b8 !important; color: white !important; }
                     `;
                     clonedDoc.head.appendChild(style);
                     
                     // Remover elementos desnecessários
                     const elementsToRemove = clonedDoc.querySelectorAll('script, .modal, .tooltip, .dropdown-menu, .btn-group:not(.chart-controls)');
                     elementsToRemove.forEach(el => el.remove());
                     
                     // Forçar visibilidade de gráficos
                     const charts = clonedDoc.querySelectorAll('canvas');
                     charts.forEach(chart => {
                        chart.style.display = 'block';
                        chart.style.visibility = 'visible';
                     });
                  }
               },
               jsPDF: { 
                  unit: 'mm', 
                  format: 'a4', 
                  orientation: 'landscape',
                  putOnlyUsedFonts: true,
                  floatPrecision: 16
               }
            };
            
            html2pdf().set(opt).from(elemento).save().then(() => {
               btnExportarPdf.innerHTML = originalText;
               btnExportarPdf.disabled = false;
            }).catch((error) => {
               console.error('Erro ao gerar PDF:', error);
               alert('Erro ao gerar PDF: ' + error.message);
               btnExportarPdf.innerHTML = originalText;
               btnExportarPdf.disabled = false;
            });
            
         }, 1000);
      });
   }
}

   // Função para redimensionar gráficos
   function resizeCharts() {
      Object.keys(chartInstances).forEach(function(key) {
         if (chartInstances[key]) {
            chartInstances[key].resize();
         }
      });
   }

   // Função principal de inicialização
   function initializeRelatorio() {
      // Configurar componentes básicos
      setupModalEvents();
      setupAcordeon();
      setupSelect2();
      setupEntityControls();
      setupFormValidation();
      setupPDFExport();
      
      // Inicializar gráficos se houver dados
      setTimeout(function() {
         if (window.dadosRelatorio && window.dadosRelatorio.length > 0) {
            // Mostrar botão de exportar
            const btnExportar = document.getElementById('btn-exportar-pdf');
            if (btnExportar) {
               btnExportar.classList.add('show');
            }
            
            // Criar gráficos principais
            if (document.getElementById('chartEvolucao')) {
               criarGraficoEvolucao();
            }
            
            if (document.getElementById('chartPrimeiraResposta')) {
               criarGraficoPrimeiraResposta();
            }
            
            if (document.getElementById('chartVolumes')) {
               criarGraficoVolumes();
            }
            
            if (document.getElementById('chartReincidencia')) {
               criarGraficoReincidencia();
            }
            
            if (document.getElementById('chartComplexidade')) {
               criarGraficoComplexidade();
            }
            
            if (document.getElementById('chartEscalacao')) {
               criarGraficoEscalacao();
            }
            
            if (document.getElementById('chartSLA')) {
               criarGraficoSLA();
            }
            
            if (document.getElementById('chartPadraoTrabalho')) {
               criarGraficoPadraoTrabalho();
            }

            // Criar heatmap se houver dados
            if (window.dadosHeatmap && window.dadosHeatmap.length > 0 && document.getElementById('chartHeatmap')) {
               atualizarHeatmap(0);
               setupHeatmapNavigation();
            }
            
            // Configurar controles
            setupChartControls();
            setupTableSorting();
         }
      }, 300);
   }

   // Adicionar listener de resize com debounce
   let resizeTimeout;
   window.addEventListener('resize', function() {
      clearTimeout(resizeTimeout);
      resizeTimeout = setTimeout(function() {
         resizeCharts();
      }, 250);
   });

   // Aguardar carregamento completo do DOM
   if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initializeRelatorio);
   } else {
      initializeRelatorio();
   }

   // Limpar instâncias ao sair da página
   window.addEventListener('beforeunload', function() {
      Object.keys(chartInstances).forEach(function(key) {
         if (chartInstances[key]) {
            chartInstances[key].destroy();
            chartInstances[key] = null;
         }
      });
   });

})();