<?php

if (!defined('GLPI_ROOT')) {
   die("Acesso direto não permitido");
}

class PluginRelatorioMenu extends CommonGLPI {

   static $rightname = 'plugin_relatorio';

   static function getMenuName() {
      return __('Relatórios Avançados ITIL', 'relatorio');
   }

   static function getMenuContent() {
      $menu = [];
      
      if (Session::haveRight('plugin_relatorio', READ)) {
         $menu['title'] = self::getMenuName();
         $menu['page']  = '/plugins/relatorio/front/relatorio.php';
         $menu['icon']  = 'fas fa-chart-bar';
      }

      return $menu;
   }
}