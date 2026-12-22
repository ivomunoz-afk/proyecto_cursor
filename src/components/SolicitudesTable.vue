<script setup>
import { Link } from '@inertiajs/vue3';
import { etiquetaEstado, etiquetaTipo } from '../solicitudes.js';

defineProps({
    solicitudes: {
        type: Array,
        required: true,
    },
    consulta: {
        type: String,
        required: true,
    },
});
</script>

<template>
    <div class="unidades-lista">
        <div class="unidades-fila solicitudes-fila unidades-fila-encabezado">
            <div>Folio</div>
            <div>Título</div>
            <div>Tipo</div>
            <div>Estado</div>
            <div>Unidad</div>
            <div>Acciones</div>
        </div>
        <div
            v-for="solicitud in solicitudes"
            :key="solicitud.id"
            class="unidades-fila solicitudes-fila"
        >
            <div class="unidades-celda">
                <span class="unidades-dato">Folio</span>
                {{ solicitud.folio }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Título</span>
                {{ solicitud.titulo }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Tipo</span>
                {{ etiquetaTipo(solicitud.tipo) }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Estado</span>
                {{ etiquetaEstado(solicitud.estado) }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Unidad</span>
                {{ solicitud.unidad.codigo }} — {{ solicitud.unidad.nombre }}
            </div>
            <div class="unidades-celda unidades-fila-acciones">
                <span class="unidades-dato">Acciones</span>
                <Link
                    class="app-acceso"
                    :href="`/solicitudes/${solicitud.id}?${consulta}`"
                >
                    Ver detalle
                </Link>
            </div>
        </div>
    </div>
</template>
