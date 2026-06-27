# 💰 FinControl — Para InfinityFree

## 📁 Estructura
```
fincontrol/
├── index.html          ← App completa
├── .htaccess           ← Seguridad y HTTPS
├── api/
│   ├── config.php      ← ⚠️ EDITAR CON TUS DATOS
│   ├── database.sql    ← Ejecutar en phpMyAdmin
│   ├── login.php
│   ├── datos.php
│   ├── logout.php
│   ├── health.php
│   └── .htaccess
└── README.md
```

---

## 🚀 Pasos para publicar en InfinityFree

### PASO 1 — Crear cuenta
Ve a **infinityfree.com** → Registrarse gratis → Crear hosting account.

### PASO 2 — Crear base de datos
Panel InfinityFree → **MySQL Databases** → Create Database
- Anota: **Host**, **Database name**, **Username**, **Password**

### PASO 3 — Ejecutar SQL
Panel → **phpMyAdmin** → selecciona tu BD → pestaña **SQL**
Pega el contenido de `api/database.sql` → **Go**

### PASO 4 — Editar config.php
```php
define('DB_HOST', 'sql200.infinityfree.com'); // ← El que te dieron
define('DB_NAME', 'if0_00000000_fincontrol'); // ← Tu BD
define('DB_USER', 'if0_00000000');            // ← Tu usuario
define('DB_PASS', 'tu_clave_aqui');           // ← Tu clave
define('ALLOWED_ORIGIN', 'https://tudominio.infinityfreeapp.com');
```

### PASO 5 — Subir archivos
Panel → **File Manager** → carpeta `htdocs` → subir todo

### PASO 6 — Verificar
Abre: `https://tudominio.infinityfreeapp.com/api/health.php`
Debe mostrar: `"api":"ok"` y `"db":"ok"`

### PASO 7 — Entrar
- Usuario: `admin`
- Contraseña: `admin123`
- **Cambiar contraseña en Configuración → Seguridad**

---

## 💾 Los datos NO se pierden
- Viven en MySQL en el servidor de InfinityFree
- Subir archivos nuevos nunca toca la BD
- Usa **Exportar datos** semanalmente como backup extra
