<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Crop;
use App\Models\EngineRule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $pw = Hash::make('password'); // every demo account uses "password"

        $admin = User::create(['name' => 'Municipal Admin', 'email' => 'admin@example.com', 'password' => $pw, 'role' => 'super_admin', 'module_access' => ['farmers', 'crops', 'rules', 'logs', 'users'],
            'phone' => '+63 917 000 0001', 'community' => 'Municipal Office', 'address' => 'Municipal Agriculture Office', 'status' => 'active']);

        // name, email, phone, community, address, status, months ago, plots [name, ha, soil, previous crop]
        $farmers = [
            ['Demo Farmer', 'farmer@example.com', '+63 917 123 4567', 'Washington', 'Purok 2, Washington', 'active', 5, [['North Field', 1.5, 'Moderate', 'Corn'], ['Riverside Plot', 1.0, 'Depleted', 'Mung beans']]],
            ['Maria Santos', 'maria.santos@example.com', '+63 918 220 1180', 'Washington', 'Purok 4, Washington', 'active', 5, [['Home Farm', 2.5, 'Good', 'Sweet potato']]],
            ['Jose Dela Cruz', 'jose.delacruz@example.com', '+63 919 305 7742', 'Riverside', 'Purok 1, Riverside', 'active', 4, [['Riverbank', 1.8, 'Moderate', 'Corn']]],
            ['Elena Reyes', 'elena.reyes@example.com', '+63 920 441 9003', 'Northern Fields', 'Sitio Bagong Silang, Northern Fields', 'review', 4, [['Upper Field', 2.0, 'Depleted', 'Corn'], ['Lower Field', 1.2, 'Moderate', 'Pechay']]],
            ['Ramon Villanueva', 'ramon.v@example.com', '+63 921 118 6620', 'Washington', 'Purok 6, Washington', 'active', 3, [['East Plot', 1.4, 'Good', 'Mung beans']]],
            ['Luz Fernandez', 'luz.fernandez@example.com', '+63 922 507 3391', 'Riverside', 'Purok 3, Riverside', 'active', 3, [['Garden Plot', 0.8, 'Moderate', 'Pechay'], ['Back Field', 1.1, 'Moderate', 'Sweet potato']]],
            ['Antonio Garcia', 'antonio.garcia@example.com', '+63 923 660 2815', 'Northern Fields', 'Purok 5, Northern Fields', 'active', 2, [['Hillside', 3.0, 'Moderate', 'Corn']]],
            ['Carmela Bautista', 'carmela.b@example.com', '+63 924 392 7704', 'Riverside', 'Purok 2, Riverside', 'pending', 1, [['New Plot', 1.0, 'Moderate', 'Corn']]],
            ['Pedro Ramos', 'pedro.ramos@example.com', '+63 925 811 4468', 'Northern Fields', 'Purok 7, Northern Fields', 'pending', 0, [['Main Field', 1.6, 'Depleted', 'Corn']]],
            ['Rosa Mendoza', 'rosa.mendoza@example.com', '+63 926 274 5090', 'Washington', 'Purok 3, Washington', 'active', 2, [['Corner Lot', 0.9, 'Good', 'Pechay']]],
            ['Eduardo Cruz', 'eduardo.cruz@example.com', '+63 927 903 1157', 'Riverside', 'Purok 4, Riverside', 'suspended', 4, [['Old Field', 1.3, 'Depleted', 'Corn']]],
            ['Teresita Aquino', 'teresita.a@example.com', '+63 928 645 3322', 'Northern Fields', 'Purok 1, Northern Fields', 'active', 1, [['Valley Plot', 2.2, 'Moderate', 'Mung beans']]],
            ['Benjamin Lopez', 'benjamin.lopez@example.com', '+63 929 710 8846', 'Washington', 'Purok 5, Washington', 'review', 0, [['South Field', 1.7, 'Moderate', 'Sweet potato']]],
        ];

        foreach ($farmers as $i => [$name, $email, $phone, $community, $address, $status, $months, $plots]) {
            $farmer = User::create(['name' => $name, 'email' => $email, 'password' => $pw, 'role' => 'farmer', 'phone' => $phone,
                'community' => $community, 'address' => $address . ', Cagayan de Oro', 'status' => $status,
                'created_at' => now()->subMonths($months)->subDays($i * 2), 'last_login_at' => $status === 'active' ? now()->subDays($i) : null]);
            foreach ($plots as [$plotName, $area, $soil, $prev]) {
                $farmer->plots()->create(['name' => $plotName, 'area' => $area, 'soil' => $soil, 'previous_crop' => $prev]);
            }
        }

        $crops = [
            ['Mung beans', '🫘', 'Fabaceae', 'Legume', 'Legume', 'Legume · Nitrogen-fixing potential', 'Legume; may contribute nitrogen when properly inoculated and managed.', 'medium', 2.5, null, true, false],
            ['Corn', '🌽', 'Poaceae', 'Heavy feeder', 'Cereal / heavy feeder', 'Cereal · Review nutrients before planting', 'Nutrient-demanding cereal; base fertilizer on soil testing.', 'deep', null, null, false, true],
            ['Sweet potato', '🍠', 'Convolvulaceae', 'Root crop', 'Root crop', 'Root crop · Different plant family', 'Root crop; use healthy planting materials and suitable drainage.', 'deep', 50, null, false, false],
            ['Pechay', '🥬', 'Brassicaceae', 'Leafy crop', 'Leafy vegetable', 'Leafy vegetable · Shallow roots', 'Short-cycle leafy crop; manage water and pests carefully.', 'shallow', 0.052, null, false, false],
        ];
        foreach ($crops as [$name, $icon, $family, $role, $tag, $short, $note, $depth, $seed, $rev, $legume, $heavy]) {
            Crop::create(['name' => $name, 'icon' => $icon, 'family' => $family, 'role' => $role, 'tag' => $tag, 'short' => $short,
                'note' => $note, 'depth' => $depth, 'seed_per_ha' => $seed, 'seed_unit' => 'kg', 'data_source' => 'Not yet entered: add yield, prices and nutrient demand from local data', 'is_legume' => $legume, 'is_heavy' => $heavy]);
        }

        foreach ([
            ['family', 'Block same botanical family', "Avoid recommending a crop from the previous crop's family."],
            ['legume', 'Prioritize legumes for depleted soil', 'Prefer nitrogen-fixing legumes where suitable.'],
            ['depth', 'Alternate root depth', 'Encourage diversity in rooting patterns.'],
        ] as [$slug, $title, $desc]) {
            EngineRule::create(['slug' => $slug, 'title' => $title, 'description' => $desc, 'enabled' => true]);
        }

        foreach ([
            [$admin->id, 'admin@example.com', 'Administrator login', 'Success', now()->subHours(2)],
            [$admin->id, 'Municipal Admin', 'Crop dictionary viewed', 'Success', now()->subHours(3)],
            [null, 'Demo Farmer', 'Rotation plan generated', 'Success', now()->subDay()],
            [null, 'System', 'Soil baseline requires review: Elena Reyes', 'Review', now()->subDay()->subMinutes(27)],
            [null, 'Carmela Bautista', 'New farmer registration', 'Review', now()->subDays(2)],
            [$admin->id, 'Municipal Admin', 'Farmer approved: Teresita Aquino', 'Success', now()->subDays(3)],
        ] as [$uid, $actor, $event, $status, $when]) {
            AuditLog::create(['user_id' => $uid, 'actor' => $actor, 'event' => $event, 'status' => $status, 'created_at' => $when, 'updated_at' => $when]);
        }
    }
}
