<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('permissions')->updateOrInsert(
            [
                'ability' => 'editCardHistory',
                'model' => \App\Models\Customer::class,
            ]
        );
    }

    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->where('ability', 'editCardHistory')
            ->where('model', \App\Models\Customer::class)
            ->pluck('id');

        DB::table('role_permission')->whereIn('permission_id', $permissionIds)->delete();
        DB::table('permissions')->whereIn('id', $permissionIds)->delete();
    }
};
