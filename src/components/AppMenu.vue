<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import { rutasInternas, seccionDeRuta } from '../rutas.js';

const props = defineProps({
    abierto: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(['cerrar']);

const page = usePage();

const seccionActual = computed(() => {
    const ruta = page.url.split('?')[0];

    return seccionDeRuta(ruta);
});

function esActual(seccion) {
    return seccionActual.value === seccion;
}

function alSeleccionar() {
    emit('cerrar');
}
</script>

<template>
    <nav
        id="menu-aplicacion"
        class="app-menu"
        :class="{ 'app-menu-abierto': props.abierto }"
        aria-label="Secciones"
    >
        <p class="app-menu-nombre">Gestión de Solicitudes</p>
        <ul class="app-menu-lista">
            <li v-for="opcion in rutasInternas" :key="opcion.href">
                <Link
                    :href="opcion.href"
                    class="app-menu-enlace"
                    :class="{ 'app-menu-enlace-actual': esActual(opcion.seccion) }"
                    :aria-current="esActual(opcion.seccion) ? 'page' : undefined"
                    @click="alSeleccionar"
                >
                    {{ opcion.etiqueta }}
                    <span v-if="esActual(opcion.seccion)" class="app-menu-actual">
                        Actual
                    </span>
                </Link>
            </li>
        </ul>
    </nav>
</template>
