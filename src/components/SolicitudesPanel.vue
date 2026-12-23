<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import Paginacion from './Paginacion.vue';
import SolicitudForm from './SolicitudForm.vue';
import SolicitudesTable from './SolicitudesTable.vue';
import {
    crearSolicitud,
    listarSolicitudes,
} from '../services/solicitudesApi.js';
import { listarTodosLosResponsables } from '../services/responsablesApi.js';
import { marcarCambiosPendientes, pedirConfirmacion } from '../confirmacion.js';
import { etiquetaResponsable } from '../responsables.js';
import { queryListado } from '../solicitudes.js';

const props = defineProps({
    estadoInicial: {
        type: String,
        default: 'todas',
    },
    responsableInicial: {
        type: String,
        default: 'todos',
    },
    paginaInicial: {
        type: Number,
        default: 1,
    },
    porPaginaInicial: {
        type: Number,
        default: 10,
    },
});

const solicitudes = ref([]);
const responsablesFiltro = ref([]);
const filtroEstado = ref(props.estadoInicial);
const filtroResponsable = ref(props.responsableInicial);
const pagina = ref(props.paginaInicial);
const porPagina = ref(props.porPaginaInicial);
const meta = ref({
    current_page: props.paginaInicial,
    last_page: 1,
    per_page: props.porPaginaInicial,
    total: 0,
});
const cargando = ref(false);
const guardando = ref(false);
const errorListado = ref('');
const errorOperacion = ref('');
const mensajeExito = ref('');
const erroresCampo = ref({});
const formularioVisible = ref(false);
const formularioClave = ref(0);
const formulario = ref(null);
const reintento = ref(null);

const listadoDeshabilitado = computed(() => cargando.value || guardando.value);

const consulta = computed(() =>
    queryListado({
        estado: filtroEstado.value,
        responsable: filtroResponsable.value,
        page: pagina.value,
        perPage: porPagina.value,
    }),
);

const mensajeVacio = computed(() =>
    filtroEstado.value === 'todas' && filtroResponsable.value === 'todos'
        ? 'No hay solicitudes.'
        : 'No hay coincidencias.',
);

