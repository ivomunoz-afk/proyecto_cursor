<script setup>
import { computed, onMounted, ref } from 'vue';
import Paginacion from './Paginacion.vue';
import HistorialTable from './HistorialTable.vue';
import { listarAsignaciones } from '../services/historialApi.js';
import { listarTodosLosResponsables } from '../services/responsablesApi.js';

const asignaciones = ref([]);
const responsables = ref([]);
const filtroResponsable = ref('todos');
const pagina = ref(1);
const porPagina = ref(10);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const cargando = ref(false);
const errorListado = ref('');

const listadoDeshabilitado = computed(() => cargando.value);

const mensajeVacio = computed(() => {
    if (meta.value.total === 0 && filtroResponsable.value === 'todos') {
        return 'No hay asignaciones.';
    }

    return 'No hay coincidencias.';
});

async function cargarResponsables() {
    const resultado = await listarTodosLosResponsables();

    if (resultado.ok) {
        responsables.value = resultado.data ?? [];
    }
}

async function cargarListado() {
    cargando.value = true;
    errorListado.value = '';

    const resultado = await listarAsignaciones({
        responsable: filtroResponsable.value,
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (!resultado.ok) {
        asignaciones.value = [];
        errorListado.value = resultado.message;
        return;
    }

    asignaciones.value = resultado.data ?? [];
    meta.value = resultado.meta ?? meta.value;
}

function cambiarFiltro() {
    pagina.value = 1;
    cargarListado();
}

function irAPagina(destino) {
    pagina.value = destino;
    cargarListado();
}

function cambiarPorPagina(valor) {
    porPagina.value = valor;
    pagina.value = 1;
    cargarListado();
}

onMounted(async () => {
    await cargarResponsables();
    await cargarListado();
});
</script>

<template>
    <main class="unidades-panel historial-panel">
        <header class="unidades-encabezado">
            <h1 class="unidades-titulo">Historial de asignaciones</h1>
        </header>

        <form class="unidades-herramientas" @submit.prevent="cambiarFiltro">
            <label for="filtro-responsable-historial">
                <span class="unidades-etiqueta">Responsable</span>
                <select
                    id="filtro-responsable-historial"
                    v-model="filtroResponsable"
                    :disabled="listadoDeshabilitado"
                    @change="cambiarFiltro"
                >
                    <option value="todos">Todos</option>
                    <option
                        v-for="responsable in responsables"
                        :key="responsable.id"
                        :value="String(responsable.id)"
                    >
                        {{
                            responsable.activo
                                ? responsable.nombre
                                : `${responsable.nombre} (inactivo)`
                        }}
                    </option>
                </select>
            </label>
        </form>

        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="listadoDeshabilitado"
            id-por-pagina="por-pagina-listado-historial"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />

        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando historial…
        </p>

        <div v-else-if="errorListado" class="unidades-estado" role="alert">
            <p class="unidades-error">{{ errorListado }}</p>
            <button type="button" @click="cargarListado">Reintentar</button>
        </div>

        <p v-else-if="asignaciones.length === 0" class="unidades-aviso">
            {{ mensajeVacio }}
        </p>

        <HistorialTable v-else :asignaciones="asignaciones" />
    </main>
</template>
