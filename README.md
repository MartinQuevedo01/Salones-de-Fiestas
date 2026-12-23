# Salones de Fiestas

Sistema de gestión para un salón de fiestas: agenda, presupuestos, cobros, invitados y mesas. Hecho con Laravel 13.

**[Probar la demo](https://martinquevedo01.github.io/Salones-de-Fiestas/)**. No hay que registrarse: entrás como dueño o como recepción, con datos inventados.

![Agenda del salón: una guirnalda muestra los próximos sábados, encendidos los vendidos y apagados los libres](docs/agenda.png)

## Qué hace

- **Agenda.** El calendario del mes y los próximos doce sábados de un vistazo. No deja confirmar dos eventos en la misma fecha y cuenta el tiempo de limpieza entre uno y otro.
- **Presupuestos.** Suma servicios de precio fijo o por invitado, y los descarga en PDF. Si cambia la lista de precios, los presupuestos ya hechos no se modifican.
- **Cobros.** Registra señas y pagos. Cuando lo cobrado llega a la seña, la fecha queda confirmada.
- **Invitados y mesas.** Se pega la lista de nombres y se arma el salón arrastrando a cada persona a su mesa. Lleva la cuenta de confirmados y de menús especiales.
- **Ingresos.** Cobrado por mes, sábados vendidos, facturación por tipo de evento y saldos pendientes.
- **Roles.** Recepción maneja eventos, clientes y cobros. Solo el dueño ve los ingresos, cambia precios y anula pagos.

| Invitados y mesas | Ingresos |
| --- | --- |
| ![Mesas redondas vistas desde arriba, con los lugares ocupados](docs/mesas.png) | ![Gráfico de lo cobrado por mes](docs/ingresos.png) |

## Instalación

Hace falta PHP 8.3 o superior, con la extensión de SQLite, y Composer.

```bash
git clone https://github.com/MartinQuevedo01/Salones-de-Fiestas.git
cd Salones-de-Fiestas
composer run setup
php artisan serve
```

Abrí `http://localhost:8000`. Los usuarios de prueba son `duenio@salon.test` y `recepcion@salon.test`, con la contraseña `salon1234`.

Usa SQLite para que funcione sin configurar nada. Para MySQL o PostgreSQL, cambiá la conexión en `.env`.

**Antes de usarlo en un salón real:** poné `SALON_DEMO=false`, `APP_ENV=production` y `APP_DEBUG=false` en `.env`, corré las migraciones sin `--seed` y creá tu propio usuario dueño:

```bash
php artisan migrate --force
php artisan salon:duenio "Tu nombre" tu@email.com
```

## Cómo está hecho

| Dónde | Qué hay |
| --- | --- |
| `app/Acciones` | Las reglas del negocio: fechas ocupadas, confirmación por seña y saldos |
| `app/Http/Controllers` | Una clase por sección, sin lógica de negocio |
| `app/Models`, `app/Enums` | Eventos, clientes, servicios, pagos, invitados y mesas |
| `resources/views` | Pantallas en Blade |
| `public/css`, `public/js` | Estilos y scripts propios, sin compilación |
| `tests` | Pruebas de las reglas, los permisos y todas las pantallas |

Algunas decisiones:

- **Una fecha, un evento.** La confirmación bloquea la fila del salón dentro de una transacción. Así, dos personas no pueden vender la misma noche al mismo tiempo.
- **Importes en pesos enteros**, sin decimales flotantes.
- **Los pagos no se borran:** al anularlos dejan de contar, pero quedan registrados.

```bash
php artisan test
```

## La demo en el navegador

La demo no usa servidor. Es este mismo Laravel, corriendo con PHP compilado a WebAssembly ([php-wasm](https://github.com/WordPress/wordpress-playground), con licencia GPL) y una base SQLite en memoria. Los datos quedan guardados en el navegador de cada visitante.

El código está en `demo`. En cada cambio, GitHub Actions corre las pruebas, arma la demo, la recorre en Chrome y recién entonces la publica.
