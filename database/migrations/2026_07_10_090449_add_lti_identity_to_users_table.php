<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('lti_registration_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->string('lti_user_identifier')->nullable()->after('lti_registration_id');

            $table->unique(['lti_registration_id', 'lti_user_identifier'], 'users_lti_identity_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            //
        });
    }
};
