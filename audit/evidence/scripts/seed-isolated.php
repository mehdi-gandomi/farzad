<?php

use App\Models\Equipment;
use App\Models\Factory;
use App\Models\User;
use Database\Seeders\CmmsRolesAndPermissionsSeeder;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

$root = dirname(__DIR__, 3);
$dir = getenv('CMMS_AUDIT_DIR');
if (! $dir || getenv('DB_DATABASE') !== "$dir/audit.sqlite" || getenv('DB_CONNECTION') !== 'sqlite') {
    exit(2);
}
require "$root/vendor/autoload.php";
$app = require "$root/bootstrap/app.php";
$app->make(Kernel::class)->bootstrap();
if (realpath(DB::connection()->getDatabaseName()) !== realpath("$dir/audit.sqlite") || ! $app->environment('testing')) {
    exit(3);
}
if (Artisan::call('db:seed', ['--class' => CmmsRolesAndPermissionsSeeder::class, '--no-interaction' => true]) !== 0) {
    exit(4);
}
$factory = Factory::firstOrCreate(['slug' => 'tile'], ['name' => 'CMMS Audit Ceramic Plant']);
Factory::firstOrCreate(['slug' => 'audit-other'], ['name' => 'CMMS Audit Second Plant']);
$admin = Role::findOrCreate('super_admin', 'web');
$planner = Role::findOrCreate('maintenance_planner', 'web');
$secrets = [];
foreach (['audit_admin' => $admin, 'audit_planner' => $planner] as $username => $role) {
    $secrets[$username] = bin2hex(random_bytes(24));
    $user = User::create(['name' => $username, 'username' => $username, 'email' => "$username@example.test", 'password' => $secrets[$username]]);
    if ($role->name === 'super_admin') {
        $user->assignRole($role);
    } else {
        $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id]);
    }
}
$assets = ['Hydraulic Press', 'Roller Kiln', 'Spray Dryer', 'Ball Mill', 'Glazing Line', 'Polishing Line', 'Compressor', 'Industrial Pump', 'Industrial Fan'];
foreach ($assets as $i => $name) {
    Equipment::factory()->create(['factory_id' => $factory->id, 'code' => 'AUD-'.($i + 1), 'name' => "AUD $name"]);
}
file_put_contents("$dir/browser-auth.json", json_en