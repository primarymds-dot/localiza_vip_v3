<?php

return [

  /*
  |--------------------------------------------------------------------------
  | Armazenamento de backups
  |--------------------------------------------------------------------------
  */

  'path' => storage_path('backups'),

  'schedule_time' => env('BACKUP_SCHEDULE_TIME', '02:00'),

  'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),

  'mysqldump_binary' => env('MYSQLDUMP_PATH', 'mysqldump'),

  'mysql_binary' => env('MYSQL_PATH', 'mysql'),

  /*
  | Tabelas prioritarias (exportacao PHP quando mysqldump indisponivel).
  | Ordem respeita dependencias de chave estrangeira.
  */
  'tables' => [
    'permissions',
    'roles',
    'role_has_permissions',
    'configuracoes',
    'modulos',
    'planos',
    'users',
    'model_has_roles',
    'model_has_permissions',
  ],

];
