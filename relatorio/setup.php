<?php

define('PLUGIN_RELATORIO_VERSION', '1.1.0');
define('PLUGIN_RELATORIO_MIN_GLPI', '10.0.0');
define('PLUGIN_RELATORIO_MAX_GLPI', '10.0.99');

/**
 * Inicialização do plugin
 */
function plugin_init_relatorio() {
   global $PLUGIN_HOOKS;

   $PLUGIN_HOOKS['csrf_compliant']['relatorio'] = true;

   $plugin = new Plugin();
   
   if ($plugin->isInstalled('relatorio') && $plugin->isActivated('relatorio')) {
      
      Plugin::registerClass('PluginRelatorioProfile', ['addtabon' => 'Profile']);
      
      $PLUGIN_HOOKS['change_profile']['relatorio'] = ['PluginRelatorioProfile', 'initProfile'];

      if (Session::haveRight('plugin_relatorio', READ)) {
         $PLUGIN_HOOKS['menu_toadd']['relatorio'] = ['tools' => 'PluginRelatorioMenu'];
      }
   }
}

/**
 * Versão do plugin
 */
function plugin_version_relatorio() {
   return [
      'name'           => 'Relatórios Avançados ITIL',
      'version'        => PLUGIN_RELATORIO_VERSION,
      'author'         => 'Desenvolvedor GLPI',
      'license'        => 'GPLv2+',
      'homepage'       => '',
      'requirements'   => [
         'glpi' => [
            'min' => PLUGIN_RELATORIO_MIN_GLPI,
            'max' => PLUGIN_RELATORIO_MAX_GLPI
         ]
      ]
   ];
}

/**
 * Verificar pré-requisitos
 */
function plugin_relatorio_check_prerequisites() {
   if (version_compare(GLPI_VERSION, PLUGIN_RELATORIO_MIN_GLPI, 'lt') 
       || version_compare(GLPI_VERSION, PLUGIN_RELATORIO_MAX_GLPI, 'gt')) {
      echo "Este plugin requer GLPI >= " . PLUGIN_RELATORIO_MIN_GLPI . " e < " . PLUGIN_RELATORIO_MAX_GLPI;
      return false;
   }
   return true;
}

/**
 * Verificar configuração
 */
function plugin_relatorio_check_config() {
   return true;
}