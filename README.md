# Ballet Folclórico de Cochabamba (BFC)

Sistema de gestión integral para el Ballet Folclórico de Cochabamba.

## Descripción

Plataforma web para la administración de:
- Bailarines y registro de miembros
- Catálogo de vestuarios
- Gestión de préstamos de vestuario
- Control de funciones y presentaciones
- Portal público de presentación institucional

## Tech Stack

- **Backend:** PHP 8.0+
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Base de Datos:** MySQL/MariaDB
- **Servidor:** Apache/Nginx con PHP-FPM

## Estructura del Proyecto

```
BFC/
├── assets/images/           # Imágenes institucionales
├── config/                  # Configuración central y compatibilidad
│   ├── app.php
│   └── config.php
├── css/                     # tokens, base, components, public, dashboard
├── includes/
│   ├── admin/               # Vistas de administración con handlers PRG
│   ├── components/          # Parciales PHP reutilizables
│   └── db.php               # Adaptador a Database.php
├── js/main.js               # Interacciones vanilla
├── mysql/bfc.sql            # Dump sin cambios de esquema
├── src/Helpers/             # Database, Auth y Uploader
├── uploads/                 # Imágenes cargadas, excluidas de Git
├── admin.php
├── bailarin.php
├── index.php
├── login.php
├── logout.php
└── README.md
```

## Requisitos del Sistema

- PHP 8.0 o superior
- MySQL 5.7+ / MariaDB 10.3+
- Extensiones PHP: PDO, mbstring, json, session
- Servidor Web (Apache/Nginx)
- XAMPP, WAMP, MAMP o similar

## Instalación

### 1. Requisitos Previos

```bash
# Verificar versión de PHP
php -v

# Verificar extensiones necesarias
php -m | grep -E "pdo|mbstring|json"
```

### 2. Configurar Base de Datos

```bash
# Docker inicializa mysql/bfc.sql automáticamente al crear el volumen.
# Importación manual: mysql -u root -p BFC < mysql/bfc.sql
```

### 3. Configurar Conexión

Copiar `.env.example` como `.env` y cambiar los valores de `MYSQL_PASSWORD` y `MYSQL_ROOT_PASSWORD` antes de iniciar Docker. `.env` está excluido de Git; la aplicación lee estas variables al iniciar.

### 4. Configuración de Servidor

#### XAMPP
1. Copiar el proyecto a `C:\xampp\htdocs\BFC\`
2. Acceder via `http://localhost/BFC/`

#### Virtual Host (Apache)
```apache
<VirtualHost *:80>
    ServerName bfc.local
    DocumentRoot "C:/xampp/htdocs/BFC"
    <Directory "C:/xampp/htdocs/BFC">
        Options Indexes FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### 5. Acceso

Usa las cuentas provisionadas por la organización y cambia cualquier contraseña inicial después del primer acceso. No publiques credenciales en este archivo.

## Uso del Sistema

### Panel de Administración (`admin.php`)

Gestión completa del sistema:
- **Dashboard:** Resumen de estadísticas
- **Bailarines:** CRUD de miembros
- **Vestuario:** Catálogo e inventario
- **Funciones:** Gestión de presentaciones
- **Préstamos:** Aprobación y seguimiento

### Portal del Bailarín (`bailarin.php`)

Para bailarines registrados:
- Ver catálogo de vestuarios disponibles
- Solicitar préstamos para funciones
- Historial de solicitudes

### Página Pública (`index.php`)

Portal institucional:
- Información del ballet
- Galería de presentaciones
- Viajes y tours
- Historia y misión
- Datos de contacto

## Arquitectura

### Flujo de Solicitud Típica

```
Navegador
    ↓
