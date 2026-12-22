<script setup>
import { onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import {
    cambiarEstadoSolicitud,
    obtenerSolicitud,
} from '../services/solicitudesApi.js';
import { pedirConfirmacion } from '../confirmacion.js';
import { etiquetaEstado, etiquetaTipo } from '../solicitudes.js';

const props = defineProps({
    solicitudId: {
        type: String,
        required: true,
    },
    consulta: {
        type: String,
        required: true,
    },
});

const solicitud = ref(null);
const cargando = ref(false);
const guardando = ref(false);
const error = ref('');
const mensajeExito = ref('');

async function cargar() {
    cargando.value = true;
    error.value = '';

    const resultado = await obtenerSolicitud(props.solicitudId);
    cargando.value = false;

    if (!resultado.ok) {
        solicitud.value = null;
        error.value = resultado.message;
        return;
    }

    solicitud.value = resultado.data;
}

async function avanzar(estado) {
    if (estado === 'cerrada') {
        const aceptada = await pedirConfirmacion({
            titulo: 'Cerrar solicitud',
            accion: 'Cerrar',
            registro: `${solicitud.value.folio} — ${solicitud.value.titulo}`,
            mensaje: 'La solicitud quedará cerrada y solo se podrá consultar.',
        });

        if (!aceptada) {
            return;
        }
    }

    guardando.value = true;
    mensajeExito.value = '';
    error.value = '';

    const resultado = await cambiarEstadoSolicitud(props.solicitudId, estado);
    guardando.value = false;

    if (!resultado.ok) {
        error.value = resultado.message;
        return;
    }

    solicitud.value = resultado.data;
    mensajeExito.value =
        estado === 'cerrada' ? 'Solicitud cerrada.' : 'Solicitud en proceso.';
}

onMounted(cargar);
</script>

<template>
    <main class="unidades-panel">
        <p class="app-ubicacion">Solicitudes / Detalle</p>
        <h1 class="unidades-titulo">Detalle de solicitud</h1>

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando solicitud…
        </p>

        <div
            v-else-if="error && !solicitud"
            class="unidades-estado"
            role="alert"
        >
            <p class="unidades-error">{{ error }}</p>
            <button type="button" @click="cargar">Reintentar</button>
        </div>

        <section v-else-if="solicitud" class="unidades-superficie">
            <p class="unidades-exito" role="status">{{ mensajeExito }}</p>
            <p v-if="error" class="unidades-error" role="alert">{{ error }}</p>
            <dl class="solicitud-datos">
                <div>
                    <dt>Folio</dt>
                    <dd>{{ solicitud.folio }}</dd>
                </div>
                <div>
                    <dt>Título</dt>
                    <dd>{{ solicitud.titulo }}</dd>
                </div>
                <div>
                    <dt>Descripción</dt>
                    <dd>{{ solicitud.descripcion }}</dd>
                </div>
                <div>
                    <dt>Tipo</dt>
                    <dd>{{ etiquetaTipo(solicitud.tipo) }}</dd>
                </div>
                <div v-if="solicitud.tipo === 'insumos'">
                    <dt>Cantidad</dt>
                    <dd>{{ solicitud.cantidad }}</dd>
                </div>
                <div>
                    <dt>Estado</dt>
                    <dd>{{ etiquetaEstado(solicitud.estado) }}</dd>
                </div>
                <div>
                    <dt>Unidad</dt>
                    <dd>
                        {{ solicitud.unidad.codigo }} —
                        {{ solicitud.unidad.nombre }}
                    </dd>
                </div>
            </dl>

            <div class="unidades-acciones">
                <button
                    v-if="solicitud.estado === 'pendiente'"
                    class="unidades-primario"
                    type="button"
                    :disabled="guardando"
                    @click="avanzar('en_proceso')"
                >
                    Pasar a en proceso
                </button>
                <button
                    v-if="solicitud.estado === 'en_proceso'"
                    class="unidades-primario"
                    type="button"
                    :disabled="guardando"
                    @click="avanzar('cerrada')"
                >
                    Cerrar
                </button>
                <p
                    v-if="solicitud.estado === 'cerrada'"
                    class="unidades-aviso"
                    role="status"
                >
                    Esta solicitud está cerrada y solo se puede consultar.
                </p>
                <Link class="app-acceso" :href="`/solicitudes?${consulta}`">
                    Volver a Solicitudes
                </Link>
            </div>
        </section>
    </main>
</template>
