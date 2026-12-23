<?php

namespace Database\Seeders;

use App\Enums\Asistencia;
use App\Enums\EstadoEvento;
use App\Enums\MedioPago;
use App\Enums\Menu;
use App\Enums\Modalidad;
use App\Enums\Rol;
use App\Enums\TipoEvento;
use App\Models\Cliente;
use App\Models\Evento;
use App\Models\Salon;
use App\Models\Servicio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Datos inventados para probar el sistema. Las fechas se calculan a partir de hoy,
 * así siempre hay eventos pasados y futuros.
 */
class DatabaseSeeder extends Seeder
{
    private const NOMBRES = [
        'Martina', 'Lucía', 'Valentina', 'Camila', 'Sofía', 'Julieta', 'Agustina', 'Micaela', 'Rocío', 'Florencia', 'Paula', 'Carolina',
        'Mateo', 'Joaquín', 'Tomás', 'Nicolás', 'Federico', 'Santiago', 'Ezequiel', 'Damián', 'Gustavo', 'Hernán', 'Ramiro', 'Leandro',
        'Beatriz', 'Mirta', 'Norma', 'Silvia', 'Graciela', 'Oscar', 'Rubén', 'Jorge', 'Héctor', 'Alberto', 'Delfina', 'Bautista',
    ];

    private const APELLIDOS = [
        'Acosta', 'Benítez', 'Cabrera', 'Domínguez', 'Escobar', 'Ferreyra', 'Giménez', 'Herrera', 'Ibarra', 'Juárez', 'Ledesma', 'Maidana',
        'Núñez', 'Ojeda', 'Peralta', 'Quiroga', 'Ríos', 'Sosa', 'Toledo', 'Valdez', 'Vera', 'Zárate', 'Molina', 'Correa',
    ];

    /** @var Collection<string, Servicio> */
    private Collection $servicios;

    private int $quinces = 0; // Para recorrer los nombres sin repetir seguido

    public function run(): void
    {
        mt_srand(20); // Siempre los mismos datos

        User::query()->create(['name' => 'Daniel', 'email' => 'duenio@salon.test', 'password' => 'salon1234', 'rol' => Rol::Duenio]);
        User::query()->create(['name' => 'Bruno', 'email' => 'recepcion@salon.test', 'password' => 'salon1234', 'rol' => Rol::Recepcion]);

        Salon::query()->create([
            'nombre' => 'Salón Tres Faroles',
            'direccion' => 'Av. Ejemplo 1234, Ituzaingó',
            'telefono' => '11 5555-0100',
            'email' => 'hola@tresfaroles.test',
            'capacidad' => 180,
            'minutos_entre_eventos' => 120,
            'porcentaje_senia' => 30,
            'dias_validez_presupuesto' => 15,
            'alquiler_base' => 1_900_000,
        ]);

        $this->servicios();
        $this->temporada();
        $this->destacado();
    }

    private function servicios(): void
    {
        $this->servicios = collect([
            ['Menú completo', 'Recepción, plato principal, postre y mesa dulce', Modalidad::PorPersona, 34_000],
            ['Menú informal', 'Pernil, pizzas y bocados calientes', Modalidad::PorPersona, 21_000],
            ['Merienda infantil', 'Panchos, papas, gaseosa y golosinas', Modalidad::PorPersona, 12_000],
            ['Barra de tragos', 'Seis horas, con y sin alcohol', Modalidad::PorPersona, 9_500],
            ['DJ, sonido y luces', 'Con pantalla y máquina de humo', Modalidad::Fijo, 480_000],
            ['Decoración y centros de mesa', 'Según paleta de colores', Modalidad::Fijo, 390_000],
            ['Fotografía y video', 'Cobertura completa y álbum digital', Modalidad::Fijo, 620_000],
            ['Animación infantil', 'Dos animadores, tres horas', Modalidad::Fijo, 210_000],
            ['Cabina de fotos', 'Impresiones sin límite', Modalidad::Fijo, 230_000],
            ['Seguridad', 'Dos personas durante el evento', Modalidad::Fijo, 180_000],
        ])->mapWithKeys(fn (array $fila) => [$fila[0] => Servicio::query()->create([
            'nombre' => $fila[0], 'descripcion' => $fila[1], 'modalidad' => $fila[2], 'precio' => $fila[3],
        ])]);

        Servicio::query()->create(['nombre' => 'Pantalla gigante', 'descripcion' => 'Se dejó de ofrecer', 'modalidad' => Modalidad::Fijo, 'precio' => 150_000, 'activo' => false]);
    }

