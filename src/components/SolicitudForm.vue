<script setup>
import { computed, reactive, ref } from 'vue';
import SelectorUnidades from './SelectorUnidades.vue';
import { LONGITUD_DESCRIPCION, LONGITUD_TITULO } from '../solicitudes.js';

const props = defineProps({
    errores: {
        type: Object,
        default: () => ({}),
    },
    guardando: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['guardar', 'cancelar']);

const valores = reactive({
    unidad_id: null,
    tipo: 'mantenimiento',
    titulo: '',
    descripcion: '',
    cantidad: '',
});

const unidadElegida = ref(null);

const tieneCambios = computed(
    () =>
        valores.unidad_id !== null ||
        valores.tipo !== 'mantenimiento' ||
        valores.titulo !== '' ||
        valores.descripcion !== '' ||
        valores.cantidad !== '',
);

function seleccionarUnidad(unidad) {
    unidadElegida.value = unidad;
    valores.unidad_id = unidad.id;
}

function enviar() {
    const payload = {
        unidad_id: valores.unidad_id,
        tipo: valores.tipo,
        titulo: valores.titulo,
        descripcion: valores.descripcion,
    };

    if (valores.tipo === 'insumos') {
        payload.cantidad =
            valores.cantidad === '' ? null : Number(valores.cantidad);
    }

    emit('guardar', payload);
}

function mensajeCampo(campo) {
    const mensajes = props.errores?.[campo];

    if (!Array.isArray(mensajes) || mensajes.length === 0) {
        return '';
    }

    return mensajes[0];
}

defineExpose({ tieneCambios });
</script>

<template>
    <form class="unidades-formulario" @submit.prevent="enviar">
        <h2 class="unidades-subtitulo">Nueva solicitud</h2>

        <SelectorUnidades
            :unidad-id="valores.unidad_id"
            :deshabilitado="guardando"
            :error="mensajeCampo('unidad_id')"
            @seleccionar="seleccionarUnidad"
        />
        <p v-if="unidadElegida" class="unidades-aviso">
            Unidad elegida: {{ unidadElegida.codigo }} —
            {{ unidadElegida.nombre }}
        </p>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="tipo">
                Tipo <span class="unidades-requerido">*</span>
            </label>
            <select
                id="tipo"
                v-model="valores.tipo"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('tipo'))"
                aria-describedby="tipo-error"
                :disabled="guardando"
            >
                <option value="mantenimiento">Mantenimiento</option>
                <option value="insumos">Insumos</option>
            </select>
            <p id="tipo-error" class="unidades-error" role="alert">
                {{ mensajeCampo('tipo') }}
            </p>
        </div>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="titulo">
                Título <span class="unidades-requerido">*</span>
            </label>
            <input
                id="titulo"
                v-model="valores.titulo"
                type="text"
                :maxlength="LONGITUD_TITULO"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('titulo'))"
                aria-describedby="titulo-error"
                :disabled="guardando"
            />
            <p id="titulo-error" class="unidades-error" role="alert">
                {{ mensajeCampo('titulo') }}
            </p>
        </div>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="descripcion">
                Descripción <span class="unidades-requerido">*</span>
            </label>
            <textarea
                id="descripcion"
                v-model="valores.descripcion"
                :maxlength="LONGITUD_DESCRIPCION"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('descripcion'))"
                aria-describedby="descripcion-error"
                :disabled="guardando"
            />
            <p id="descripcion-error" class="unidades-error" role="alert">
                {{ mensajeCampo('descripcion') }}
            </p>
        </div>

        <div v-if="valores.tipo === 'insumos'" class="unidades-campo">
            <label class="unidades-etiqueta" for="cantidad">
                Cantidad <span class="unidades-requerido">*</span>
            </label>
            <input
                id="cantidad"
                v-model="valores.cantidad"
                type="number"
                min="1"
                step="1"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('cantidad'))"
                aria-describedby="cantidad-error"
                :disabled="guardando"
            />
            <p id="cantidad-error" class="unidades-error" role="alert">
                {{ mensajeCampo('cantidad') }}
            </p>
        </div>

        <div class="unidades-acciones">
            <button
                class="unidades-primario"
                type="submit"
                :disabled="guardando"
            >
                {{ guardando ? 'Guardando...' : 'Guardar solicitud' }}
            </button>
            <button
                type="button"
                :disabled="guardando"
                @click="emit('cancelar')"
            >
                Cancelar
            </button>
        </div>
    </form>
</template>
