<script setup>
import { Link } from '@inertiajs/vue3';
import { etiquetaResponsable } from '../responsables.js';
import { formatearFechaSolicitud } from '../solicitudes.js';

defineProps({
    asignaciones: {
        type: Array,
        required: true,
    },
});
</script>

<template>
    <div class="unidades-lista">
        <div class="unidades-fila historial-fila unidades-fila-encabezado">
            <div>Fecha</div>
            <div>Folio</div>
            <div>Título</div>
            <div>Anterior</div>
            <div>Nuevo</div>
        </div>

        <div
            v-for="asignacion in asignaciones"
            :key="asignacion.id"
            class="unidades-fila historial-fila"
        >
            <div class="unidades-celda">
                <span class="unidades-dato">Fecha</span>
                {{ formatearFechaSolicitud(asignacion.asignado_en) }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Folio</span>
                <Link :href="`/solicitudes/${asignacion.solicitud.id}`">
                    {{ asignacion.solicitud.folio }}
                </Link>
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Título</span>
                {{ asignacion.solicitud.titulo }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Anterior</span>
                {{
                    asignacion.responsable_anterior
                        ? etiquetaResponsable(asignacion.responsable_anterior)
                        : 'Sin asignar'
                }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Nuevo</span>
                {{ etiquetaResponsable(asignacion.responsable) }}
            </div>
        </div>
    </div>
</template>
