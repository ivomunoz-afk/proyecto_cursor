<script setup>
import { onMounted, ref } from 'vue';
import Paginacion from './Paginacion.vue';
import { listarResponsables } from '../services/responsablesApi.js';
import { terminoBusqueda } from '../responsables.js';

const props = defineProps({
    responsableId: {
        type: [Number, String],
        default: null,
    },
    deshabilitado: {
        type: Boolean,
        default: false,
    },
    error: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['seleccionar']);

const busqueda = ref('');
const consultaAplicada = ref('');
const pagina = ref(1);
const porPagina = ref(10);
const responsables = ref([]);
const meta = ref({
    current_page: 1,
    last_page: 1,
    per_page: 10,
    total: 0,
});
const cargando = ref(false);
const errorListado = ref('');

async function cargar() {
    cargando.value = true;
    errorListado.value = '';

    const resultado = await listarResponsables(consultaAplicada.value, {
        activo: 'activos',
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (!resultado.ok) {
        responsables.value = [];
        errorListado.value = resultado.message;
        return;
    }

    responsables.value = resultado.data ?? [];
    meta.value = resultado.meta ?? meta.value;
}

function buscar() {
    consultaAplicada.value = terminoBusqueda(busqueda.value);
    pagina.value = 1;
    cargar();
}

function cambiarPorPagina(nuevoPorPagina) {
    porPagina.value = nuevoPorPagina;
    pagina.value = 1;
    cargar();
}

function irAPagina(destino) {
    pagina.value = destino;
    cargar();
}

onMounted(() => {
    cargar();
});
</script>

<template>
    <div class="unidades-campo">
        <span class="unidades-etiqueta">Asignar responsable</span>
        <div class="unidades-herramientas">
            <label for="busqueda-responsable">
                <span class="unidades-etiqueta">Buscar responsable</span>
                <input
                    id="busqueda-responsable"
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar por nombre"
                    :disabled="deshabilitado || cargando"
                    @keydown.enter.prevent="buscar"
                />
            </label>
            <button
                class="unidades-primario"
                type="button"
                :disabled="deshabilitado || cargando"
                @click="buscar"
            >
                Buscar
            </button>
        </div>
        <p v-if="cargando" class="unidades-aviso" role="status">
            Cargando responsables…
        </p>
        <p v-else-if="errorListado" class="unidades-error" role="alert">
            {{ errorListado }}
        </p>
        <p v-else-if="responsables.length === 0" class="unidades-aviso">
            No hay responsables activos.
        </p>
        <div v-else class="unidades-lista">
            <button
                v-for="responsable in responsables"
                :key="responsable.id"
                type="button"
                class="selector-unidad"
                :class="{
                    'selector-unidad-activa':
                        Number(props.responsableId) === responsable.id,
                }"
                :disabled="deshabilitado"
                @click="emit('seleccionar', responsable)"
            >
                {{ responsable.nombre }}
            </button>
        </div>
        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="deshabilitado || cargando"
            id-por-pagina="por-pagina-responsables"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />
        <p id="responsable_id-error" class="unidades-error" role="alert">
            {{ error }}
        </p>
    </div>
</template>
