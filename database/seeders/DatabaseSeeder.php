<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Client;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\SalonSetting;
use App\Models\Service;
use App\Models\ServiceCategory;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        SalonSetting::current();

        $permissions = [
            'clients', 'services', 'appointments', 'payments', 'inventory',
            'expenses', 'reports', 'employees', 'settings',
        ];

        foreach ($permissions as $module) {
            foreach (['view', 'create', 'update', 'delete'] as $action) {
                Permission::firstOrCreate(['name' => "{$action} {$module}"]);
            }
        }

        $owner = Role::firstOrCreate(['name' => 'owner']);
        $admin = Role::firstOrCreate(['name' => 'admin']);
        $receptionist = Role::firstOrCreate(['name' => 'receptionist']);
        $employee = Role::firstOrCreate(['name' => 'employee']);

        $owner->syncPermissions(Permission::all());
        $admin->syncPermissions(Permission::all());

        $receptionPerms = Permission::whereIn('name', [
            'view clients', 'create clients', 'update clients',
            'view services', 'view appointments', 'create appointments', 'update appointments',
            'view payments', 'create payments', 'update payments',
            'view inventory',
        ])->get();
        $receptionist->syncPermissions($receptionPerms);

        $restrictedForEmployee = ['expenses', 'reports'];
        $employeePerms = Permission::all()->filter(function ($permission) use ($restrictedForEmployee) {
            foreach ($restrictedForEmployee as $module) {
                if (str_ends_with($permission->name, " {$module}")) {
                    return false;
                }
            }

            return true;
        });
        $employee->syncPermissions($employeePerms);

        $this->seedUsers();
        $this->seedServices();
        $this->seedProducts();
        $this->seedClientsAndAppointments();

        foreach (['Rent', 'Salaries', 'Utilities', 'Product Purchases'] as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }
    }

    protected function seedUsers(): void
    {
        $users = [
            ['email' => 'owner@salon.test', 'name' => 'Salon Owner', 'phone' => '0500000001', 'job_title' => 'Owner', 'role' => 'owner'],
            ['email' => 'admin@salon.test', 'name' => 'Salon Admin', 'phone' => '0500000004', 'job_title' => 'Administrator', 'role' => 'admin'],
            ['email' => 'reception@salon.test', 'name' => 'Reception Desk', 'phone' => '0500000002', 'job_title' => 'Receptionist', 'role' => 'receptionist'],
            ['email' => 'rana@salon.test', 'name' => 'Rana Stylist', 'phone' => '0500000003', 'job_title' => 'Hair Stylist', 'role' => 'employee'],
            ['email' => 'mirvat@salon.test', 'name' => 'mirvat', 'phone' => '0500000005', 'job_title' => 'Stylist', 'role' => 'employee'],
            ['email' => 'rania@salon.test', 'name' => 'rania', 'phone' => '0500000006', 'job_title' => 'Stylist', 'role' => 'employee'],
        ];

        foreach ($users as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'phone' => $data['phone'],
                    'job_title' => $data['job_title'],
                    'password' => Hash::make('password'),
                    'is_active' => true,
                ]
            );
            $user->syncRoles([$data['role']]);
        }
    }

    protected function seedServices(): void
    {
        $categories = [
            ['name' => 'Hair', 'color' => '#ec4899'],
            ['name' => 'Makeup', 'color' => '#a855f7'],
            ['name' => 'Nails', 'color' => '#f43f5e'],
            ['name' => 'Skin Care', 'color' => '#14b8a6'],
        ];

        foreach ($categories as $cat) {
            $category = ServiceCategory::firstOrCreate(['name' => $cat['name']], $cat);
            $services = match ($cat['name']) {
                'Hair' => [
                    ['name' => 'Hair Cut', 'duration_minutes' => 45, 'price' => 80],
                    ['name' => 'Hair Coloring', 'duration_minutes' => 120, 'price' => 95],
                ],
                'Makeup' => [['name' => 'Bridal Makeup', 'duration_minutes' => 90, 'price' => 150]],
                'Nails' => [['name' => 'Manicure', 'duration_minutes' => 60, 'price' => 45]],
                'Skin Care' => [
                    ['name' => 'Facial Treatment', 'duration_minutes' => 75, 'price' => 70],
                    ['name' => 'morroco bath', 'duration_minutes' => 30, 'price' => 60],
                ],
                default => [],
            };

            foreach ($services as $service) {
                Service::firstOrCreate(
                    ['name' => $service['name'], 'service_category_id' => $category->id],
                    array_merge($service, ['is_active' => true])
                );
            }
        }
    }

    protected function seedProducts(): void
    {
        $products = [
            ['sku' => 'SHP-001', 'name' => 'Professional Shampoo', 'price' => 25, 'quantity' => 20, 'supplier' => 'Beauty Supply Co'],
            ['sku' => 'SHP-002', 'name' => 'balsam', 'price' => 30, 'quantity' => 10, 'supplier' => null],
            ['sku' => 'SHP-003', 'name' => 'creme', 'price' => 40, 'quantity' => 30, 'supplier' => null],
        ];

        foreach ($products as $product) {
            Product::firstOrCreate(
                ['sku' => $product['sku']],
                array_merge($product, [
                    'status' => 'active',
                    'low_stock_threshold' => 5,
                ])
            );
        }
    }

    protected function seedClientsAndAppointments(): void
    {
        $sara = Client::firstOrCreate(['phone' => '0501234567'], [
            'name' => 'Sara Client',
            'gender' => 'female',
            'loyalty_points' => 0,
        ]);

        $razane = Client::firstOrCreate(['phone' => '81555467'], [
            'name' => 'razane',
            'email' => 'razane@gmail.com',
            'address' => 'tripoli',
            'gender' => 'female',
            'loyalty_points' => 20,
            'last_visit_at' => now()->toDateString(),
        ]);

        Client::firstOrCreate(['phone' => '08777666'], [
            'name' => 'soumaya',
            'email' => 'soumaya@gmail.com',
            'address' => 'almoun',
            'gender' => 'female',
            'loyalty_points' => 10,
            'last_visit_at' => now()->subDays(2)->toDateString(),
        ]);

        Client::firstOrCreate(['phone' => '03444555'], [
            'name' => 'lamar',
            'email' => 'lamar@gmail.com',
            'address' => 'beirut',
            'gender' => 'female',
            'loyalty_points' => 10,
        ]);

        $mirvat = User::where('email', 'mirvat@salon.test')->first();
        $rania = User::where('email', 'rania@salon.test')->first();
        $rana = User::where('email', 'rana@salon.test')->first();

        $hairCut = Service::where('name', 'Hair Cut')->pluck('id')->all();
        $manicure = Service::where('name', 'Manicure')->pluck('id')->all();
        $today = now()->toDateString();

        if ($mirvat && $hairCut !== []) {
            $apt1 = Appointment::firstOrCreate(
                [
                    'client_id' => $razane->id,
                    'employee_id' => $mirvat->id,
                    'appointment_date' => $today,
                    'start_time' => '10:00',
                ],
                [
                    'duration_minutes' => 45,
                    'status' => 'completed',
                ]
            );
            $apt1->services()->sync($hairCut);
        }

        if ($rania && $manicure !== []) {
            $apt2 = Appointment::firstOrCreate(
                [
                    'client_id' => $razane->id,
                    'employee_id' => $rania->id,
                    'appointment_date' => $today,
                    'start_time' => '11:30',
                ],
                [
                    'duration_minutes' => 60,
                    'status' => 'completed',
                ]
            );
            $apt2->services()->sync($manicure);
        }

        if ($rana && $hairCut !== []) {
            Appointment::firstOrCreate(
                [
                    'client_id' => $sara->id,
                    'employee_id' => $rana->id,
                    'appointment_date' => $today,
                    'start_time' => '14:00',
                ],
                [
                    'duration_minutes' => 45,
                    'status' => 'pending',
                ]
            )->services()->sync($hairCut);
        }
    }
}
