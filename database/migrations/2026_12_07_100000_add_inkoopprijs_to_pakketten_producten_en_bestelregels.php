<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Wat Hap & Hop zelf betaalt voor een pakket of product. Leeg = nog niet ingevuld.
        Schema::table('pakketten', function (Blueprint $table) {
            $table->decimal('inkoopprijs', 8, 2)->nullable()->after('prijs');
        });

        Schema::table('producten', function (Blueprint $table) {
            $table->decimal('inkoopprijs', 8, 2)->nullable()->after('prijs');
        });

        // De inkoopprijs van het moment van bestellen, net als de verkoopprijs.
        // Wordt de inkoopprijs later gecorrigeerd, dan blijven oude bestellingen gewoon kloppen.
        Schema::table('bestelregels', function (Blueprint $table) {
            $table->decimal('inkoopprijs', 8, 2)->nullable()->after('prijs');
        });
    }

    public function down(): void
    {
        Schema::table('bestelregels', function (Blueprint $table) {
            $table->dropColumn('inkoopprijs');
        });

        Schema::table('producten', function (Blueprint $table) {
            $table->dropColumn('inkoopprijs');
        });

        Schema::table('pakketten', function (Blueprint $table) {
            $table->dropColumn('inkoopprijs');
        });
    }
};