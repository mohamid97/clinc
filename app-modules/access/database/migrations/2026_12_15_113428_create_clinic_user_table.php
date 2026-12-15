<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clinic_user', static function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->timestamps();

            $table->unsignedBigInteger('clinic_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status', 20)->default('active');
            $table->timestamp('joined_at')->nullable();

            $table->unique(['clinic_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clinic_user');
    }
};
