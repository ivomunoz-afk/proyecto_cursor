<script setup>
import { computed, reactive, watch } from 'vue';
import { LONGITUD_CODIGO, LONGITUD_NOMBRE } from '../unidades.js';

const props = defineProps({
    unidad: {
        type: Object,
        default: null,
    },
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
    codigo: '',
    nombre: '',
});

const iniciales = reactive({
    codigo: '',
    nombre: '',
});

function cargarValores(unidad) {
    valores.codigo = unidad?.codigo ?? '';
    valores.nombre = unidad?.nombre ?? '';
    iniciales.codigo = valores.codigo;
    iniciales.nombre = valores.nombre;
}

watch(
    () => props.unidad,
    (unidad) => {
        cargarValores(unidad);
    },
    { immediate: true },
);

const tieneCambios = computed(
    () =>
        valores.codigo !== iniciales.codigo ||
        valores.nombre !== iniciales.nombre,
);

function enviar() {
    emit('guardar', {
        codigo: valores.codigo,
        nombre: valores.nombre,
    });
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
        <h2 class="unidades-subtitulo">
            {{ unidad ? 'Editar unidad' : 'Nueva unidad' }}
        </h2>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="codigo">
                Código <span class="unidades-requerido">*</span>
            </label>
            <input
                id="codigo"
                v-model="valores.codigo"
                type="text"
                :maxlength="LONGITUD_CODIGO"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('codigo'))"
                aria-describedby="codigo-error"
                :disabled="guardando"
            />
            <p
                id="codigo-error"
                class="unidades-error"
                role="alert"
            >
                {{ mensajeCampo('codigo') }}
            </p>
        </div>

        <div class="unidades-campo">
            <label class="unidades-etiqueta" for="nombre">
                Nombre <span class="unidades-requerido">*</span>
            </label>
            <input
                id="nombre"
                v-model="valores.nombre"
                type="text"
                :maxlength="LONGITUD_NOMBRE"
                aria-required="true"
                :aria-invalid="Boolean(mensajeCampo('nombre'))"
                aria-describedby="nombre-error"
                :disabled="guardando"
            />
            <p
                id="nombre-error"
                class="unidades-error"
                role="alert"
            >
                {{ mensajeCampo('nombre') }}
            </p>
        </div>

        <div class="unidades-acciones">
            <button class="unidades-primario" type="submit" :disabled="guardando">
                {{
                    guardando
                        ? 'Guardando...'
                        : unidad
                          ? 'Guardar cambios'
                          : 'Guardar unidad'
                }}
            </button>
            <button type="button" :disabled="guardando" @click="emit('cancelar')">
                Cancelar
            </button>
        </div>
    </form>
</template>
