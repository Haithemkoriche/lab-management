<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->text('description')->nullable();
            $table->string('unit')->nullable();       // e.g. g/dL, mg/L, UI/L
            $table->string('normal_range')->nullable(); // e.g. "4.0-11.0"
            $table->decimal('price', 10, 2)->default(0);
            $table->string('category')->nullable();   // Hematology, Biochemistry, etc.
            $table->string('tube_color')->nullable();  // Sample tube type
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