    /** Un año y medio de sábados, con más huecos cuanto más lejos, y algunos domingos a la tarde. */
    private function temporada(): void
    {
        $hoy = CarbonImmutable::today();
        $sabado = $hoy->subMonths(12)->next(CarbonImmutable::SATURDAY);
        $destacado = $this->sabadoDestacado();

        for ($semana = 0; $semana < 88; $semana++, $sabado = $sabado->addWeek()) {
            if ($sabado->isSameDay($destacado)) {
                continue;
            }

            $faltan = (int) $hoy->diffInWeeks($sabado, false);
            $chance = match (true) {
                abs($faltan) <= 4 => 92,
                $faltan < 0 => 80,
                default => max(12, 66 - $faltan * 3),
            };

            if ($this->sale($chance)) {
                $this->evento($sabado->setTime(21, 0), 8, $this->uno([TipoEvento::Quince, TipoEvento::Quince, TipoEvento::Casamiento, TipoEvento::Cumpleanios, TipoEvento::Egresados]), EstadoEvento::Confirmado);
            } elseif ($faltan > 0 && $faltan < 26 && $this->sale(45)) {
                $this->evento($sabado->setTime(21, 0), 8, $this->uno([TipoEvento::Quince, TipoEvento::Casamiento]), $this->uno([EstadoEvento::Presupuestado, EstadoEvento::Consulta]));
            }

            if ($faltan < 16 && $this->sale(34)) {
                $this->evento($sabado->addDay()->setTime(15, 0), 4, $this->uno([TipoEvento::Infantil, TipoEvento::Infantil, TipoEvento::Bautismo]), EstadoEvento::Confirmado);
            }

            if ($faltan < 10 && $this->sale(12)) {
                $this->evento($sabado->subDays(2)->setTime(19, 0), 5, TipoEvento::Empresa, EstadoEvento::Confirmado);
            }
        }

        // Una consulta para una noche que ya está vendida, y un evento que se canceló
        $vendido = Evento::query()->confirmados()->where('inicio', '>', $hoy->addWeeks(4))->orderBy('inicio')->first();
        if ($vendido) {
            $this->evento(CarbonImmutable::instance($vendido->inicio), 8, TipoEvento::Casamiento, EstadoEvento::Consulta);
        }
        $this->evento($hoy->addWeeks(9)->next(CarbonImmutable::FRIDAY)->setTime(21, 0), 7, TipoEvento::Cumpleanios, EstadoEvento::Cancelado);
    }

    private function evento(CarbonImmutable $inicio, int $horas, TipoEvento $tipo, EstadoEvento $estado): Evento
    {
        $cliente = $this->cliente();
        $nombre = match ($tipo) {
            TipoEvento::Quince => 'Quince de '.self::NOMBRES[1 + 4 * $this->quinces++ % 11],
            TipoEvento::Casamiento => 'Casamiento de '.self::NOMBRES[mt_rand(0, 11)].' y '.self::NOMBRES[mt_rand(12, 23)],
            TipoEvento::Infantil => 'Cumple de '.$this->uno(self::NOMBRES),
            TipoEvento::Bautismo => 'Bautismo de '.$this->uno(self::NOMBRES),
            TipoEvento::Egresados => 'Egresados Escuela N.º '.mt_rand(2, 48),
            TipoEvento::Empresa => 'Encuentro '.$this->uno(['Distribuidora Oeste', 'Cooperativa La Unión', 'Estudio Norte', 'Metalúrgica Sur']),
            default => $this->uno(['50', '40', '60', '30']).' de '.$this->uno(self::NOMBRES),
        };

        $chico = in_array($tipo, [TipoEvento::Infantil, TipoEvento::Bautismo], true);

        $evento = $cliente->eventos()->make([
            'nombre' => $nombre,
            'tipo' => $tipo,
            'inicio' => $inicio,
            'fin' => $inicio->addHours($horas),
            'invitados' => $chico ? mt_rand(7, 14) * 5 : mt_rand(15, 34) * 5,
            'alquiler' => $chico ? 700_000 : 1_900_000,
            'descuento' => $this->sale(20) ? 150_000 : 0,
        ]);
        $evento->estado = $estado;
        $evento->save();

        if ($estado !== EstadoEvento::Consulta) {
            $this->presupuesto($evento);
        }

        if ($estado === EstadoEvento::Confirmado) {
            $this->pagos($evento);
        }

        return $evento;
    }

    private function presupuesto(Evento $evento): void
    {
        $nombres = match ($evento->tipo) {
            TipoEvento::Infantil => ['Merienda infantil', 'Animación infantil'],
            TipoEvento::Bautismo => ['Menú informal', 'Decoración y centros de mesa'],
            TipoEvento::Empresa => ['Menú informal', 'Barra de tragos'],
            TipoEvento::Egresados => ['Menú informal', 'DJ, sonido y luces', 'Seguridad'],
            default => ['Menú completo', 'DJ, sonido y luces', ...$this->algunos(['Barra de tragos', 'Decoración y centros de mesa', 'Fotografía y video', 'Cabina de fotos'], 2)],
        };

        foreach ($nombres as $nombre) {
            $servicio = $this->servicios[$nombre];
            $evento->renglones()->create([
                'servicio_id' => $servicio->id,
                'nombre' => $servicio->nombre,
                'modalidad' => $servicio->modalidad,
                'precio' => $servicio->precio,
                'cantidad' => 1,
            ]);
        }
    }

