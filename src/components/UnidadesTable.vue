<script setup>
defineProps({
    unidades: {
        type: Array,
        required: true,
    },
    deshabilitado: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['editar', 'cambiar-estado']);
</script>

<template>
    <div class="unidades-lista">
        <div class="unidades-fila unidades-fila-encabezado">
            <div>Código</div>
            <div>Nombre</div>
            <div>Estado</div>
            <div>Acciones</div>
        </div>

        <div
            v-for="unidad in unidades"
            :key="unidad.id"
            class="unidades-fila"
        >
            <div class="unidades-celda">
                <span class="unidades-dato">Código</span>
                {{ unidad.codigo }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Nombre</span>
                {{ unidad.nombre }}
            </div>
            <div class="unidades-celda">
                <span class="unidades-dato">Estado</span>
                {{ unidad.activa ? 'Activa' : 'Inactiva' }}
            </div>
            <div class="unidades-celda unidades-fila-acciones">
                <span class="unidades-dato">Acciones</span>
                <button
                    type="button"
                    :disabled="deshabilitado"
                    @click="emit('editar', unidad)"
                >
                    Editar
                </button>
                <button
                    type="button"
                    :disabled="deshabilitado"
                    @click="emit('cambiar-estado', unidad, !unidad.activa)"
                >
                    {{ unidad.activa ? 'Desactivar' : 'Activar' }}
                </button>
            </div>
        </div>
    </div>
</template>
