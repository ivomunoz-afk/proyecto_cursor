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
        Schema::create('asignaciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('solicitud_id')
                ->constrained('solicitudes')
                ->restrictOnDelete();
            $table->foreignId('responsable_id')
                ->constrained('responsables')
                ->restrictOnDelete();
            $table->foreignId('responsable_anterior_id')
                ->nullable()
                ->constrained('responsables')
                ->restrictOnDelete();
            $table->timestamp('asignado_en');
            $table->timestamps();
        });

        $ahora = now();

        $existentes = DB::table('solicitudes')
            ->whereNotNull('responsable_id')
            ->orderBy('id')
            ->get(['id', 'responsable_id']);

        foreach ($existentes as $solicitud) {
            DB::table('asignaciones')->insert([
                'solicitud_id' => $solicitud->id,
                'responsable_id' => $solicitud->responsable_id,
                'responsable_anterior_id' => null,
                'asignado_en' => $ahora,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asignaciones');
    }
};
