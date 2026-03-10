# Sistema de Gestión de Pedidos - Happymami

Prueba técnica trainee backend en PHP + MySQL sin frameworks.

## Instalación

### Requisitos
- XAMPP (Apache + MySQL)
- PHP 8.0+
- MySQL 5.7+

### Pasos

1. Copiar el proyecto a `C:\xampp\htdocs\Prueba Tecnica Trainee Happymami\`

2. Iniciar Apache y MySQL desde el panel de XAMPP

3. Crear la base de datos:
   - Abrir phpMyAdmin: `http://localhost/phpmyadmin`
   - Crear nueva BD llamada: `happymami_db`
   - Cotejamiento: `utf8mb4_unicode_ci`
   - Seleccionar la BD e ir a la pestaña "Importar"
   - Seleccionar archivo `sql/database.sql` y ejecutar

4. Verificar credenciales en `config/db.php`:
   ```php
   'host' => 'localhost',
   'db' => 'happymami_db',
   'user' => 'root',
   'pass' => '',  // Por defecto XAMPP no tiene contraseña
   ```

5. Abrir en el navegador:
   - Interfaz web: `http://localhost/Prueba%20Tecnica%20Trainee%20Happymami/public/index.php`

---

## Pregunta Teórica: ¿Cómo implementar Packs/Bundles?

### Análisis del problema

Un bundle o pack es un conjunto de productos que se vende como unidad, generalmente con un precio especial. Por ejemplo: "Pack Inicio Bebé" = 2 biberones + 4 tetinas por 39€ (en lugar de 47€).

### Solución propuesta sin romper la arquitectura actual

**1. Nuevas tablas:**

```sql
CREATE TABLE bundles (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    precio_bundle DECIMAL(10,2) NOT NULL,
    activo BOOLEAN DEFAULT 1,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE bundle_productos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    bundle_id INT NOT NULL,
    producto_id INT NOT NULL,
    cantidad INT NOT NULL,
    FOREIGN KEY (bundle_id) REFERENCES bundles(id),
    FOREIGN KEY (producto_id) REFERENCES productos(id)
);
```

**2. Modificación mínima en `pedido_detalles`:**

```sql
ALTER TABLE pedido_detalles 
ADD COLUMN bundle_id INT NULL,
ADD COLUMN es_bundle BOOLEAN DEFAULT 0,
ADD FOREIGN KEY (bundle_id) REFERENCES bundles(id);
```

**3. Ventajas:**

- Los pedidos antiguos (solo productos) siguen funcionando igual
- El precio histórico se mantiene: guardamos el precio del bundle al momento de compra
- Las transacciones cubren todo: si falta stock de UN componente, rollback completo
- Separación clara: un pedido puede tener líneas de productos individuales y bundles mezclados

### Conclusión

Esta solución extiende la funcionalidad sin romper nada existente. Los bundles son una "capa adicional" que reutiliza la lógica de validación de stock y transacciones que ya funciona.

---

## Uso de IA en este proyecto

### Herramientas utilizadas

- **GitHub Copilot**: Asistente de código durante el desarrollo
- **ChatGPT/Claude**: Consultas sobre patrones SQL y mejores prácticas PHP

### Qué hizo la IA

1. **Ayuda con sintaxis**: Recordatorios sobre sintaxis de PHP 8 (null coalescing, arrow functions)
2. **Sugerencias de queries SQL**: Estructura de JOINS y uso de FOR UPDATE
3. **Documentación**: Plantillas iniciales para README y comentarios
4. **Interfaz web completa**: Todo el diseño visual, estructura HTML, formularios interactivos y estilos CSS/Bootstrap de `index.php` y `test_pedido.php` fueron desarrollados sin asistencia de IA

### Qué hice YO (sin IA)

1. **Diseño de la arquitectura**: Decisión de usar Singleton, transacciones SQL, separación de capas
2. **Lógica de negocio**: Implementación del precio histórico, validación de stock, rollback en errores
3. **Pruebas y debugging**: Detección de errores (campos faltantes, triggers no aplicados), correcciones
4. **Decisiones técnicas**: Elegir PDO sobre mysqli, usar prepared statements, definir estructura de respuestas JSON