function sincronizarUrl() {
    router.get(
        `/solicitudes?${consulta.value}`,
        {},
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
}

async function cargarListado() {
    cargando.value = true;
    errorListado.value = '';

    const resultado = await listarSolicitudes({
        estado: filtroEstado.value,
        responsable: filtroResponsable.value,
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (resultado.ok) {
        solicitudes.value = resultado.data ?? [];
        meta.value = resultado.meta ?? meta.value;
        return;
    }

    solicitudes.value = [];
    errorListado.value = resultado.message;
}

function cambiarFiltro() {
    pagina.value = 1;
    mensajeExito.value = '';
    sincronizarUrl();
    cargarListado();
}

function cambiarPorPagina(nuevoPorPagina) {
    porPagina.value = nuevoPorPagina;
    pagina.value = 1;
    sincronizarUrl();
    cargarListado();
}

function irAPagina(destino) {
    if (
        destino < 1 ||
        destino > meta.value.last_page ||
        destino === pagina.value
    ) {
        return;
    }

    pagina.value = destino;
    sincronizarUrl();
    cargarListado();
}

function hayCambiosSinGuardar() {
    return formularioVisible.value && Boolean(formulario.value?.tieneCambios);
}

async function confirmarDescarte() {
    if (!hayCambiosSinGuardar()) {
        return true;
    }

    return pedirConfirmacion({
        titulo: 'Descartar cambios',
        accion: 'Descartar cambios',
        registro: 'Nueva solicitud',
        mensaje: 'Hay cambios sin guardar. Si continúas, se perderán.',
    });
}

function cerrarFormulario() {
    formularioVisible.value = false;
    erroresCampo.value = {};
    errorOperacion.value = '';
    reintento.value = null;
    formularioClave.value += 1;
}

async function abrirCreacion() {
    if (!(await confirmarDescarte())) {
        return;
    }

    mensajeExito.value = '';
    cerrarFormulario();
    formularioVisible.value = true;
}

async function cancelar() {
    if (!(await confirmarDescarte())) {
        return;
    }

    cerrarFormulario();
}

async function guardar(valores) {
    guardando.value = true;
    erroresCampo.value = {};
    errorOperacion.value = '';
    mensajeExito.value = '';
    reintento.value = null;

    const resultado = await crearSolicitud(valores);

    if (!resultado.ok) {
        guardando.value = false;

        if (resultado.kind === 'validation') {
            erroresCampo.value = resultado.errors ?? {};
            return;
        }

        errorOperacion.value = resultado.message;
        reintento.value = () => guardar(valores);
        return;
    }

    mensajeExito.value = 'Solicitud creada.';
    cerrarFormulario();
    marcarCambiosPendientes(false);
    pagina.value = 1;
    filtroEstado.value = 'todas';
    filtroResponsable.value = 'todos';
    sincronizarUrl();
    await cargarListado();
    guardando.value = false;
}

function reintentarOperacion() {
    const accion = reintento.value;
    reintento.value = null;

    if (accion) {
        accion();
    }
}

watch(hayCambiosSinGuardar, (hayCambios) => {
    marcarCambiosPendientes(hayCambios);
});

async function cargarResponsablesFiltro() {
    const resultado = await listarTodosLosResponsables();

    if (resultado.ok) {
        responsablesFiltro.value = resultado.data ?? [];
    }
}

onMounted(() => {
    marcarCambiosPendientes(hayCambiosSinGuardar());
    cargarResponsablesFiltro();
    cargarListado();
});

onUnmounted(() => {
    marcarCambiosPendientes(false);
});
</script>

<template>
    <main class="unidades-panel solicitudes-panel">
        <header class="unidades-encabezado">
            <h1 class="unidades-titulo">Solicitudes</h1>
            <button
                class="unidades-primario"
                type="button"
                :disabled="listadoDeshabilitado"
                @click="abrirCreacion"
            >
                Nueva solicitud
            </button>
        </header>

        <SolicitudForm
            v-if="formularioVisible"
            ref="formulario"
            :key="formularioClave"
            :errores="erroresCampo"
            :guardando="guardando"
            @guardar="guardar"
            @cancelar="cancelar"
        />

        <p v-if="mensajeExito" class="unidades-exito" role="status">
            {{ mensajeExito }}
        </p>

        <p v-if="errorOperacion" class="unidades-error" role="alert">
            {{ errorOperacion }}
            <button
                v-if="reintento"
                type="button"
                :disabled="guardando"
                @click="reintentarOperacion"
            >
                Reintentar
            </button>
        </p>

        <div class="unidades-herramientas">
            <label for="filtro-estado-solicitud">
                <span class="unidades-etiqueta">Estado</span>
                <select
                    id="filtro-estado-solicitud"
                    v-model="filtroEstado"
                    :disabled="listadoDeshabilitado"
                    @change="cambiarFiltro"
                >
                    <option value="todas">Todas</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="en_proceso">En proceso</option>
                    <option value="cerrada">Cerrada</option>
                </select>
            </label>
            <label for="filtro-responsable-solicitud">
                <span class="unidades-etiqueta">Responsable</span>
                <select
                    id="filtro-responsable-solicitud"
                    v-model="filtroResponsable"
                    :disabled="listadoDeshabilitado"
                    @change="cambiarFiltro"
                >
                    <option value="todos">Todos</option>
                    <option value="sin_asignar">Sin asignar</option>
                    <option
                        v-for="responsable in responsablesFiltro"
                        :key="responsable.id"
                        :value="String(responsable.id)"
                    >
                        {{ etiquetaResponsable(responsable) }}
                    </option>
                </select>
            </label>
        </div>

        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="listadoDeshabilitado"
            id-por-pagina="por-pagina-solicitudes"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando solicitudes…
        </p>

        <div v-else-if="errorListado" class="unidades-estado" role="alert">
            <p class="unidades-error">{{ errorListado }}</p>
            <button type="button" @click="cargarListado">Reintentar</button>
        </div>

        <p v-else-if="solicitudes.length === 0" class="unidades-aviso">
            {{ mensajeVacio }}
        </p>

        <SolicitudesTable
            v-else
            :solicitudes="solicitudes"
            :consulta="consulta"
        />
    </main>
</template>
