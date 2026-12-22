<script setup>
const props = defineProps({
    pagina: {
        type: Number,
        required: true,
    },
    ultimaPagina: {
        type: Number,
        required: true,
    },
    porPagina: {
        type: Number,
        required: true,
    },
    opcionesPorPagina: {
        type: Array,
        default: () => [10, 25, 50],
    },
    deshabilitado: {
        type: Boolean,
        default: false,
    },
    idPorPagina: {
        type: String,
        default: 'por-pagina',
    },
});

const emit = defineEmits(['cambiar-pagina', 'cambiar-por-pagina']);

function irAPagina(destino) {
    if (
        props.deshabilitado ||
        destino < 1 ||
        destino > props.ultimaPagina ||
        destino === props.pagina
    ) {
        return;
    }

    emit('cambiar-pagina', destino);
}

function cambiarPorPagina(evento) {
    emit('cambiar-por-pagina', Number(evento.target.value));
}
</script>

<template>
    <nav class="unidades-paginacion" aria-label="Paginación">
        <label :for="idPorPagina">
            <span class="unidades-etiqueta">Por página</span>
            <select
                :id="idPorPagina"
                :value="porPagina"
                :disabled="deshabilitado"
                @change="cambiarPorPagina"
            >
                <option
                    v-for="opcion in opcionesPorPagina"
                    :key="opcion"
                    :value="opcion"
                >
                    {{ opcion }}
                </option>
            </select>
        </label>
        <p class="unidades-aviso">
            Página {{ pagina }} de {{ ultimaPagina }}
        </p>
        <button
            type="button"
            :disabled="deshabilitado || pagina <= 1"
            @click="irAPagina(pagina - 1)"
        >
            Anterior
        </button>
        <button
            type="button"
            :disabled="deshabilitado || pagina >= ultimaPagina"
            @click="irAPagina(pagina + 1)"
        >
            Siguiente
        </button>
    </nav>
</template>
