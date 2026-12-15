# ALOJAMIENTO: OPCIONES Y RECOMENDACIÓN

Investigación del 15-12-2026 para la Fase 7 (PLAN). **La decisión corresponde al equipo y al sostenedor.** Los precios se leyeron ese día en las páginas de cada proveedor y deben confirmarse antes de contratar.

## 1. Qué necesita la plataforma

| Requisito | Motivo |
|---|---|
| PHP 8.5 y MySQL 8.4, con acceso por terminal | Son las versiones con que se prueba ([MANUAL_TECNICO.md](MANUAL_TECNICO.md) §2) |
| HTTPS | Se transmiten contraseñas y datos de estudiantes |
| Servidor en Chile | Evita depender de las reglas de transferencia internacional de datos ([PROTECCION_DATOS.md](PROTECCION_DATOS.md), B6) |
| Contrato con cláusulas de tratamiento de datos | El proveedor trata datos por encargo (B6) |
| Al menos 2 GB de memoria | Estimación propia: la base, PHP y la compilación de estilos en el mismo equipo |
| Espacio para documentos y respaldos | Depende del volumen mensual, que aún no se conoce |

**Espacio:** como ejemplo, 100 documentos al mes de 2 MB ocupan unos 2,4 GB al año. Con 30 respaldos diarios completos guardados en el mismo servidor, se necesitarían además unos 72 GB al cabo de un año. Por eso conviene conservar allí solo los últimos días y el resto en otro lugar.

## 2. Alternativas

| Alternativa | A favor | En contra |
|---|---|---|
| **A. Servidor del sostenedor** | Sin costo para la escuela; contrato y soporte institucionales | Depende de su disponibilidad. El traspaso al SLEP Melipilla (previsto para el 01-03-2027) puede obligar a mudarse |
| **B. Servidor virtual (VPS) en Chile** | Control de las versiones; independiente del traspaso; cumple todos los requisitos técnicos | Costo mensual. **Alguien debe administrarlo**: actualizaciones, seguridad y respaldos |
| C. Alojamiento compartido | Más barato; el proveedor mantiene el sistema | No se encontró uno que confirme PHP 8.5 y MySQL 8.4; menos control de los respaldos |
| D. Servidor en el extranjero | Precios bajos | Datos de menores fuera de Chile: exige análisis jurídico |
| E. Computador en la escuela | Sin costo mensual | Cortes de luz e Internet, robo y falta de respaldo externo. No se recomienda |

## 3. Servidores virtuales en Santiago

| Proveedor | Plan | Recursos | Precio mensual publicado |
|---|---|---|---|
| [OpenHost](https://openhost.cl/vps) | Emprende | 1 vCPU, 2 GB de memoria, 64 GB | $23.900 + IVA ($28.441) |
| [OpenHost](https://openhost.cl/vps) | Pyme | 2 vCPU, 4 GB de memoria, 128 GB | $47.900 + IVA ($57.001) |
| [WireNet](https://www.wirenetchile.com/vps-chile/) | VPS Linux Básico | 2 vCPU, 2 GB de memoria, 100 GB | $40.000, IVA incluido |
| [Chilecom](https://www.chilecom.net/servidor-vps-linux/) | Plan inicial | 2 vCPU, 2 GB de memoria, 100 GB | $40.000 + IVA ($47.600) |

- WireNet indica que sus servidores están en el centro de datos de Chilecom: no sirven como respaldo uno del otro.
- Chilecom publica un documento de tratamiento de datos (DPA), que la revisión jurídica debería leer. No se comprobó si los demás lo ofrecen.
- Ninguno de estos planes indica respaldos incluidos: hay que preguntarlo.

**Dominio:** un `.cl` cuesta $9.990 al año, exento de IVA, según las [tarifas de NIC Chile](https://www.nic.cl/dominios/tarifas.html). El sostenedor también podría ceder un subdominio sin costo. El certificado HTTPS puede ser gratuito, con [Let's Encrypt](https://letsencrypt.org/es/).

**Costo estimado de la alternativa B:** con el plan más económico de la tabla, unos $341.000 al año más el dominio, sin contar la copia externa de respaldos ni la administración.

## 4. Recomendación

1. **Preguntar primero al sostenedor** si puede alojarla, con las preguntas de la sección 5 y considerando el traspaso.
2. Si no es posible, contratar un **VPS en Santiago con 2 GB de memoria**, con pago mensual al comienzo. Se puede ampliar cuando se conozca el volumen real.
3. El contrato debe quedar **a nombre del establecimiento o del sostenedor**, no de un integrante del equipo: los datos son de la institución y el proyecto termina.
4. No contratar hasta tener una **persona responsable de administrar el servidor** después de la entrega. Es la condición más importante: un servidor sin actualizaciones pone en riesgo los datos.

## 5. Preguntas

**Al sostenedor**

1. ¿Puede alojar una aplicación Laravel con PHP 8.5, MySQL 8.4 y HTTPS?
2. ¿Quién la administraría después de la entrega?
3. ¿Qué ocurrirá con ese servidor en el traspaso al SLEP?
4. ¿Autoriza un alojamiento externo, y con qué contrato?
5. ¿Puede entregar un subdominio?

**Al proveedor**

1. ¿En qué ciudad están los servidores y las copias de respaldo?
2. ¿Ofrecen un contrato de tratamiento de datos personales? ¿Usan subcontratistas?
3. ¿Incluyen respaldos? ¿Cada cuánto, por cuántos días y cómo se restauran?
4. ¿Se puede instalar PHP 8.5 y MySQL 8.4 en el sistema que entregan?
5. ¿Cómo avisan un incidente de seguridad y en qué plazo?
6. ¿Cómo devuelven y eliminan los datos al terminar el contrato?
7. ¿Emiten factura a la institución? ¿Cuál es el precio de renovación?
