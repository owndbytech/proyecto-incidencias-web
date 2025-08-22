# 📍 Sistema de Reporte de Incidencias v1.0

Este es un proyecto universitario para la materia de Desarrollo de Páginas Web. Consiste en una aplicación web completa desarrollada en PHP y MySQL que permite a los ciudadanos reportar incidencias geolocalizadas y a un equipo de validadores gestionar y visualizar estos reportes.

---
## ✨ Funcionalidades Principales

### Para el Público y Reporteros:
* **Mapa Interactivo:** Visualización de incidencias publicadas en las últimas 24 horas usando Leaflet.js.
* **Clustering:** Agrupación automática de marcadores en zonas con alta densidad de reportes.
* **Detalles en Modal:** Al hacer clic en una incidencia, se abre una ventana con todos los detalles, fotos y comentarios.
* **Registro de Usuarios con Google:** Inicio de sesión seguro usando cuentas de Google para poder reportar.
* **Formulario de Reporte Completo:** Formulario dinámico para registrar nuevas incidencias, incluyendo ubicación seleccionada en el mapa y subida de múltiples fotos.
* **Filtros Avanzados:** Búsqueda de incidencias por título, tipo, provincia y rango de fecha.
* **Sistema de Comentarios:** Los usuarios registrados pueden dejar comentarios en las incidencias publicadas.
* **Sugerencia de Correcciones:** Los usuarios pueden proponer cambios a los datos de una incidencia para que sean revisadas.

### Para el Panel de Administración (`/super`):
* **Login Seguro:** Acceso restringido para el rol de "Validador" con email y contraseña.
* **Dashboard de Validación:** Panel para visualizar, **Aprobar** o **Rechazar** incidencias pendientes.
* **Gestión de Catálogos:** Interfaz para administrar los datos maestros del sistema (Provincias, Municipios, etc.).
* **Estadísticas Dinámicas:** Visualización de un gráfico de barras con el total de incidencias por tipo.
* **Unión de Duplicados:** Herramienta para consolidar reportes duplicados.



---
## 🛠️ Tecnologías Utilizadas

* **Backend:** PHP 8
* **Base de Datos:** MySQL
* **Frontend:** HTML5, CSS3, JavaScript (ES6+)
* **Librerías Principales:**
    * [Leaflet.js](https://leafletjs.com/) para los mapas interactivos.
    * [Leaflet.markercluster](https://github.com/Leaflet/Leaflet.markercluster) para la agrupación de marcadores.
    * [Chart.js](https://www.chartjs.org/) para los gráficos de estadísticas.
    * [Google Identity Services](https://developers.google.com/identity) para la autenticación.
* **Servidor Local:** Apache (XAMPP/WAMP/MAMP)

---
## 🚀 Instalación y Puesta en Marcha Local

Para ejecutar este proyecto en un entorno local, sigue estos pasos:

1.  **Clonar el Repositorio:**
    ```bash
    git clone [URL-DE-TU-REPOSITORIO]
    ```

2.  **Base de Datos:**
    * Asegúrate de tener un servidor de MySQL funcionando.
    * Usa un gestor como phpMyAdmin.
    * Importa el archivo `schema.sql` para crear todas las tablas y la estructura necesaria.
    * Opcional: Ejecuta el script SQL proporcionado para insertar datos de prueba en los catálogos.

3.  **Configuración del Backend:**
    * En la carpeta `incidencias/api/`, abre `config.php` y ajusta las credenciales de tu base de datos local (`db_name`, `db_user`, `db_pass`).

4.  **Configuración del Frontend:**
    * Abre el archivo `incidencias/public/app.js`.
    * Busca la línea `client_id:` y reemplaza el valor de ejemplo con tu propio **ID de Cliente de Google**.

5.  **Crear Usuario Validador:**
    * Ejecuta la consulta SQL proporcionada para insertar el usuario `admin@incidencias.com` con la contraseña `123456` en la tabla `usuarios`.

6.  **Ejecutar el Proyecto:**
    * Coloca la carpeta del proyecto en el directorio `htdocs` o `www` de tu servidor local.
    * Accede a la aplicación a través de tu navegador en la URL: `http://localhost/nombre-de-la-carpeta-del-proyecto/incidencias/public/`