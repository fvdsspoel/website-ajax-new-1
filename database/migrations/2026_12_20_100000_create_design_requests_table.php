<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** (20 December 2026) The design tool: each design a visitor makes, sent to his e-mail; opening its link verifies the address. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('design_requests', function (Blueprint $table) {
            $table->id();
            $table->string('token', 48)->unique();
            $table->string('room', 20);
            $table->string('style', 20)->nullable();
            $table->string('colour', 40)->nullable();
            $table->string('name', 150)->nullable();
            $table->string('email', 150);
            $table->string('mobile', 40)->nullable();
            $table->string('locale', 5)->nullable();
            $table->unsignedBigInteger('crm_inquiry_id')->nullable();
            $table->timestamp('emailed_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('design_requests');
    }
};
