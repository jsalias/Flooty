# Footy — Instalación local (XAMPP)

1) Copiá la carpeta `footy` dentro de `C:\xampp\htdocs` (Windows) o `/Applications/XAMPP/htdocs` (macOS).
2) Importá `sql/schema.sql` en phpMyAdmin (crea la BD y tablas).
3) Renombrá `config/config.example.php` a `config/config.php` y ajustá `base_url` si tu ruta cambia.
4) Asegurate de que la carpeta `uploads/` tenga permisos de escritura.
5) Abrí en el navegador: `http://localhost/footy/public/index.php`.

### Acceso admin
- Email: `admin@footy.local`
- Clave: `Admin123!` (cambiala en producción)
