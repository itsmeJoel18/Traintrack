<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table('users')->where('status', 'Active')->update(['status' => '1']);
        DB::table('users')->where('status', 'Inactive')->update(['status' => '0']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->where('status', '1')->update(['status' => 'Active']);
        DB::table('users')->where('status', '0')->update(['status' => 'Inactive']);
    }
};
