<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import Paginacion from './Paginacion.vue';
import UnidadForm from './UnidadForm.vue';
import UnidadesTable from './UnidadesTable.vue';
import {
    actualizarUnidad,
    cambiarEstadoUnidad,
    crearUnidad,
    listarUnidades,
} from '../services/unidadesApi.js';
import {
    marcarCambiosPendientes,
    pedirConfirmacion,
} from '../confirmacion.js';
import { terminoBusqueda } from '../unidades.js';

const unidades = ref([]);
const busqueda = ref('');
const consultaAplicada = ref('');
const filtroEstado = ref('todas');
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
const unidadSeleccionada = ref(null);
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
        filtroEstado.value === 'todas'
    ) {
        return 'No hay unidades.';
    }

    return 'No hay coincidencias.';
});

async function cargarListado() {
    cargando.value = true;
    errorListado.value = '';

    const resultado = await listarUnidades(consultaAplicada.value, {
        estado: filtroEstado.value,
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (resultado.ok) {
        unidades.value = resultado.data ?? [];
        meta.value = resultado.meta ?? meta.value;
        return true;
    }

    unidades.value = [];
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

function registroFormulario() {
    if (unidadSeleccionada.value) {
        return `${unidadSeleccionada.value.codigo} — ${unidadSeleccionada.value.nombre}`;
    }

    return 'Nueva unidad';
}

async function confirmarDescarte() {
    if (!hayCambiosSinGuardar()) {
        return true;
    }

    return pedirConfirmacion({
        titulo: 'Descartar cambios',
        accion: 'Descartar cambios',
        registro: registroFormulario(),
        mensaje: 'Hay cambios sin guardar. Si continúas, se perderán.',
    });
}

function cerrarFormulario() {
    formularioVisible.value = false;
    unidadSeleccionada.value = null;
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

async function seleccionar(unidad) {
    if (
        formularioVisible.value &&
        unidadSeleccionada.value?.id !== unidad.id &&
        !(await confirmarDescarte())
    ) {
        return;
    }

    mensajeExito.value = '';
    unidadSeleccionada.value = unidad;
    erroresCampo.value = {};
    errorOperacion.value = '';
    reintento.value = null;
    formularioVisible.value = true;
    formularioClave.value += 1;
}

async function cancelarEdicion() {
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

    const editando = unidadSeleccionada.value;
    const resultado = editando
        ? await actualizarUnidad(editando.id, valores)
        : await crearUnidad(valores);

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

    mensajeExito.value = editando ? 'Cambios guardados.' : 'Unidad creada.';
    cerrarFormulario();
    await cargarListado();
    guardando.value = false;
}

async function cambiarEstado(unidad, activa) {
    if (!activa) {
        const aceptada = await pedirConfirmacion({
            titulo: 'Desactivar unidad',
            accion: 'Desactivar',
            registro: `${unidad.codigo} — ${unidad.nombre}`,
            mensaje: 'La unidad quedará inactiva y seguirá en el listado.',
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

    const resultado = await cambiarEstadoUnidad(unidad.id, activa);

    if (!resultado.ok) {
        guardando.value = false;
        errorOperacion.value = resultado.message;
        reintento.value = () => cambiarEstado(unidad, activa);
        return;
    }

    mensajeExito.value = activa ? 'Unidad activada.' : 'Unidad desactivada.';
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
            <h1 class="unidades-titulo">Unidades administrativas</h1>
            <button
                class="unidades-primario"
                type="button"
                :disabled="listadoDeshabilitado"
                @click="abrirCreacion"
            >
                Nueva unidad
            </button>
        </header>

        <UnidadForm
            v-if="formularioVisible"
            ref="formulario"
            :key="formularioClave"
            :unidad="unidadSeleccionada"
            :errores="erroresCampo"
            :guardando="guardando"
            @guardar="guardar"
            @cancelar="cancelarEdicion"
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
            <label for="busqueda">
                <span class="unidades-etiqueta">Buscar</span>
                <input
                    id="busqueda"
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar por código o nombre"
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
            <label for="filtro-estado">
                <span class="unidades-etiqueta">Estado</span>
                <select
                    id="filtro-estado"
                    v-model="filtroEstado"
                    :disabled="listadoDeshabilitado"
                    @change="cambiarFiltro"
                >
                    <option value="todas">Todas</option>
                    <option value="activas">Activas</option>
                    <option value="inactivas">Inactivas</option>
                </select>
            </label>
        </form>

        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="listadoDeshabilitado"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando unidades…
        </p>

        <div v-else-if="errorListado" class="unidades-estado" role="alert">
            <p class="unidades-error">{{ errorListado }}</p>
            <button type="button" @click="cargarListado">Reintentar</button>
        </div>

        <p
            v-else-if="unidades.length === 0"
            class="unidades-aviso"
        >
            {{ mensajeVacio }}
        </p>

        <UnidadesTable
            v-else
            :unidades="unidades"
            :deshabilitado="listadoDeshabilitado"
            @editar="seleccionar"
            @cambiar-estado="cambiarEstado"
        />
    </main>
</template>
