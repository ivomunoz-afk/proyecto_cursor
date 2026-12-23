<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import Paginacion from './Paginacion.vue';
import ResponsableForm from './ResponsableForm.vue';
import ResponsablesTable from './ResponsablesTable.vue';
import {
    cambiarEstadoResponsable,
    crearResponsable,
    listarResponsables,
} from '../services/responsablesApi.js';
import {
    marcarCambiosPendientes,
    pedirConfirmacion,
} from '../confirmacion.js';
import { terminoBusqueda } from '../responsables.js';

const responsables = ref([]);
const busqueda = ref('');
const consultaAplicada = ref('');
const filtroActivo = ref('todos');
const pagina = ref(1);
const porPagina = ref(10);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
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

const listadoDeshabilitado = computed(
    () => cargando.value || guardando.value,
);

const mensajeVacio = computed(() => {
    if (
        meta.value.total === 0 &&
        consultaAplicada.value === '' &&
        filtroActivo.value === 'todos'
    ) {
        return 'No hay responsables.';
    }

    return 'No hay coincidencias.';
});

async function cargarListado() {
    cargando.value = true;
    errorListado.value = '';

    const resultado = await listarResponsables(consultaAplicada.value, {
        activo: filtroActivo.value,
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (resultado.ok) {
        responsables.value = resultado.data ?? [];
        meta.value = resultado.meta ?? meta.value;
        return true;
    }

    responsables.value = [];
    errorListado.value = resultado.message;
    return false;
}

function buscar() {
    consultaAplicada.value = terminoBusqueda(busqueda.value);
    pagina.value = 1;
    mensajeExito.value = '';
    cargarListado();
}

function cambiarFiltro() {
    pagina.value = 1;
    mensajeExito.value = '';
    cargarListado();
}

function cambiarPorPagina(nuevoPorPagina) {
    porPagina.value = nuevoPorPagina;
    pagina.value = 1;
    cargarListado();
}

function irAPagina(destino) {
    if (destino < 1 || destino > meta.value.last_page || destino === pagina.value) {
        return;
    }

    pagina.value = destino;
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
        registro: 'Nuevo responsable',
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

    const resultado = await crearResponsable(valores);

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

    mensajeExito.value = 'Responsable creado.';
    cerrarFormulario();
    marcarCambiosPendientes(false);
    pagina.value = 1;
    await cargarListado();
    guardando.value = false;
}

async function cambiarEstado(responsable, activo) {
    if (!activo) {
        const aceptada = await pedirConfirmacion({
            titulo: 'Desactivar responsable',
            accion: 'Desactivar',
            registro: responsable.nombre,
            mensaje:
                'El responsable quedará inactivo y conservará sus asignaciones.',
        });

        if (!aceptada) {
            return;
        }
    }

    guardando.value = true;
    errorOperacion.value = '';
    erroresCampo.value = {};
    mensajeExito.value = '';
    reintento.value = null;

    const resultado = await cambiarEstadoResponsable(responsable.id, activo);

    if (!resultado.ok) {
        guardando.value = false;
        errorOperacion.value = resultado.message;
        reintento.value = () => cambiarEstado(responsable, activo);
        return;
    }

    mensajeExito.value = activo
        ? 'Responsable activado.'
        : 'Responsable desactivado.';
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

onMounted(() => {
    marcarCambiosPendientes(hayCambiosSinGuardar());
    cargarListado();
});

onUnmounted(() => {
    marcarCambiosPendientes(false);
});
</script>

<template>
    <main class="unidades-panel">
        <header class="unidades-encabezado">
            <h1 class="unidades-titulo">Responsables</h1>
            <button
                class="unidades-primario"
                type="button"
                :disabled="listadoDeshabilitado"
                @click="abrirCreacion"
            >
                Nuevo responsable
            </button>
        </header>

        <ResponsableForm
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

        <form class="unidades-herramientas" @submit.prevent="buscar">
            <label for="busqueda-responsables">
                <span class="unidades-etiqueta">Buscar</span>
                <input
                    id="busqueda-responsables"
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar por nombre"
                    :disabled="listadoDeshabilitado"
                />
            </label>
            <button
                class="unidades-primario"
                type="submit"
                :disabled="listadoDeshabilitado"
            >
                Buscar
            </button>
            <label for="filtro-activo-responsable">
                <span class="unidades-etiqueta">Estado</span>
                <select
                    id="filtro-activo-responsable"
                    v-model="filtroActivo"
                    :disabled="listadoDeshabilitado"
                    @change="cambiarFiltro"
                >
                    <option value="todos">Todos</option>
                    <option value="activos">Activos</option>
                    <option value="inactivos">Inactivos</option>
                </select>
            </label>
        </form>

        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="listadoDeshabilitado"
            id-por-pagina="por-pagina-listado-responsables"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando responsables…
        </p>

        <div v-else-if="errorListado" class="unidades-estado" role="alert">
            <p class="unidades-error">{{ errorListado }}</p>
            <button type="button" @click="cargarListado">Reintentar</button>
        </div>

        <p v-else-if="responsables.length === 0" class="unidades-aviso">
            {{ mensajeVacio }}
        </p>

        <ResponsablesTable
            v-else
            :responsables="responsables"
            :deshabilitado="listadoDeshabilitado"
            @cambiar-estado="cambiarEstado"
        />
    </main>
</template>
