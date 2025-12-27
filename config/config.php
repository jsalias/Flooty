<?php
// config.php

return [
  'db' => [
    'host' => '127.0.0.1',
    'port' => 3306,
    'name' => 'footy',
    'user' => 'root', // XAMPP por defecto
    'pass' => '',     // XAMPP por defecto
    'charset' => 'utf8mb4'
  ],

  'app' => [
    // URL base del frontend público
    'base_url'    => 'http://localhost/footy/public',

    // 📁 Ruta FÍSICA real en disco (PHP escribe acá)
    // C:\xampp\htdocs\footy\uploads
    'uploads_dir' => dirname(__DIR__) . '/uploads',

    // 🌐 Ruta PÚBLICA para el navegador
    // http://localhost/footy/uploads
    'uploads_url' => '/footy/uploads'
  ],

  'security' => [
    'session_name' => 'footy_sess',
    'csrf_key'     => 'cambia-esto-por-una-clave-larga-segura'
  ]
];
