<script setup>
import { onMounted, ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import SelectorResponsables from './SelectorResponsables.vue';
import HistorialTable from './HistorialTable.vue';
import Paginacion from './Paginacion.vue';
import {
    asignarResponsableSolicitud,
    cambiarEstadoSolicitud,
    obtenerSolicitud,
} from '../services/solicitudesApi.js';
import { listarAsignacionesSolicitud } from '../services/historialApi.js';
import { pedirConfirmacion } from '../confirmacion.js';
import { etiquetaResponsable } from '../responsables.js';
import {
    etiquetaEstado,
    etiquetaTipo,
    formatearFechaSolicitud,
} from '../solicitudes.js';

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
const asignaciones = ref([]);
const paginaHistorial = ref(1);
const porPaginaHistorial = ref(10);
const metaHistorial = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const cargando = ref(false);
const cargandoHistorial = ref(false);
const guardando = ref(false);
const error = ref('');
const errorHistorial = ref('');
const errorAsignacion = ref('');
const mensajeExito = ref('');

async function cargarHistorial() {
    cargandoHistorial.value = true;
    errorHistorial.value = '';

    const resultado = await listarAsignacionesSolicitud(props.solicitudId, {
        page: paginaHistorial.value,
        perPage: porPaginaHistorial.value,
    });
    cargandoHistorial.value = false;

    if (!resultado.ok) {
        asignaciones.value = [];
        errorHistorial.value = resultado.message;
        return;
    }

    asignaciones.value = resultado.data ?? [];
    metaHistorial.value = resultado.meta ?? metaHistorial.value;
}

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
    paginaHistorial.value = 1;
    await cargarHistorial();
}

function irAPaginaHistorial(destino) {
    paginaHistorial.value = destino;
    cargarHistorial();
}

function cambiarPorPaginaHistorial(valor) {
    porPaginaHistorial.value = valor;
    paginaHistorial.value = 1;
    cargarHistorial();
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

async function asignar(responsable) {
    if (!solicitud.value || solicitud.value.estado === 'cerrada') {
        return;
    }

    if (solicitud.value.responsable?.id === responsable.id) {
        return;
    }

    const reasignar = Boolean(solicitud.value.responsable);
    const aceptada = await pedirConfirmacion({
        titulo: reasignar ? 'Reasignar solicitud' : 'Asignar solicitud',
        accion: reasignar ? 'Reasignar' : 'Asignar',
        registro: `${solicitud.value.folio} — ${solicitud.value.titulo}`,
        mensaje: reasignar
            ? `La solicitud pasará a ${responsable.nombre}.`
            : `La solicitud quedará asignada a ${responsable.nombre}.`,
    });

    if (!aceptada) {
        return;
    }

    guardando.value = true;
    mensajeExito.value = '';
    error.value = '';
    errorAsignacion.value = '';

    const resultado = await asignarResponsableSolicitud(
        props.solicitudId,
        responsable.id,
    );
    guardando.value = false;

    if (!resultado.ok) {
        const mensajes = resultado.errors?.responsable_id;
        errorAsignacion.value = Array.isArray(mensajes)
            ? mensajes[0]
            : resultado.message;
        return;
    }

    solicitud.value = resultado.data;
    mensajeExito.value = reasignar
        ? 'Solicitud reasignada.'
        : 'Solicitud asignada.';
    paginaHistorial.value = 1;
    await cargarHistorial();
}

onMounted(cargar);
</script>

<template>
    <main class="unidades-panel solicitudes-panel">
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
                    <dt>Fecha de solicitud</dt>
                    <dd>{{ formatearFechaSolicitud(solicitud.fecha_solicitud) }}</dd>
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
                <div>
                    <dt>Responsable</dt>
                    <dd>{{ etiquetaResponsable(solicitud.responsable) }}</dd>
                </div>
            </dl>

            <SelectorResponsables
                v-if="solicitud.estado !== 'cerrada'"
                :responsable-id="solicitud.responsable?.id ?? null"
                :deshabilitado="guardando"
                :error="errorAsignacion"
                @seleccionar="asignar"
            />

            <section class="historial-detalle" aria-labelledby="historial-solicitud">
                <h2 id="historial-solicitud" class="unidades-subtitulo">
                    Historial de asignaciones
                </h2>
                <p v-if="cargandoHistorial" class="unidades-aviso" role="status">
                    Cargando historial…
                </p>
                <div
                    v-else-if="errorHistorial"
                    class="unidades-estado"
                    role="alert"
                >
                    <p class="unidades-error">{{ errorHistorial }}</p>
                    <button type="button" @click="cargarHistorial">
                        Reintentar
                    </button>
                </div>
                <p
                    v-else-if="asignaciones.length === 0"
                    class="unidades-aviso"
                >
                    No hay asignaciones.
                </p>
                <template v-else>
                    <Paginacion
                        :pagina="metaHistorial.current_page"
                        :ultima-pagina="metaHistorial.last_page"
                        :por-pagina="porPaginaHistorial"
                        :deshabilitado="guardando || cargandoHistorial"
                        id-por-pagina="por-pagina-historial-solicitud"
                        @cambiar-pagina="irAPaginaHistorial"
                        @cambiar-por-pagina="cambiarPorPaginaHistorial"
                    />
                    <HistorialTable :asignaciones="asignaciones" />
                </template>
            </section>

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
