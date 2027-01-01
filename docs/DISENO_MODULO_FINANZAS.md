# Diseño propuesto para la evolución de Caja y finanzas

**Proyecto:** VentaNexo  
**Rama de trabajo:** `audit/modulo-caja-finanzas`  
**Estado:** propuesta técnica para revisión; todavía no implementada.

## 1. Objetivo

Ampliar el módulo actual sin reemplazar las cajas, aperturas, cierres, movimientos, ventas, pagos ni cobros que ya existen.

El diseño distingue tres conceptos:

1. **Obligación:** importe que el comercio debe cobrar o pagar.
2. **Pago/cobro:** cancelación total o parcial de una obligación.
3. **Movimiento de caja:** entrada o salida real de dinero en una caja/apertura y sucursal.

No toda obligación produce inmediatamente un movimiento de caja. Una venta a crédito genera saldo por cobrar; el ingreso se registra cuando se cobra. Una compra a crédito genera saldo por pagar; el egreso se registra cuando se paga.

## 2. Estructuras actuales que se conservan

- `cajas`, `caja_aperturas`, `caja_movimientos`: control del dinero y cierres.
- `ventas`, `venta_pagos`, `cobros`: ventas y cuenta corriente de clientes.
- `compras`, `compra_detalles`: compras y stock.

No crear una segunda tabla general de ingresos/egresos ni una tabla duplicada de deuda de clientes.

## 3. Primera etapa: gastos del comercio

### 3.1 Categorías de gastos

Tabla propuesta: `categorias_gastos`

Campos:
- id
- nombre
- descripcion nullable
- activa boolean
- timestamps

Las categorías pertenecen al tenant y se comparten entre sucursales. No se borran si tienen gastos asociados; se desactivan.

### 3.2 Gastos

Tabla propuesta: `gastos`

Campos:
- id
- categoria_gasto_id
- sucursal_id
- proveedor_id nullable
- usuario_id nullable (según el modelo de usuarios tenant)
- fecha
- fecha_vencimiento nullable
- concepto
- numero_comprobante nullable
- observaciones nullable
- importe_total decimal(12,2)
- estado (pendiente, parcial, pagado, anulado)
- timestamps

Reglas:
- Un gasto se registra por su importe total.
- Puede quedar pendiente, pagarse totalmente o pagarse en varias cuotas.
- Un gasto anulado no admite nuevos pagos.
- No se elimina físicamente un gasto con pagos; se conserva el histórico.
- El proveedor es opcional: servicios, alquiler, impuestos y otros gastos pueden no tener proveedor registrado.
- La sucursal identifica a qué unidad corresponde el gasto.

### 3.3 Pagos de gastos

Tabla propuesta: `gasto_pagos`

Campos:
- id
- gasto_id
- sucursal_id
- caja_apertura_id nullable (definir si se permiten pagos desde banco/administración sin apertura)
- fecha
- medio_pago (efectivo, transferencia, tarjeta; ampliar solo si el producto incorpora otros medios)
- monto decimal(12,2)
- observaciones nullable
- usuario_id nullable
- timestamps

Cada pago representa dinero efectivamente entregado. Si se paga desde una caja abierta, crea en la misma transacción un `caja_movimientos` de tipo `egreso`, con referencia `gasto_pago` y el ID del pago. El movimiento debe tener el mismo importe y medio de pago.

**Regla anti-duplicación:** la pantalla de gastos no debe pedir además que el usuario cargue un egreso manual por el mismo pago. El egreso se genera automáticamente. Los egresos manuales actuales se mantienen para movimientos que no se gestionen como gastos.

**Importe pendiente:** importe_total menos suma de pagos no anulados. El estado pagado/parcial/pendiente se actualiza transaccionalmente y no se permite pagar por encima del saldo.

## 4. Política de caja: decisión necesaria antes de programar

El código actual exige una caja abierta para registrar movimientos manuales y para cobrar ventas. El alta de una venta también obtiene una apertura de caja durante la transacción.

Para la primera versión se recomienda mantener una regla simple:
- Todo pago de gasto en efectivo se realiza desde la caja abierta de la sucursal correspondiente.
- Los pagos por transferencia/tarjeta también quedan asociados a la apertura si el sistema continúa usando aperturas como contenedor de todos los medios de pago.
- No se permite registrar un pago real sin caja abierta en la primera versión.

Más adelante se puede incorporar una cuenta bancaria/cartera y pagos externos a la caja, pero no conviene simularlos con una apertura si el comercio necesita conciliación bancaria real.

Esta regla debe validarse con el usuario antes de desarrollar, especialmente para gastos pagados desde banco fuera del horario de caja.

## 5. Segunda etapa: cuentas por pagar a proveedores

