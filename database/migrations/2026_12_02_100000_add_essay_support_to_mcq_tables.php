<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mcq_questions', function (Blueprint $table) {
            $table->string('type', 10)->default('pg')->after('question');
            $table->json('options')->nullable()->change();
            $table->unsignedTinyInteger('correct_index')->nullable()->change();
        });

        Schema::table('mcq_attempts', function (Blueprint $table) {
            // Final 0-100 grade; null while essay answers still wait for the teacher.
            $table->unsignedTinyInteger('grade')->nullable()->after('total');
        });

        DB::table('mcq_attempts')->where('total', '>', 0)->update(['grade' => DB::raw('ROUND(score * 100 / total)')]);
        DB::table('mcq_attempts')->where('total', 0)->update(['grade' => 0]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mcq_attempts', function (Blueprint $table) {
            $table->dropColumn('grade');
        });

        DB::table('mcq_questions')->where('type', 'esai')->delete();

        Schema::table('mcq_questions', function (Blueprint $table) {
            $table->dropColumn('type');
            $table->json('options')->nullable(false)->change();
            $table->unsignedTinyInteger('correct_index')->nullable(false)->change();
        });
    }
};
