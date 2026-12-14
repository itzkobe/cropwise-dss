<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->json('module_access')->nullable()->after('role');
        });
        $allModules = json_encode(['farmers', 'crops', 'rules', 'logs', 'users']);

        DB::table('users')->whereIn('role', ['admin', 'super_admin'])
            ->update(['module_access' => $allModules]);

        // Bootstrap the first existing administrator as the initial super administrator.
        if (! DB::table('users')->where('role', 'super_admin')->exists()) {
            $firstAdmin = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
            if ($firstAdmin) {
                DB::table('users')->where('id', $firstAdmin)->update(['role' => 'super_admin']);
            }
        }
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('module_access');
        });
    }
};
