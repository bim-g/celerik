<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flow_steps', static function (Blueprint $table): void {
            $table->id();
            $table->string('text', 200);
            $table->string('shape', 20)->default('box');
            $table->string('color', 20)->nullable();
            $table->json('next');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flow_steps');
    }
};