No duplicar una compra como gasto. Las compras de mercadería ya están registradas en `compras` y afectan stock. Las cuentas por pagar deben derivarse de compras y sus pagos.

Diseño a evaluar:
- Crear `compra_pagos` para registrar uno o más pagos de una compra.
- Cada pago se vincula a una compra y puede generar un egreso de caja con referencia `compra_pago`.
- Saldo pendiente = total de compra activa menos pagos no anulados.
- Compras anuladas no deben tener saldo ni aceptar nuevos pagos; si ya tenían pagos, se debe definir el flujo de devolución/compensación antes de permitir anularlas.
- Las compras existentes, creadas antes de incorporar pagos, requieren una regla de migración: no asumir automáticamente que fueron pagadas ni generar movimientos retroactivos. Se debe definir cómo inicializar el saldo histórico.

## 6. Tercera etapa: cuentas por cobrar

Reutilizar:
- `ventas` como origen de la obligación.
- `venta_pagos` como detalle de pagos aplicados.
- `cobros` como agrupador/comprobante de cobro.
- `caja_movimientos` como registro de dinero recibido.

Saldo por venta = total de venta confirmada menos pagos asociados. La cuenta corriente del cliente puede seguir distribuyendo un cobro entre las ventas pendientes más antiguas.

Mejoras futuras:
- fecha de vencimiento o condición de pago en la venta;
- antigüedad de saldos;
- filtros por cliente, sucursal y período;
- historial de cuenta corriente;
- tratamiento explícito de ventas anuladas que tuvieron pagos y devoluciones.

No crear una tabla `cuentas_por_cobrar` duplicada salvo que aparezca un requisito que no pueda resolverse con las relaciones actuales.

## 7. Cuarta etapa: informes financieros

Los reportes deben mostrar métricas separadas:

- Ventas confirmadas: valor comercial vendido.
- Cobros recibidos: dinero efectivamente cobrado.
- Compras registradas: valor de mercadería comprada.
- Pagos a proveedores: dinero efectivamente pagado.
- Gastos devengados: gastos registrados.
- Gastos pagados: dinero efectivamente entregado.
- Cuentas por cobrar: saldo pendiente de clientes.
- Cuentas por pagar: saldo pendiente de proveedores.
- Flujo de caja: movimientos reales de entrada/salida.

No sumar el total de ventas a los cobros, ni el total de compras a los pagos, porque eso duplicaría importes y confundiría actividad comercial con flujo de dinero.

## 8. Multi-sucursal y tenancy

- Todas las tablas nuevas se crean en `database/migrations/tenant`.
- No modificar la base central.
- Las categorías de gastos son compartidas por el tenant.
- Gastos y pagos guardan sucursal.
- Cada pago debe validar que la apertura de caja pertenece a la sucursal del pago.
- Las consultas de listados y reportes deben filtrar por sucursal activa cuando corresponda; los reportes consolidados deben requerir una selección explícita de alcance.
- No confiar solamente en IDs enviados por el formulario: validar relaciones dentro de la base tenant y la sucursal autorizada.

## 9. Orden recomendado de implementación

1. Confirmar reglas de pagos y caja.
2. Implementar categorías y gastos con pagos parciales, transacciones y movimientos automáticos.
3. Agregar pruebas unitarias/feature para saldos, pagos, anulaciones, sucursal y duplicación.
4. Implementar pagos de compras y cuentas por pagar.
5. Mejorar cuenta corriente de clientes.
6. Implementar tablero e informes financieros.

## 10. Criterios de aceptación de la primera etapa

- Se puede crear, listar, ver y filtrar gastos.
- Se puede clasificar un gasto y asociarlo opcionalmente a un proveedor.
- Se puede registrar un gasto pendiente, un pago parcial y el pago final.
- El saldo pendiente siempre coincide con total menos pagos válidos.
- No se puede pagar más que el saldo ni pagar un gasto anulado.
- El pago genera exactamente un egreso de caja, en la misma transacción.
- Un error al crear el movimiento de caja revierte también el pago.
- La sucursal del gasto, pago y apertura es coherente.
- Los gastos no alteran stock.
- Las migraciones y pruebas se ejecutan en tenant/testing; no se toca la base central ni producción.

## 11. Validaciones pendientes del usuario

Antes de escribir migraciones y pantallas, confirmar:
1. ¿Los gastos pagados por transferencia o tarjeta también deben exigir caja abierta, igual que hoy los movimientos de caja?
2. ¿Se debe permitir registrar gastos sin proveedor (por ejemplo alquiler, servicios, impuestos)? La propuesta indica que sí.
3. ¿Se permite cargar un gasto pendiente y registrar los pagos después? La propuesta indica que sí.
