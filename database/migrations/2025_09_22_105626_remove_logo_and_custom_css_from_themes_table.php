<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
{
    Schema::table('themes', function (Blueprint $table) {
        if (Schema::hasColumn('themes', 'logo_path')) {
            $table->dropColumn('logo_path');
        }
        if (Schema::hasColumn('themes', 'custom_css')) {
            $table->dropColumn('custom_css');
        }
    });
}


    public function down(): void
    {
        Schema::table('themes', function (Blueprint $table) {
            $table->string('logo')->nullable();
            $table->text('custom_css')->nullable();
        });
    }
};

?>
