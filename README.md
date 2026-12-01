<img width="1408" height="768" alt="image" src="https://github.com/user-attachments/assets/5190bd6e-13b1-4441-8033-3ee1715b741c" /><div align="center">
  <img src="img/logo.png" alt="Logo Tienda Inés" width="140"/>
  <h1>🛒 TIENDA INÉS</h1>
  <p><strong>Sistema Web Integral de Gestión Comercial, Inventario y Punto de Venta (POS)</strong></p>

  <p>
    <img src="https://shields.io" alt="Apache"/>
    <img src="https://shields.io" alt="PHP"/>
    <img src="https://shields.io" alt="MySQL"/>
    <img src="https://shields.io" alt="Bootstrap"/>
  </p>
</div>

---

## 📖 Conceptualización del Sistema

**Tienda Inés** nace bajo el concepto de **centralización operativa en tiempo real** para comercios con múltiples puntos de venta. En lugar de depender de registros manuales aislados, el sistema conecta la caja diaria, el control de almacén y la supervisión gerencial en una única plataforma web responsiva accesible desde cualquier dispositivo.

La arquitectura de interfaz está dividida en **tres perspectivas funcionales** diseñadas según la responsabilidad de cada miembro del equipo:

---

### 1. 👑 Perspectiva del Administrador (Gobierno y Configuración Global)
Representa el núcleo de control del negocio. Desde esta vista se estructura toda la operación antes de que comiencen las ventas:
* **Concepto operativo:** Control total sin restricciones de sucursal.
* **Funciones clave:** Creación y asignación de credenciales para gerentes y vendedores, apertura de nuevos puntos de venta y administración del catálogo maestro de productos (precios de compra, precios de venta y umbrales de stock mínimo).

<div align="center">
  <img src="img/vista_admin.png" alt="Perspectiva del Panel de Administrador" width="85%"/>
  <p><em>Arquitectura conceptual del Panel de Administrador: gestión centralizada de roles, sucursales y catálogo maestro.</em></p>
</div>

---

### 2. 📊 Perspectiva del Gerente (Supervisión, Analítica y Abastecimiento)
Representa el nivel táctico de control por sucursal. Su enfoque visual prioriza la toma de decisiones rápida mediante indicadores claros:
* **Concepto operativo:** Visibilidad total sobre la productividad y el estado del inventario.
* **Funciones clave:** Cálculo automático de la venta diaria, ranking de rendimiento individual por cada vendedor(a), supervisión de alertas de stock crítico, auditoría de ingresos de mercadería y atención de sugerencias de clientes.

---

### 3. 🛍️ Perspectiva del Vendedor (Operación Ágil en Punto de Venta)
Representa la primera línea de atención al cliente. La interfaz elimina distracciones administrativas para priorizar la velocidad en caja:
* **Concepto operativo:** Fluidez en el cobro y comunicación directa con gerencia.
* **Funciones clave:** Punto de venta (POS) con descuento automático de existencias en su sucursal, visualización de su venta acumulada en el turno, registro rápido de reposiciones entrantes (solo aumento de stock) y envío de avisos sobre productos agotados o solicitados por el público.

---

## 🔐 Matriz Resumen de Roles y Permisos

| Rol | Alcance | Módulos Habilitados |
| :--- | :--- | :--- |
| **👑 Administrador** | **Global** (Todas las sucursales) | Usuarios, Sucursales, Catálogo, Reportes, Caja, Stock y Avisos. |
| **📊 Gerente** | **Por Punto de Venta** | Reportes Diarios, Rendimiento por Vendedor, Caja, Stock y Atención de Avisos. |
| **🛍️ Vendedor** | **Operativo en Sucursal** | Punto de Venta (Caja), Aumento de Stock y Envío de Alertas/Sugerencias. |

---

## 🗄️ Modelo de Base de Datos (`tienda_ines_db`)

La persistencia de datos está estructurada bajo un modelo relacional normalizado compuesto por **8 tablas**:

* `puntos_venta` — Sucursales activas de la empresa.
* `usuarios` — Credenciales, roles y asignación de sucursal.
* `productos` — Catálogo maestro con códigos, costos y precios de venta.
* `inventario_sucursal` — Existencias actuales independientes por tienda.
* `ventas` y `detalle_ventas` — Cabeceras y desglose transaccional de cada ticket.
* `reposiciones` — Historial y auditoría de aumentos de mercadería.
* `avisos_vendedores` — Alertas de reposición y sugerencias de clientes.

---

## 📂 Estructura del Proyecto

```text
tienda-ines/
├── 📄 index.php              # Portal de acceso (Login)
├── 📄 dashboard.php          # Panel principal dinámico según rol
├── 📄 usuarios.php           # Administración de personal y roles
├── 📄 productos.php          # Gestión de sucursales y catálogo maestro
├── 📄 pos.php                # Punto de Venta (Caja) y venta diaria
├── 📄 reposicion.php         # Control de stock e historial de ingresos
├── 📄 reportes.php           # Reportes gerenciales y métricas por vendedor
├── 📄 sugerencias.php        # Panel de alertas y pedidos de clientes
├── 📁 config/
│   └── conexion.php          # Conexión segura a MySQL (MySQLi)
├── 📁 backend/
│   ├── login.php             # Procesamiento de autenticación
│   └── cerrar_sesion.php     # Destrucción segura de sesión
├── 📁 css/
│   ├── bootstrap.min.css     # Framework de diseño responsivo
│   └── estilos.css           # Hoja de estilos personalizada
└── 📁 img/
    ├── logo.png              # Identidad visual de Tienda Inés
    └── vista_admin.png       # Vista conceptual del panel de administrador


