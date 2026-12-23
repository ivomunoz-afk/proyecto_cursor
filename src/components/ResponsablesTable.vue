<script setup>
defineProps({
    responsables: {
        type: Array,
        required: true,
    },
    deshabilitado: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['cambiar-estado']);
</script>

<template>
    <div class="unidades-lista">
        <div class="unidades-fila responsables-fila unidades-fila-encabezado">
            <div>Nombre</div>
            <div>Estado</div>
            <div>Acciones</div>
        </div>

        <div
            v-for="responsable in responsables"
            :key="responsable.id"
            class="unidades-fila responsables-fila"
        >
            <div class="unidades-celda">
                <span class="unidades-dato">Nombre</span>
                {{ responsable.nombre }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Estado</span>
                {{ responsable.activo ? 'Activo' : 'Inactivo' }}
            </div>
            <div class="unidades-celda unidades-fila-acciones">
                <span class="unidades-dato">Acciones</span>
                <button
                    type="button"
                    :disabled="deshabilitado"
                    @click="emit('cambiar-estado', responsable, !responsable.activo)"
                >
                    {{ responsable.activo ? 'Desactivar' : 'Activar' }}
                </button>
            </div>
        </div>
    </div>
</template>
