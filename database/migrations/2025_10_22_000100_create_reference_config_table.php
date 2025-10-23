<?php
// database/migrations/2025_10_22_000100_create_reference_config_table.php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('reference_config', function (Blueprint $t) {
            $t->unsignedBigInteger('id')->primary(); // selalu 1
            $t->json('tipe')->nullable();
            $t->json('kondisi')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
    }
    public function down(): void {
        Schema::dropIfExists('reference_config');
    }
};
