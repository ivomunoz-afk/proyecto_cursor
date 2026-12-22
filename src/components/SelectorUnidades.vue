<script setup>
import { onMounted, ref } from 'vue';
import Paginacion from './Paginacion.vue';
import { listarUnidades } from '../services/unidadesApi.js';
import { terminoBusqueda } from '../unidades.js';

const props = defineProps({
    unidadId: {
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
const unidades = ref([]);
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

    const resultado = await listarUnidades(consultaAplicada.value, {
        estado: 'activas',
        page: pagina.value,
        perPage: porPagina.value,
    });

    cargando.value = false;

    if (!resultado.ok) {
        unidades.value = [];
        errorListado.value = resultado.message;
        return;
    }

    unidades.value = resultado.data ?? [];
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
        <span class="unidades-etiqueta">
            Unidad <span class="unidades-requerido">*</span>
        </span>
        <div class="unidades-herramientas">
            <label for="busqueda-unidad">
                <span class="unidades-etiqueta">Buscar unidad</span>
                <input
                    id="busqueda-unidad"
                    v-model="busqueda"
                    type="search"
                    placeholder="Buscar por código o nombre"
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
            Cargando unidades…
        </p>
        <p v-else-if="errorListado" class="unidades-error" role="alert">
            {{ errorListado }}
        </p>
        <p v-else-if="unidades.length === 0" class="unidades-aviso">
            No hay unidades activas.
        </p>
        <div v-else class="unidades-lista">
            <button
                v-for="unidad in unidades"
                :key="unidad.id"
                type="button"
                class="selector-unidad"
                :class="{
                    'selector-unidad-activa':
                        Number(props.unidadId) === unidad.id,
                }"
                :disabled="deshabilitado"
                @click="emit('seleccionar', unidad)"
            >
                {{ unidad.codigo }} — {{ unidad.nombre }}
            </button>
        </div>
        <Paginacion
            :pagina="meta.current_page"
            :ultima-pagina="meta.last_page"
            :por-pagina="porPagina"
            :deshabilitado="deshabilitado || cargando"
            id-por-pagina="por-pagina-unidades"
            @cambiar-pagina="irAPagina"
            @cambiar-por-pagina="cambiarPorPagina"
        />
        <p id="unidad_id-error" class="unidades-error" role="alert">
            {{ error }}
        </p>
    </div>
</template>
