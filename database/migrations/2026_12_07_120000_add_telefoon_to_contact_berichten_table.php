<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Telefoon is nu verplicht in het contactformulier. Oude berichten hebben er geen, daarom nullable.
        Schema::table('contact_berichten', function (Blueprint $table) {
            $table->string('telefoon', 30)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('contact_berichten', function (Blueprint $table) {
            $table->dropColumn('telefoon');
        });
    }
};
