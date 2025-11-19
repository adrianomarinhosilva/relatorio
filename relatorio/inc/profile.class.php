<?php

if (!defined('GLPI_ROOT')) {
   die("Acesso direto não permitido");
}

class PluginRelatorioProfile extends CommonDBTM {

   static $rightname = 'profile';

   static function initProfile() {
      global $DB;

      if (isset($_SESSION['glpiactiveprofile']['id'])) {
         $profile_id = $_SESSION['glpiactiveprofile']['id'];

         $iterator = $DB->request([
            'FROM'  => 'glpi_profilerights',
            'WHERE' => [
               'profiles_id' => $profile_id,
               'name'        => 'plugin_relatorio'
            ]
         ]);

         if (count($iterator) > 0) {
            $data = $iterator->current();
            $_SESSION['glpiactiveprofile']['plugin_relatorio'] = $data['rights'];
         } else {
            $_SESSION['glpiactiveprofile']['plugin_relatorio'] = 0;
         }
      }
   }

   function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'Profile' && $item->getField('interface') != 'helpdesk') {
         return __('Relatórios Avançados ITIL', 'relatorio');
      }
      return '';
   }

   static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         $profile_id = $item->getID();
         self::showForProfile($profile_id);
      }
      return true;
   }

   static function showForProfile($profiles_id) {
      global $DB;

      if (!Session::haveRight('profile', READ)) {
         return false;
      }

      $canedit = Session::haveRight('profile', UPDATE);
      $profile = new Profile();
      
      if (!$profile->getFromDB($profiles_id)) {
         return false;
      }

      echo "<div class='spaced'>";
      
      if ($canedit) {
         echo "<form method='post' action='" . $profile->getFormURL() . "'>";
      }

      $rights = [
         [
            'itemtype' => 'PluginRelatorioMenu',
            'label'    => __('Relatórios Avançados ITIL', 'relatorio'),
            'field'    => 'plugin_relatorio',
            'rights'   => [
               READ   => __('Read'),
               UPDATE => __('Update')
            ]
         ]
      ];

      $profile->displayRightsChoiceMatrix($rights, [
         'canedit'       => $canedit,
         'default_class' => 'tab_bg_2',
         'title'         => __('Relatórios Avançados ITIL', 'relatorio')
      ]);

      if ($canedit) {
         echo "<div class='center'>";
         echo Html::hidden('id', ['value' => $profiles_id]);
         echo Html::submit(_sx('button', 'Save'), ['name' => 'update', 'class' => 'btn btn-primary']);
         echo "</div>";
         Html::closeForm();
      }

      echo "</div>";
   }

   static function install(Migration $migration) {
      global $DB;

      $profiles = $DB->request(['FROM' => 'glpi_profiles']);
      
      foreach ($profiles as $profile) {
         $existing = $DB->request([
            'FROM'  => 'glpi_profilerights',
            'WHERE' => [
               'profiles_id' => $profile['id'],
               'name'        => 'plugin_relatorio'
            ]
         ]);

         if (count($existing) == 0) {
            $rights = 0;
            if ($profile['name'] == 'Super-Admin') {
               $rights = READ | UPDATE;
            }
            
            $DB->insert('glpi_profilerights', [
               'profiles_id' => $profile['id'],
               'name'        => 'plugin_relatorio',
               'rights'      => $rights
            ]);
         }
      }
   }

   static function uninstall() {
      global $DB;

      $DB->delete('glpi_profilerights', [
         'name' => 'plugin_relatorio'
      ]);
   }

   static function createFirstAccess($profiles_id) {
      global $DB;

      $existing = $DB->request([
         'FROM'  => 'glpi_profilerights',
         'WHERE' => [
            'profiles_id' => $profiles_id,
            'name'        => 'plugin_relatorio'
         ]
      ]);

      if (count($existing) == 0) {
         $DB->insert('glpi_profilerights', [
            'profiles_id' => $profiles_id,
            'name'        => 'plugin_relatorio',
            'rights'      => 0
         ]);
      }
   }
}