public/*.php (Punto de entrada)
    ↓
includes/db.php (adaptador PDO de `src/Helpers/Database.php`)
    ↓
includes/admin/*.php (Lógica)
    ↓
HTML/CSS/JS (Vista)
    ↓
Navegador (Render)
```

### Seguridad Implementada

- Contraseñas hasheadas con bcrypt
- Consultas preparadas (PDO Prepared Statements)
- Validación de entrada de usuario
- Sesiones PHP seguras
- Protección contra XSS (htmlspecialchars)
- Protección contra SQL Injection (prepared statements)

## Estándares de Código

### Convenciones de Nombres

| Elemento | Convención | Ejemplo |
|----------|------------|---------|
| Archivos PHP | PascalCase | `BailarinesController.php` |
| Funciones | camelCase | `uploadImage()` |
| Variables | camelCase | `$bailarinData` |
| Constantes | UPPER_SNAKE | `MAX_UPLOAD_SIZE` |
| Clases | PascalCase | `Database` |
| Métodos | camelCase | `getConnection()` |

### Estructura de Archivos Include

```php
<?php
// Archivo: includes/admin/bailarines.php

// 1. Manejo de acciones POST/GET
if (isset($_GET['delete'])) { ... }

// 2. Obtención de datos
$bailarines = $pdo->query("SELECT...")->fetchAll();
?>

<!-- 3. HTML/Vista -->
<div class="table">
    <?php foreach ($bailarines as $b): ?>
    ...
    <?php endforeach; ?>
</div>

<!-- 4. JavaScript -->
<script>
    // Funciones JS
</script>
```

### Nomenclatura de Variables

```php
// Colecciones (plural)
$bailarines = [...]    // Array de bailarines
$vestuarios = [...]    // Array de vestuario

// Modelo (singular)
$bailarin = [...]      // Un bailarín específico
$vestuario = [...]     // Un vestuario específico

// Datos de formulario
$bailarinData = [...]  // Datos procesados
$formInput = [...]      // Input directo
```

## Contribución

### Flujo de Trabajo

1. **Crear rama feature**
   ```bash
   git checkout -b feature/nueva-funcionalidad
   ```

2. **Desarrollar** con mensajes de commit claros

3. **Testing** verificar cambios localmente

4. **Push** y crear Pull Request

### Reglas de Contribución

- Mantener compatibilidad hacia atrás
- Documentar funciones complejas
- Usar inglés para código, español para contenido visible
- Verificar que no haya errores de sintaxis

## API Reference (Futuro)

Endpoints planificados para API REST:

```
GET    /api/v1/bailarines        # Listar bailarines
POST   /api/v1/bailarines        # Crear bailarín
GET    /api/v1/bailarines/{id}   # Ver bailarín
PUT    /api/v1/bailarines/{id}   # Actualizar bailarín
DELETE /api/v1/bailarines/{id}   # Eliminar bailarín

GET    /api/v1/vestuarios        # Listar vestuario
POST   /api/v1/vestuarios       # Crear vestuario

GET    /api/v1/prestamos         # Listar préstamos
POST   /api/v1/prestamos        # Crear préstamo
PATCH  /api/v1/prestamos/{id}   # Actualizar estado
```

## Estructura de Base de Datos

El backend se adapta al dump existente `mysql/bfc.sql`. Las tablas y columnas son:

- `admin`: `id`, `usuario`, `password`, `nombre`, `creado_en`.
- `bailarines`: `id`, `nombre`, `email`, `telefono`, `genero`, `password`, `activo`, `creado_en`.
- `vestuarios`: `id`, `nombre`, `descripcion`, `talla`, `genero`, `cantidad_total`, `cantidad_disponible`, `imagen`, `creado_en`.
- `funciones`: `id`, `nombre`, `fecha`, `lugar`, `descripcion`, `creado_en`.
- `prestamos`: `id`, `bailarin_id`, `vestuario_id`, `funcion_id`, `fecha_solicitud`, `fecha_devolucion`, `estado`, `observaciones`.

`prestamos.bailarin_id`, `prestamos.vestuario_id` y `prestamos.funcion_id` son claves foráneas a sus tablas respectivas. El dump no define una fecha límite de devolución ni una foto del bailarín; la interfaz usa la fecha de la función para señalar préstamos que requieren revisión y muestra un avatar de iniciales.

## Solución de Problemas

### Error: "Connection refused"
- Verificar que MySQL esté ejecutándose
- Revisar las variables de entorno definidas en `.env`

### Error: "Table 'bfc.vestuarios' doesn't exist"
- Ejecutar `mysql/bfc.sql` para crear las tablas

### Sesión no inicia
- Verificar permisos de escritura en `session.save_path`
- Limpiar cookies del navegador

## Licencia y Contacto

**Copyright** © 2024 Ballet Folclórico de Cochabamba. Todos los derechos reservados.

**Contacto:**
- Email: contacto@bfc.bo
- Teléfono: +591 72706455
- Dirección: Pasaje F. #123 entre Santa Cruz y Tomas Frias, Cochabamba, Bolivia

---

*Actualizado en diciembre de 2026*


## Ajustes futuros

- **Colores y tipografía:** `css/tokens.css` contiene paleta, escalas, radios, sombras y transiciones. `css/variables.css` permanece como alias de compatibilidad.
- **Reglas y límites:** `config/app.php` centraliza roles, estados de préstamo, límites y formatos de carga, rutas y parámetros de sesión.
- **Componentes de interfaz:** `includes/components/` contiene KPI, badges, miniaturas con fallback, modal, barra de tabla y estado vacío.
- **Estilos por responsabilidad:** `css/base.css`, `css/components.css` y `css/public.css` se importan desde `css/style.css`; `css/dashboard.css` y `css/login.css` se cargan solo en sus pantallas.
