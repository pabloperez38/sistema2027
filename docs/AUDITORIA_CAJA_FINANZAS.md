# Auditoría del módulo Caja y finanzas de VentaNexo

**Rama:** `audit/modulo-caja-finanzas`  
**Base revisada:** `main` (commit `8feadb85e53a1e9c224a58096e6d99c145264ca7`)  
**Alcance:** revisión estática de modelos, controladores, rutas, migraciones y pruebas relacionadas con caja, ventas, cobros y compras. No se modificó código funcional ni bases de datos.

## 1. Resumen ejecutivo

El módulo actual tiene más funciones que una simple pantalla de estado e historial. Ya permite abrir y cerrar la caja, registrar ingresos y egresos manuales, consultar movimientos, recibir pagos de ventas y cobrar saldos de clientes. También existe una cuenta corriente de clientes basada en ventas confirmadas y pagos registrados.

Por lo tanto, la evolución debe reutilizar estas estructuras. No conviene crear un segundo sistema de ingresos, egresos o cuentas por cobrar que duplique la información existente.

## 2. Componentes existentes

### Caja y movimientos

Tablas:
- `cajas`: caja asociada a una sucursal, con nombre y estado.
- `caja_aperturas`: fecha de apertura, monto inicial, fecha de cierre, monto esperado, monto real, diferencia y observaciones.
- `caja_movimientos`: apertura asociada, tipo ingreso/egreso, concepto, medio de pago, monto y referencia opcional.

Controlador: `CajaController`.

Rutas existentes:
- `caja.index`
- `caja.abrir`
- `caja.cerrar`
- `caja.movimiento`
- `caja.historial`
- `caja.movimientos`

Funciones ya disponibles:
- Abrir y cerrar la caja principal de la sucursal activa.
- Evitar dos aperturas simultáneas de la misma caja.
- Calcular efectivo esperado usando únicamente ingresos y egresos en efectivo.
- Registrar ingresos y egresos manuales mientras la caja está abierta.
- Consultar movimientos por apertura y totales de ingresos/egresos.
- Distinguir cobros comerciales de movimientos manuales mediante `referencia_tipo`.

### Ventas y cuentas por cobrar

Tablas:
- `ventas`: registra el total, cliente, sucursal, fecha y estado.
- `venta_pagos`: pagos aplicados a ventas, con medio de pago, importe, fecha y vínculo opcional a un cobro.
- `cobros`: comprobante/agrupador de cobro recibido, asociado a cliente y sucursal.

Controlador: `VentaController`.

Funciones ya disponibles:
- Registrar ventas confirmadas.
- Permitir saldo pendiente para clientes que no sean Consumidor Final.
- Registrar pagos iniciales y pagos parciales posteriores.
- Distribuir un cobro entre las ventas pendientes más antiguas del cliente.
- Consultar cuenta corriente y calcular saldo pendiente.
- Registrar movimientos de ingreso en caja por los pagos recibidos.
- Al anular una venta con pagos, registrar egresos/devoluciones y recuperar stock.

Importante: el saldo de cuenta corriente se calcula a partir de ventas confirmadas menos sus pagos; no existe una tabla independiente de facturas/deudas de clientes. La cuenta corriente contempla deudas de todas las sucursales del tenant, mientras el cobro se recibe en la sucursal activa.

### Compras y proveedores

Tablas:
- `compras`: proveedor, sucursal, fecha, comprobante, subtotal, descuento, impuestos, total y estado.
- `proveedores`: datos del proveedor.

Controlador: `CompraController`.

Funciones ya disponibles:
- Registrar compras y actualizar stock de la sucursal.
- Editar compras activas, recalculando diferencias de stock.
- Anular compras y revertir stock.

No se encontró una estructura de pagos de compras ni una cuenta corriente de proveedores. La compra guarda su total, pero no registra cuánto se pagó, cuánto queda pendiente, vencimientos ni pagos parciales. Tampoco se observó integración automática de compras con movimientos de caja.

## 3. Hallazgos y decisiones de diseño

### A. No duplicar ingresos y egresos

Los ingresos y egresos manuales ya se almacenan en `caja_movimientos`. Los pagos de ventas también generan movimientos allí. La futura ampliación debe distinguir:
- Movimiento de caja: dinero efectivamente recibido o entregado.
- Operación comercial/financiera: venta, compra, gasto o deuda.
- Pago o cobro: cancelación total o parcial de una obligación.

Una venta a crédito no debe generar un ingreso de caja por el importe adeudado. Solo los pagos efectivamente recibidos deben generar movimientos de ingreso.

### B. Caja abierta como requisito

Actualmente, los movimientos manuales requieren una apertura activa. Los pagos de ventas y cobros de cuenta corriente también requieren caja abierta. Además, el flujo de alta de venta obtiene una apertura de caja durante la transacción aunque la venta pueda quedar con saldo pendiente.

