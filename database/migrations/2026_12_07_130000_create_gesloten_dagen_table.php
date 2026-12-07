<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Donderdagen waarop Hap & Hop dicht is (bijvoorbeeld kerst of oud en nieuw)
        Schema::create('gesloten_dagen', function (Blueprint $table) {
            $table->id();
            $table->date('datum')->unique();
            $table->string('reden', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gesloten_dagen');
    }
};
