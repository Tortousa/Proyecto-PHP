<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Car;
use App\Models\CarModel;
use App\Models\CarType;
use App\Models\City;
use App\Models\Extra;
use App\Models\Feature;
use App\Models\FuelType;
use App\Models\Insurance;
use App\Models\Invoice;
use App\Models\Maker;
use App\Models\Rental;
use App\Models\State;
use App\Models\User;
use Faker\Generator;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Datos de ejemplo de Segunda Marcha: sucursales en España, flota de turismos, SUV, furgonetas y motos,
// personal por sucursal, clientes, catálogo de extras y seguros, y algunas reservas.
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    // tipo => [tarifa diaria mínima, máxima, fianza]
    private const TYPES = [
        'Turismo'   => [29, 55, 300],
        'SUV'       => [49, 89, 500],
        'Furgoneta' => [59, 99, 600],
        'Moto'      => [25, 45, 200],
    ];

    // marca => [modelo => tipo]
    private const MODELS = [
        'Seat'       => ['Ibiza' => 'Turismo', 'León' => 'Turismo', 'Ateca' => 'SUV'],
        'Toyota'     => ['Yaris' => 'Turismo', 'Corolla' => 'Turismo', 'C-HR' => 'SUV'],
        'Renault'    => ['Clio' => 'Turismo', 'Kangoo' => 'Furgoneta', 'Trafic' => 'Furgoneta'],
        'Volkswagen' => ['Golf' => 'Turismo', 'T-Roc' => 'SUV', 'Transporter' => 'Furgoneta'],
        'Ford'       => ['Transit Custom' => 'Furgoneta', 'Puma' => 'SUV'],
        'Yamaha'     => ['NMAX 125' => 'Moto', 'MT-07' => 'Moto'],
        'Honda'      => ['PCX 125' => 'Moto', 'CB500X' => 'Moto'],
    ];

    // provincia => [ciudad => [[código, nombre, dirección, teléfono], ...]]
    private const BRANCHES = [
        'Valencia' => [
            'Valencia' => [
                ['VLC01', 'Segunda Marcha Valencia Centro', 'Calle de Colón 20', '963000101'],
                ['VLC02', 'Segunda Marcha Aeropuerto de Valencia', 'Carretera del Aeropuerto s/n, Manises', '963000102'],
            ],
        ],
        'Alicante' => [
            'Alicante' => [['ALC01', 'Segunda Marcha Alicante Estación', 'Avenida de Salamanca 2', '965000201']],
        ],
        'Madrid' => [
            'Madrid' => [['MAD01', 'Segunda Marcha Madrid Atocha', 'Plaza del Emperador Carlos V 5', '910000301']],
        ],
        'Barcelona' => [
            'Barcelona' => [['BCN01', 'Segunda Marcha Barcelona Sants', 'Plaça dels Països Catalans 1', '930000401']],
        ],
    ];

    // Semilla fija: dos ejecuciones generan los mismos datos (nombres, matrículas, tarifas, reservas...).
    // Solo cambian las fechas, que se calculan respecto al día de hoy para que haya
    // reservas pasadas, en curso y futuras.
    public const SEED = 2026;

    private Generator $faker;

    public function run(): void
    {
        if (Car::count() > 0) {
            return;
        }

        // Mismo Faker que usan las factories (no el de fake(), que es otra instancia)
        $this->faker = app(Generator::class);
        $this->faker->seed(self::SEED);
        $this->faker->unique(true); // olvida los valores únicos de ejecuciones previas en el mismo proceso
        // Collection::random() usa Random\Randomizer (no admite semilla): aquí se elige con randomElement(s)

        $this->seedCatalogs();
        $branches = $this->seedBranches();
        $this->seedStaff($branches);
        $this->seedFleet($branches);
        $this->seedRentals();

        $this->call(CarImageSeeder::class);
    }

    private function seedCatalogs(): void
    {
        foreach (array_keys(self::TYPES) as $type) {
            CarType::create(['name' => $type]);
        }

        foreach (['Gasolina', 'Diésel', 'Eléctrico', 'Híbrido'] as $fuel) {
            FuelType::create(['name' => $fuel]);
        }

        foreach (self::MODELS as $maker => $models) {
            $makerModel = Maker::create(['name' => $maker]);
            foreach (array_keys($models) as $model) {
                CarModel::create(['name' => $model, 'maker_id' => $makerModel->id]);
            }
        }

        // El equipamiento base (ABS, climatizador...) lo crea la migración de features
        Feature::firstOrCreate(['slug' => 'apple_carplay'], ['name' => 'Apple CarPlay / Android Auto', 'category' => 'multimedia']);
        Feature::firstOrCreate(['slug' => 'rear_camera'], ['name' => 'Cámara trasera', 'category' => 'seguridad']);

        $extras = [
            ['GPS', 'Navegador GPS', 'per_day', 5, 1],
            ['CHILD_SEAT', 'Silla infantil', 'per_day', 6, 2],
            ['EXTRA_DRIVER', 'Conductor adicional', 'per_day', 8, 2],
            ['SNOW_CHAINS', 'Cadenas para nieve', 'per_rental', 15, 1],
            ['WIFI', 'Router wifi portátil', 'per_day', 4, 1],
            ['HELMET', 'Casco adicional (motos)', 'per_rental', 10, 1],
        ];
        foreach ($extras as [$code, $name, $type, $price, $max]) {
            Extra::create(['code' => $code, 'name' => $name, 'pricing_type' => $type, 'price' => $price, 'max_quantity' => $max]);
        }

        $insurances = [
            ['BASIC', 'Básico', 'Responsabilidad civil obligatoria.', 0, 1000],
            ['PLUS', 'Plus', 'Daños propios con franquicia reducida.', 12, 400],
            ['PREMIUM', 'Premium', 'Cobertura total sin franquicia, lunas y neumáticos.', 22, 0],
        ];
        foreach ($insurances as [$code, $name, $description, $daily, $deductible]) {
            Insurance::create(compact('code', 'name', 'description') + ['daily_price' => $daily, 'deductible' => $deductible]);
        }
    }

    /** @return \Illuminate\Support\Collection<int, Branch> */
    private function seedBranches()
    {
        $branches = collect();

        foreach (self::BRANCHES as $stateName => $cities) {
            $state = State::create(['name' => $stateName]);

            foreach ($cities as $cityName => $offices) {
                $city = City::create(['name' => $cityName, 'state_id' => $state->id]);

                foreach ($offices as [$code, $name, $address, $phone]) {
                    $branches->push(Branch::create([
                        'code'    => $code,
                        'name'    => $name,
                        'city_id' => $city->id,
                        'address' => $address,
                        'phone'   => $phone,
                        'email'   => strtolower($code) . '@segundamarcha.test',
                    ]));
                }
            }
        }

        return $branches;
    }

    private function seedStaff($branches): void
    {
        $password = Hash::make('password');

        // Cuentas fijas para probar cada rol (contraseña: password)
        $main = $branches->first();
        $fixed = [
            ['admin@example.com', 'Admin Segunda Marcha', User::ADMIN, null],
            ['test@example.com', 'Cliente de prueba', User::CUSTOMER, null],
            ['gerente@example.com', 'Gerente Valencia', User::MANAGER, $main->id],
            ['agente@example.com', 'Agente Valencia', User::AGENT, $main->id],
            ['mecanico@example.com', 'Mecánico Valencia', User::MECHANIC, $main->id],
        ];
        foreach ($fixed as [$email, $name, $rol, $branchId]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => $password, 'rol' => $rol,
                'branch_id' => $branchId, 'email_verified_at' => now(),
            ]);
        }

        // Plantilla del resto de sucursales: 1 gerente, 2 agentes y 1 mecánico
        foreach ($branches->skip(1) as $branch) {
            User::factory()->manager()->create(['branch_id' => $branch->id]);
            User::factory()->agent()->count(2)->create(['branch_id' => $branch->id]);
            User::factory()->mechanic()->create(['branch_id' => $branch->id]);
        }

        User::factory()->count(15)->create();
    }

    private function seedFleet($branches): void
    {
        $types    = CarType::pluck('id', 'name');
        $fuels    = FuelType::pluck('id', 'name');
        $models   = CarModel::with('maker')->orderBy('id')->get();
        $features = Feature::orderBy('id')->pluck('id');

        foreach ($branches as $branch) {
            foreach ($this->faker->randomElements($models->all(), 10) as $model) {
                $typeName = self::MODELS[$model->maker->name][$model->name];
                [$min, $max, $deposit] = self::TYPES[$typeName];

                $car = Car::factory()->published()->create([
                    'branch_id'    => $branch->id,
                    'maker_id'     => $model->maker_id,
                    'model_id'     => $model->id,
                    'car_type_id'  => $types[$typeName],
                    'fuel_type_id' => $typeName === 'Moto' ? $fuels['Gasolina'] : $this->faker->randomElement($fuels->all()),
                    'daily_rate'   => $this->faker->numberBetween($min, $max),
                    'deposit'      => $deposit,
                ]);

                if ($typeName !== 'Moto') {
                    $car->features()->sync($this->faker->randomElements($features->all(), $this->faker->numberBetween(4, 8)));
                }
            }
        }
    }

    // Reservas de ejemplo: el seguro y los extras se contratan con los métodos del modelo
    // (applyInsurance / addExtra), que congelan los precios en la reserva y en el pivote rental_extra.
    private function seedRentals(): void
    {
        $customers  = User::customers()->orderBy('id')->get();
        $insurances = Insurance::orderBy('id')->get();
        $extras     = Extra::where('code', '!=', 'HELMET')->orderBy('id')->get();

        foreach ($this->faker->randomElements(Car::orderBy('id')->get()->all(), 12) as $i => $car) {
            $start  = now()->addDays(($i - 4) * 4)->startOfDay();
            $end    = $start->copy()->addDays($this->faker->numberBetween(1, 5));
            $status = match (true) {
                $end->isPast()   => 'completed',
                $start->isPast() => 'active',
                default          => $i % 2 ? 'confirmed' : 'requested',
            };

            $rental = Rental::factory()->create([
                'car_id'      => $car->id,
                'customer_id' => $this->faker->randomElement($customers->all())->id,
                'start_date'  => $start->toDateString(),
                'end_date'    => $end->toDateString(),
                'status'      => $status,
            ]);

            $rental->applyInsurance($this->faker->randomElement($insurances->all()));
            foreach ($this->faker->randomElements($extras->all(), $this->faker->numberBetween(1, 2)) as $extra) {
                $rental->addExtra($extra, $this->faker->numberBetween(1, $extra->max_quantity));
            }

            $rental->update([
                'payment_status' => $status === 'requested' ? 'unpaid' : 'paid',
                'paid_at'        => $status === 'requested' ? null : $start->copy()->subDays(3),
                'deposit_status' => match ($status) {
                    'completed' => 'returned',
                    'active'    => 'held',
                    default     => 'pending',
                },
            ]);

            if ($status === 'completed') {
                Invoice::issueFor($rental->fresh());
            }
        }
    }
}

