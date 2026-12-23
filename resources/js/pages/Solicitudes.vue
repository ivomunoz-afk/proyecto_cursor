<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AppLayout from '../../../src/layouts/AppLayout.vue';
import SolicitudDetalle from '../../../src/components/SolicitudDetalle.vue';
import SolicitudesPanel from '../../../src/components/SolicitudesPanel.vue';
import { consultaListado } from '../../../src/solicitudes.js';

const props = defineProps({
    solicitudId: {
        type: String,
        default: '',
    },
});

const page = usePage();
const consulta = computed(() => consultaListado(page.url.split('?')[1] ?? ''));
</script>

<template>
    <Head :title="props.solicitudId ? 'Detalle de solicitud' : 'Solicitudes'" />
    <AppLayout>
        <SolicitudDetalle
            v-if="props.solicitudId"
            :solicitud-id="props.solicitudId"
            :consulta="page.url.split('?')[1] ?? ''"
        />
        <SolicitudesPanel
            v-else
            :estado-inicial="consulta.estado"
            :responsable-inicial="consulta.responsable"
            :pagina-inicial="consulta.page"
            :por-pagina-inicial="consulta.perPage"
        />
    </AppLayout>
</template>
