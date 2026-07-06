<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Room;
use App\Models\Service;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Roles
        $roles = [
            'super-admin' => 'Super Administrator',
            'company-admin' => 'Company Administrator',
            'store-admin' => 'Store Administrator',
            'doctor-employee' => 'Doctor / Employee',
        ];

        $roleModels = [];
        foreach ($roles as $slug => $name) {
            $roleModels[$slug] = Role::create([
                'name' => $name,
                'slug' => $slug,
                'description' => "Role for $name",
            ]);
        }

        // 2. Seed Permissions
        $permissions = [
            'manage-companies' => 'Manage Companies',
            'manage-stores' => 'Manage Stores',
            'manage-rooms' => 'Manage Rooms',
            'manage-services' => 'Manage Services',
            'manage-employees' => 'Manage Employees',
            'manage-customers' => 'Manage Customers',
            'manage-appointments' => 'Manage Appointments',
            'view-reports' => 'View Reports',
        ];

        $permissionModels = [];
        foreach ($permissions as $slug => $name) {
            $permissionModels[$slug] = Permission::create([
                'name' => $name,
                'slug' => $slug,
                'description' => "Permission to $name",
            ]);
        }

        // 3. Assign Permissions to Roles
        // Super Admin gets all
        $roleModels['super-admin']->permissions()->sync(Permission::all());

        // Company Admin gets everything except company management
        $companyAdminPermissions = Permission::where('slug', '!=', 'manage-companies')->get();
        $roleModels['company-admin']->permissions()->sync($companyAdminPermissions);

        // Store Admin gets store level management
        $storeAdminPermissions = Permission::whereIn('slug', [
            'manage-rooms',
            'manage-employees',
            'manage-customers',
            'manage-appointments',
            'view-reports'
        ])->get();
        $roleModels['store-admin']->permissions()->sync($storeAdminPermissions);

        // Doctor/Employee gets appointments
        $doctorPermissions = Permission::whereIn('slug', [
            'manage-appointments',
            'view-reports'
        ])->get();
        $roleModels['doctor-employee']->permissions()->sync($doctorPermissions);

        // 4. Seed Company
        $company = Company::create([
            'name' => 'Magrabi',
            'slug' => 'magrabi',
            'status' => 'active',
        ]);

        // 5. Seed Store
        $store = Store::create([
            'company_id' => $company->id,
            'name' => 'Dubai Mall',
            'slug' => 'dubai-mall',
            'country' => 'UAE',
            'city' => 'Dubai',
            'address' => 'Ground Floor, The Dubai Mall',
            'phone' => '+971-4-3398228',
            'email' => 'dubaimall@magrabi.com',
            'status' => 'active',
        ]);

        // 6. Seed Rooms
        $room1 = Room::create([
            'store_id' => $store->id,
            'name' => 'Eye Test Room 1',
            'type' => 'Eye Test Room',
            'status' => 'active',
        ]);

        $room2 = Room::create([
            'store_id' => $store->id,
            'name' => 'Consultation Room 1',
            'type' => 'Consultation Room',
            'status' => 'active',
        ]);

        // 7. Seed Services
        $service1 = Service::create([
            'name' => 'Eye Test',
            'slug' => 'eye-test',
            'description' => 'Comprehensive eye examination by certified optometrist.',
            'duration_minutes' => 20,
            'price' => 150.00,
            'status' => 'active',
        ]);

        $service2 = Service::create([
            'name' => 'Contact Lens Fitting',
            'slug' => 'contact-lens-fitting',
            'description' => 'Professional assessment and custom contact lens fitting.',
            'duration_minutes' => 30,
            'price' => 200.00,
            'status' => 'active',
        ]);

        // Link services to store
        $store->services()->sync([$service1->id, $service2->id]);

        // 8. Seed Users
        // Super Admin
        $superAdmin = User::create([
            'role_id' => $roleModels['super-admin']->id,
            'store_id' => null,
            'name' => 'Admin User',
            'email' => 'admin@magrabi.com',
            'password' => Hash::make('password123'),
            'phone' => '+971-50-0000000',
            'status' => 'active',
        ]);

        // Store Admin
        $storeAdmin = User::create([
            'role_id' => $roleModels['store-admin']->id,
            'store_id' => $store->id,
            'name' => 'Dubai Mall Manager',
            'email' => 'manager.dubai@magrabi.com',
            'password' => Hash::make('password123'),
            'phone' => '+971-50-1111111',
            'status' => 'active',
        ]);

        // Doctors (Service Providers)
        $doctorBatra = User::create([
            'role_id' => $roleModels['doctor-employee']->id,
            'store_id' => $store->id,
            'name' => 'Dr. Batra',
            'email' => 'dr.batra@magrabi.com',
            'password' => Hash::make('password123'),
            'phone' => '+971-50-2222222',
            'status' => 'active',
        ]);
        $doctorBatra->services()->sync([$service1->id]); // Performs Eye Tests

        $doctorVikram = User::create([
            'role_id' => $roleModels['doctor-employee']->id,
            'store_id' => $store->id,
            'name' => 'Dr. Vikram',
            'email' => 'dr.vikram@magrabi.com',
            'password' => Hash::make('password123'),
            'phone' => '+971-50-3333333',
            'status' => 'active',
        ]);
        $doctorVikram->services()->sync([$service1->id, $service2->id]); // Performs both

        // 9. Seed Customers
        $customer1 = Customer::create([
            'name' => 'James Carter',
            'email' => 'JamesCarter@gmail.com',
            'phone' => '+96602-6274913',
            'status' => 'active',
        ]);

        $customer2 = Customer::create([
            'name' => 'Aisha Noor',
            'email' => 'aisha.noor@gmail.com',
            'phone' => '+971-50-4444444',
            'status' => 'active',
        ]);

        $customer3 = Customer::create([
            'name' => 'Charlotte Turner',
            'email' => 'charlotte.t@gmail.com',
            'phone' => '+971-50-5555555',
            'status' => 'active',
        ]);

        // 10. Seed Appointments (sample data match Figma times: 10:00 AM, 10:30 AM, etc.)
        $todayStr = '2025-07-17'; // Figma specific date e.g. "17-07-2025"
        
        // James Carter appointment
        Appointment::create([
            'customer_id' => $customer1->id,
            'store_id' => $store->id,
            'room_id' => $room1->id,
            'service_id' => $service1->id,
            'employee_id' => $doctorBatra->id,
            'date' => $todayStr,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed', // matches "Completed" status in Figma detail
            'notes' => 'Routine eye checkup. Patient wears contact lenses.',
        ]);

        // Aisha Noor appointment
        Appointment::create([
            'customer_id' => $customer2->id,
            'store_id' => $store->id,
            'room_id' => $room1->id,
            'service_id' => $service1->id,
            'employee_id' => $doctorBatra->id,
            'date' => $todayStr,
            'start_time' => '10:30:00',
            'end_time' => '11:00:00',
            'status' => 'pending',
            'notes' => 'First-time eye exam.',
        ]);

        // Charlotte Turner appointment
        Appointment::create([
            'customer_id' => $customer3->id,
            'store_id' => $store->id,
            'room_id' => $room2->id,
            'service_id' => $service2->id,
            'employee_id' => $doctorVikram->id,
            'date' => $todayStr,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'pending',
            'notes' => 'Fitting check.',
        ]);

        // Cancelled appointment
        Appointment::create([
            'customer_id' => $customer2->id,
            'store_id' => $store->id,
            'room_id' => $room1->id,
            'service_id' => $service1->id,
            'employee_id' => $doctorVikram->id,
            'date' => $todayStr,
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'cancelled',
            'notes' => 'Cancelled by customer.',
        ]);

        // No Show appointment
        Appointment::create([
            'customer_id' => $customer3->id,
            'store_id' => $store->id,
            'room_id' => $room2->id,
            'service_id' => $service2->id,
            'employee_id' => $doctorVikram->id,
            'date' => $todayStr,
            'start_time' => '12:30:00',
            'end_time' => '13:00:00',
            'status' => 'no-show',
            'notes' => 'Customer did not show up.',
        ]);
    }
}
