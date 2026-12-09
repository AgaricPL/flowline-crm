<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('website')->nullable()->after('tax_id');
            $table->string('address_line')->nullable()->after('website');
            $table->string('postal_code', 20)->nullable()->after('address_line');
            $table->string('city')->nullable()->after('postal_code');
            $table->string('country')->nullable()->after('city');
        });

        Schema::table('customer_contacts', function (Blueprint $table) {
            $table->string('name')->nullable()->after('customer_id');
        });

        DB::table('customers')
            ->where('type', 'individual')
            ->whereNull('first_name')
            // eachById pages by id, so rows that leave the whereNull filter
            // while they are updated do not shift the next page (each() uses OFFSET).
            ->eachById(function (object $customer): void {
                $parts = preg_split('/\s+/', trim((string) $customer->name), 2);

                DB::table('customers')->where('id', $customer->id)->update([
                    'first_name' => filled($parts[0] ?? null) ? $parts[0] : null,
                    'last_name' => filled($parts[1] ?? null) ? $parts[1] : null,
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('customer_contacts', function (Blueprint $table) {
            $table->dropColumn('name');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn(['first_name', 'last_name', 'website', 'address_line', 'postal_code', 'city', 'country']);
        });
    }
};