Antes de cambiar este comportamiento, definir si una venta totalmente a crédito debería poder registrarse con la caja cerrada. En cualquier caso, un cobro real debe quedar vinculado a una sucursal y a una caja/apertura válida según la política que se establezca.

### C. Gastos

Hoy un egreso manual puede describir un gasto mediante texto libre, pero no hay categorías, proveedor opcional, fecha de vencimiento, comprobante ni clasificación de gastos. No se debe crear un gasto y además registrar manualmente el mismo egreso como si fueran dos operaciones independientes. La futura operación de gasto debería producir el movimiento de caja correspondiente cuando se paga, y conservar la obligación pendiente cuando todavía no se pagó.

### D. Cuentas por pagar

No existe registro de pagos de compras ni saldos por proveedor. Se necesita definir cómo se registran compras pagadas al contado, compras a crédito, pagos parciales, vencimientos y anulaciones. La deuda debe derivarse de la compra y sus pagos, evitando que el pago se registre dos veces como egreso manual.

### E. Referencias e integridad

`caja_movimientos` utiliza `referencia_tipo` y `referencia_id` sin una clave foránea polimórfica. Es flexible, pero al incorporar más operaciones habrá que reforzar validaciones, evitar referencias inválidas y prevenir duplicaciones al generar movimientos desde pagos o gastos.

### F. Multi-sucursal y tenancy

Las cajas están asociadas a sucursales. Los movimientos se vinculan a una apertura y, por esa vía, a la caja y sucursal. Las ventas y cobros también guardan sucursal. Las nuevas tablas y consultas deben permanecer dentro de la base tenant y aplicar explícitamente las reglas de sucursal, sin tocar la base central.

### G. Reportes

El historial actual es principalmente de aperturas/cierres y movimientos de una apertura. No es todavía un informe financiero consolidado. Los reportes futuros deben separar ventas, cobros, compras, pagos a proveedores, gastos, deudas y flujo de dinero. No sumar el total de una venta como si todo se hubiera cobrado.

## 4. Propuesta de evolución por etapas

1. **Definir reglas y modelo financiero:** acordar qué representa una operación, una obligación y un movimiento de dinero; documentar cómo se relacionan con las tablas actuales.
2. **Gastos del comercio:** categorías, gastos, estados de pago, comprobantes y pagos parciales; el pago debe generar el movimiento de caja sin duplicarlo.
3. **Cuentas por pagar:** deuda por compras/proveedor, vencimientos, pagos parciales y saldo pendiente; integrar pagos con caja.
4. **Mejoras de cuentas por cobrar:** aprovechar `ventas`, `venta_pagos` y `cobros`; evaluar vencimientos, antigüedad de deuda y trazabilidad sin duplicar el saldo ya calculado.
5. **Informes financieros:** flujo de caja, ingresos cobrados, egresos pagados, gastos, cuentas por cobrar/pagar y saldos por sucursal y período.

## 5. Pruebas y límites de esta auditoría

Se localizaron pruebas existentes en:
- `tests/Feature/Tenant/CajaTest.php`
- `tests/Feature/Tenant/VentaTest.php`
- `tests/Feature/Tenant/CompraTest.php`
- `tests/Feature/Tenant/GastoTest.php`

Las pruebas de caja cubren apertura, cierre, movimientos manuales, historial y consulta de movimientos. Las pruebas de ventas cubren pagos, cobros parciales, cuenta corriente y devoluciones al anular. Las pruebas de gastos cubren alta pendiente, pagos parciales, rechazo de sobrepagos, egresos vinculados, bloqueo de anulación con pagos, anulación sin pagos, aislamiento por sucursal y reversión transaccional si falla la creación del movimiento de caja.

El usuario informó una ejecución local de la suite completa con 318 tests aprobados y 906 assertions. Luego se agregaron dos casos de prueba y se reforzó la anulación con bloqueo transaccional; esos cambios posteriores todavía requieren una nueva ejecución local. Esta revisión del repositorio es estática: no se ejecutaron tests, navegador ni consultas contra bases tenant desde este entorno.

## 6. Archivos principales revisados

- `app/Http/Controllers/Tenant/CajaController.php`
- `app/Http/Controllers/Tenant/VentaController.php`
- `app/Http/Controllers/Tenant/CompraController.php`
- `app/Models/Caja.php`
- `app/Models/CajaApertura.php`
- `app/Models/CajaMovimiento.php`
- `app/Models/Cobro.php`
- `app/Models/Venta.php`
- `app/Models/VentaPago.php`
- `app/Models/Compra.php`
- `app/Models/Proveedor.php`
- `routes/tenant.php`
- Migraciones tenant de cajas, cobros, ventas, pagos y compras.
- Vistas tenant de caja y pruebas feature relacionadas.
