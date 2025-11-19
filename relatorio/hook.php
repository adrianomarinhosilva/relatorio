<?php

/**
 * Instalação do plugin
 */
function plugin_relatorio_install() {
   global $DB;

   $profileRight = new ProfileRight();
   
   // Buscar todos os perfis
   $profiles = $DB->request(['FROM' => 'glpi_profiles']);
   
   foreach ($profiles as $profile) {
      // Verificar se já existe
      $existing = $DB->request([
         'FROM'  => 'glpi_profilerights',
         'WHERE' => [
            'profiles_id' => $profile['id'],
            'name'        => 'plugin_relatorio'
         ]
      ]);

      if (count($existing) == 0) {
         // Adicionar permissão completa para Super-Admin
         $rights = 0;
         if ($profile['name'] == 'Super-Admin') {
            $rights = READ | UPDATE;
         }
         
         $profileRight->add([
            'profiles_id' => $profile['id'],
            'name'        => 'plugin_relatorio',
            'rights'      => $rights
         ]);
      }
   }

   return true;
}

/**
 * Desinstalação do plugin
 */
function plugin_relatorio_uninstall() {
   global $DB;

   // Remover todos os direitos do plugin
   $DB->delete('glpi_profilerights', ['name' => 'plugin_relatorio']);

   return true;
}