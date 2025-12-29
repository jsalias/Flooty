<?php
// config.php

return [
  'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'footy',
    'user' => 'root',
    'pass' => '',
    'charset' => 'utf8mb4'
  ],

  'app' => [
    'base_url'    => 'http://localhost/footy/public',

    // 📁 PHP guarda en /public/uploads
    'uploads_dir' => dirname(__DIR__) . '/public/uploads',

    // 🌐 El navegador accede a lo MISMO
    'uploads_url' => '/footy/public/uploads'
  ],

  'security' => [
    'session_name' => 'footy_sess',
    'csrf_key'     => 'cambia-esto-por-una-clave-larga-segura'
  ]
];
