<script setup>
import { onMounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import AppMenu from '../components/AppMenu.vue';
import ConfirmDialog from '../components/ConfirmDialog.vue';
import { instalarProteccionNavegacion } from '../confirmacion.js';
import '../styles/unidades.css';

const menuAbierto = ref(false);

function alternarMenu() {
    menuAbierto.value = !menuAbierto.value;
}

function cerrarMenu() {
    menuAbierto.value = false;
}

onMounted(() => {
    instalarProteccionNavegacion(router);
});
</script>

<template>
    <div class="unidades-app app-layout">
        <header class="app-barra">
            <p class="app-barra-nombre">Gestión de Solicitudes</p>
            <button
                class="app-menu-boton"
                type="button"
                :aria-expanded="menuAbierto ? 'true' : 'false'"
                aria-controls="menu-aplicacion"
                @click="alternarMenu"
            >
                {{ menuAbierto ? 'Cerrar menú' : 'Menú' }}
            </button>
        </header>

        <div class="app-cuerpo">
            <AppMenu :abierto="menuAbierto" @cerrar="cerrarMenu" />
            <div class="app-contenido">
                <slot />
            </div>
        </div>

        <ConfirmDialog />
    </div>
</template>
