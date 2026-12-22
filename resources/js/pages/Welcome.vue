<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '../../../src/layouts/AppLayout.vue';
</script>

<template>
    <Head title="Inicio" />
    <AppLayout>
        <main class="unidades-panel">
            <h1 class="unidades-titulo">Inicio</h1>
            <p class="app-inicio-texto">
                Desde aquí puedes administrar las unidades y consultar las
                solicitudes.
            </p>
            <div class="unidades-acciones">
                <Link class="app-acceso unidades-primario" href="/unidades">
                    Administrar unidades
                </Link>
                <Link class="app-acceso" href="/solicitudes">
                    Consultar solicitudes
                </Link>
            </div>
        </main>
    </AppLayout>
</template>
