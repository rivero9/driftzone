# Drift Zone | Proyecto de E-commerce

Este es un proyecto completo de e-commerce, diseñado para demostrar mis habilidades en el desarrollo web de pila completa con PHP, JavaScript y Tailwind CSS. El enfoque principal fue crear una plataforma segura y funcional, tanto para el usuario como para el administrador.

---

## 📑 Tabla de Contenido
* [🚀 Guía de Instalación Local](#guía-de-instalación-local)
    * [1. Requisitos del Sistema](#1-requisitos-del-sistema)
    * [2. Clonar el Repositorio](#2-clonar-el-repositorio)
    * [3. Instalar Dependencias del Proyecto](#3-instalar-dependencias-del-proyecto)
    * [4. Configurar las Variables de Entorno](#4-configurar-las-variables-de-entorno)
    * [5. Configurar la Base de Datos](#5-configurar-la-base-de-datos)
    * [6. Ejecutar el Servidor Local](#6-ejecutar-el-servidor-local)
* [🌟 Funcionalidades Clave](#funcionalidades-clave)
    * [Experiencia del Usuario (Frontend)](#experiencia-del-usuario-frontend)
    * [Panel de Administración (Backend)](#panel-de-administración-backend)
* [🛠️ Tecnologías Utilizadas](#tecnologías-utilizadas)

---

# 🚀 Guía de Instalación Local

Estoy muy emocionado de que explores mi proyecto de e-commerce. Para que puedas configurarlo y ejecutarlo sin problemas en tu entorno local, he preparado esta guía detallada, compatible con entornos como **XAMPP**.

---

### 1. Requisitos del Sistema

Asegúrate de que tu entorno local cuenta con un servidor web (**Apache**), una base de datos (**MySQL**) y una versión de **PHP** compatible. Si no tienes uno, **XAMPP** es una excelente opción.

---

### 2. Clonar el Repositorio

Para empezar, navega hasta la carpeta de tus proyectos (por ejemplo, `htdocs` en XAMPP) y clona el repositorio de **Drift Zone** usando la terminal:

```bash
git clone [https://github.com/rivero9/driftzone.git](https://github.com/rivero9/driftzone.git)
cd driftzone
````

-----

### 3\. Instalar Dependencias del Proyecto

Este proyecto utiliza **Composer** para gestionar sus dependencias de PHP. Si no lo tienes, puedes instalarlo desde su [sitio web oficial](https://getcomposer.org/). Una vez listo, ejecuta el siguiente comando en la raíz del proyecto:

```bash
composer install
```

-----

### 4\. Configurar las Variables de Entorno

Para proteger mis credenciales personales y facilitar la configuración, el proyecto utiliza variables de entorno. Deberás crear tu propio archivo de configuración con tus claves.

1.  Copia la plantilla `env.example` y renómbrala a `.env`:

    ```bash
    cp .env.example .env
    ```

2.  Abre el archivo `.env` y sustituye los valores de ejemplo por tus propias credenciales. A continuación, te guío sobre cómo obtener las claves principales:

      - **Claves de PayPal (Sandbox):**

        1.  Accede al [panel de desarrolladores de PayPal](https://developer.paypal.com/).
        2.  En **Dashboard \> My Apps & Credentials**, crea una nueva aplicación en el entorno **Sandbox**.
        3.  Copia tu **Client ID** y **Client Secret** y pégalos en el archivo `.env`.

      - **Claves para el Servicio de Correo (SMTP):**

        1.  Para usar **Gmail**, activa la **Verificación en dos pasos** en la **Configuración de tu cuenta de Google**.
        2.  Ve a la sección **Contraseñas de aplicaciones** y crea una nueva contraseña para la aplicación de correo electrónico.
        3.  Esta contraseña generada es la que debes usar en `MAIL_PASS` en tu archivo `.env`. Es crucial que **nunca uses tu contraseña de Gmail principal**.

-----

### 5\. Configurar la Base de Datos

He incluido una base de datos de ejemplo (`database/database.sql`) para que puedas tener el proyecto operativo rápidamente.

1.  Abre **phpMyAdmin** desde tu panel de control de XAMPP.
2.  Crea una nueva base de datos llamada **driftzone**.
3.  Selecciona esta nueva base de datos, ve a la pestaña **Importar** y sube el archivo `database/database.sql` que se encuentra en la carpeta de mi proyecto.

-----

### 6\. Ejecutar el Servidor Local

Con la configuración completa, solo necesitas iniciar los servicios **Apache** y **MySQL** en XAMPP. Podrás acceder al proyecto desde tu navegador en la siguiente dirección:

```
http://localhost/driftzone
```

-----

### 7\. Acceder como Administrador

Para acceder como administrador y tener acceso a todas las funciones coloca las siguientes credenciales en el formulario de inicio de sesión

```
Email: admin@admin.com
Contraseña: admin
```

# 🌟 Funcionalidades Clave

Mi proyecto de e-commerce **Drift Zone** fue diseñado y desarrollado con una clara orientación hacia la experiencia de usuario y una sólida gestión del lado del administrador. A continuación, destaco las principales funcionalidades implementadas en la plataforma:

### Experiencia del Usuario (Frontend)

  * **Navegación y Búsqueda Dinámica:** Los usuarios pueden navegar fluidamente por las categorías de productos y utilizar una **barra de búsqueda en tiempo real** que ofrece resultados al instante, sin necesidad de recargar la página.
  * **Gestión Avanzada de Productos:** Los productos pueden ser **filtrados por categoría** y **ordenados por precio o alfabéticamente** (ascendente y descendente) para una mejor experiencia de compra.
  * **Sistema de Carrito de Compras:** Un intuitivo carrito permite a los usuarios **añadir y modificar productos**, ajustando cantidades antes de proceder al pago. El sistema también cuenta con un **sistema de cupones de descuento avanzado**, donde los usuarios pueden aplicar cupones que ofrecen descuentos en porcentaje o valor absoluto, ya sea para productos específicos, categorías o para toda la compra. Además, el carrito **aplica cualquier promoción automática** vigente que corresponda a los productos.
  * **Proceso de Autenticación Seguro:** La plataforma cuenta con un sistema robusto de registro y gestión de cuentas, incluyendo:
      * **Registro y Activación:** Activación de cuenta a través de un **correo electrónico de confirmación**.
      * **Recuperación de Contraseña:** Un formulario seguro para restablecer la contraseña, accesible desde un **enlace temporal enviado al correo que expira en una hora**.
      * **Edición de Perfil:** Los usuarios pueden **editar los datos de su cuenta** en cualquier momento.
  * **Gestión de Pedidos y Notificaciones:** Los usuarios tienen acceso a su **historial de pedidos** y pueden ver los detalles de cada uno. Además, reciben **actualizaciones automáticas por correo electrónico** sobre el estado de su pedido (pendiente, enviado, entregado, cancelado).
  * **Integración de Pagos:** Se ha implementado una pasarela de pago segura con **PayPal Sandbox** para procesar las transacciones.

### Panel de Administración (Backend)

El panel de administración es una herramienta poderosa que permite una gestión integral de la tienda:

  * **Dashboard con Métricas Clave:** Un **panel de control intuitivo** ofrece una visión panorámica del negocio con métricas en tiempo real como total de pedidos, promedio de ventas, stock bajo, usuarios totales y promociones activas.
  * **Visualización de Datos:** Los administradores pueden analizar el rendimiento de la tienda a través de **gráficos dinámicos**, incluyendo ventas diarias, productos más vendidos, nuevos usuarios, ventas por categoría y el estado de los pedidos. También es posible **seleccionar un rango de fechas** para análisis específicos.
  * **Gestión Total del Catálogo:** El administrador tiene control completo sobre:
      * **Productos:** Añadir, editar y eliminar productos.
      * **Categorías:** Ver, crear y eliminar categorías para organizar el inventario.
      * **Promociones y Cupones:** Crear, ver y eliminar promociones y cupones de descuento para campañas de marketing.
  * **Control de Usuarios y Pedidos:**
      * **Usuarios:** Gestionar usuarios y **editar sus permisos** de acceso.
      * **Pedidos:** Ver y actualizar el estado de los pedidos.
  * **Configuración General:** Se puede editar fácilmente la información clave del sitio, como el símbolo de la moneda, la información fiscal (`RIF`), las direcciones de envío y las direcciones de la empresa.

-----

# 🛠️ Tecnologías Utilizadas

Este proyecto fue construido utilizando un stack de tecnologías robusto y moderno:

  * **Frontend:**

      * **HTML:** Para la estructura de las páginas.
      * **CSS con Tailwind CSS:** Para un diseño profesional y responsivo, utilizando un enfoque de **utility-first**.
      * **JavaScript (Vanilla JS):** Para la interactividad del lado del cliente, incluyendo la funcionalidad de búsqueda en tiempo real y la gestión del carrito.
      * **Google Fonts & Font Awesome:** Para tipografía y un conjunto de iconos limpios y profesionales.

  * **Backend:**

      * **PHP:** El corazón del proyecto, manejando la lógica del servidor, la interacción con la base de datos y la gestión de la autenticación.
      * **Librerías de PHP:**
          * **PHPMailer:** Utilizada para el envío seguro de correos electrónicos transaccionales (registro, recuperación de contraseña, notificaciones de pedido).
          * **phpdotenv:** Para la gestión segura de las variables de entorno, garantizando que las credenciales sensibles no se expongan en el código.

-----

## 🤝 Agradecimientos y Conclusión

Gracias por tomarse el tiempo de explorar mi trabajo. Confío en que el código y la estructura de este proyecto demuestran mi dedicación y mis habilidades técnicas.

A los reclutadores que lean esto, quiero destacar que mi enfoque en este proyecto no solo se centró en la funcionalidad, sino también en las **mejores prácticas de desarrollo**, la **seguridad** (con la gestión de variables de entorno) y una **documentación clara**. Confío en que estas habilidades son un activo valioso para cualquier equipo.

Este proyecto representa una de las mejores muestras de mis habilidades actuales. Sin embargo, estoy en un proceso constante de aprendizaje y mejora. Estoy abierto a la retroalimentación y ansioso por aplicar nuevas técnicas y tecnologías para seguir creciendo profesionalmente.