    /** Seña al reservar y el resto en cuotas hasta el día de la fiesta. */
    private function pagos(Evento $evento): void
    {
        $evento->load('renglones');
        $hoy = CarbonImmutable::today();
        $dia = CarbonImmutable::instance($evento->inicio)->startOfDay();
        $reserva = $dia->subDays(mt_rand(80, 200))->min($hoy->subDays(mt_rand(3, 25)));
        $total = $evento->total();

        $cuotas = [[$reserva, 35], [$dia->subDays(45), 30], [$dia->subDays(7), 35]];
        $pagado = 0;

        foreach ($cuotas as $i => [$fecha, $porcentaje]) {
            $fecha = $fecha->max($reserva);

            if ($fecha->isAfter($hoy)) {
                break;
            }

            $ultima = $i === count($cuotas) - 1;
            if ($ultima && $dia->isBefore($hoy->subWeeks(1)) && $dia->isAfter($hoy->subWeeks(6)) && $this->sale(30)) {
                break; // Alguno quedó debiendo
            }

            $importe = $ultima ? $total - $pagado : (int) round($total * $porcentaje / 100, -3);
            $pagado += $importe;
            $evento->pagos()->create([
                'fecha' => $fecha,
                'importe' => $importe,
                'medio' => $this->uno([MedioPago::Transferencia, MedioPago::Transferencia, MedioPago::Efectivo, MedioPago::MercadoPago, MedioPago::Tarjeta]),
                'detalle' => $i === 0 ? 'Seña' : ($ultima ? 'Saldo' : 'Segundo pago'),
                'user_id' => mt_rand(1, 2),
            ]);
        }
    }

    private function sabadoDestacado(): CarbonImmutable
    {
        return CarbonImmutable::today()->addWeeks(2)->next(CarbonImmutable::SATURDAY);
    }

    /** Una fiesta cercana, con la lista de invitados cargada y las mesas a medio armar. */
    private function destacado(): void
    {
        $evento = $this->evento($this->sabadoDestacado()->setTime(21, 0), 8, TipoEvento::Quince, EstadoEvento::Confirmado);
        $evento->update(['nombre' => 'Quince de Martina', 'invitados' => 120, 'notas' => "Vals a las 23:30.\nLa torta la trae la familia: llega a las 19."]);

        $mesas = collect(range(1, 12))->map(fn (int $n) => $evento->mesas()->create(['nombre' => $n === 1 ? 'Principal' : "Mesa {$n}", 'lugares' => $n === 1 ? 8 : 10]));
        $lugares = $mesas->flatMap(fn ($mesa) => array_fill(0, $mesa->lugares, $mesa->id))->all();
        $usados = [];

        for ($i = 0; $i < 112; $i++) {
            do {
                $nombre = $this->uno(self::NOMBRES).' '.$this->uno(self::APELLIDOS);
            } while (isset($usados[$nombre]));
            $usados[$nombre] = true;

            $asistencia = $this->sale(8) ? Asistencia::NoAsiste : ($this->sale(75) ? Asistencia::Confirmado : Asistencia::Pendiente);
            $ubicado = $asistencia === Asistencia::Confirmado && $i < 98;

            $evento->listaInvitados()->create([
                'nombre' => $nombre,
                'asistencia' => $asistencia,
                'menu' => $this->sale(80) ? Menu::Clasico : $this->uno([Menu::Vegetariano, Menu::Vegano, Menu::SinTacc, Menu::Infantil]),
                'mesa_id' => $ubicado ? array_shift($lugares) : null,
            ]);
        }
    }

    private function cliente(): Cliente
    {
        $nombre = $this->uno(self::NOMBRES);
        $apellido = $this->uno(self::APELLIDOS);

        return Cliente::query()->create([
            'nombre' => "{$nombre} {$apellido}",
            'telefono' => '11 5555-'.str_pad((string) mt_rand(200, 9999), 4, '0', STR_PAD_LEFT),
            'email' => str($nombre.'.'.$apellido)->ascii()->lower().'@ejemplo.test',
        ]);
    }

    private function sale(int $porcentaje): bool
    {
        return mt_rand(1, 100) <= $porcentaje;
    }

    private function uno(array $opciones): mixed
    {
        return $opciones[mt_rand(0, count($opciones) - 1)];
    }

    private function algunos(array $opciones, int $cantidad): array
    {
        while (count($opciones) > $cantidad) {
            array_splice($opciones, mt_rand(0, count($opciones) - 1), 1);
        }

        return $opciones;
    }
}
