# Sistema de ventas

Aplicación web para gestionar clientes, productos, ventas y stock, hecha con Laravel 12 y MySQL.

## Funcionalidades

- **Clientes, categorías y productos:** registro, edición y búsqueda.
- **Ventas:** registro con varios productos, que calcula el total y descuenta el stock; boletas y facturas, comprobante en PDF, ticket para imprimir y exportación a CSV.
- **Stock:** entradas y salidas, con validación para no retirar más de lo disponible.
- **Reportes:** ventas por fecha y por usuario, productos más vendidos, alertas de stock y kardex.
- **Usuarios y roles:** administrador, supervisor y vendedor. Cada rol accede solo a sus secciones.
- **Registro de actividad:** historial de acciones, visible para el administrador.

## Tecnologías

PHP 8.2, Laravel 12, MySQL, Blade, AdminLTE y DomPDF.

## Instalación

Necesitas PHP 8.2 o superior, Composer, Node.js y MySQL.

1. Crea una base de datos vacía en MySQL llamada `sistema_ventas`.
2. Descarga el proyecto e instala las dependencias:

   ```bash
   git clone https://github.com/jhonReyCerna/SISTEMA_VENTAS.git
   cd SISTEMA_VENTAS
   composer install
   npm install
   npm run build
   ```

3. Copia `.env.example` como `.env` y escribe en `DB_USERNAME` y `DB_PASSWORD` los datos de tu MySQL.
4. Crea las tablas con datos de ejemplo e inicia la aplicación:

   ```bash
   php artisan key:generate
   php artisan migrate --seed
   php artisan storage:link
   php artisan usuario:crear-admin
   php artisan serve
   ```

   `usuario:crear-admin` te pide un nombre, un correo y una contraseña para crear tu administrador.

5. Abre `http://localhost:8000` e inicia sesión con esa cuenta.

Quien se registra desde la web entra como vendedor. Solo un administrador puede asignar otro rol, desde la sección Usuarios.

## Pruebas

Crea en MySQL una base de datos vacía llamada `sistema_ventas_test` y ejecuta:

```bash
php artisan test
```

Las pruebas usan esa base de datos, no la de la aplicación.

## Autor

Jhon Cerna · [LinkedIn](https://www.linkedin.com/in/jhon-cerna-alvarado-2b7aba266/)
