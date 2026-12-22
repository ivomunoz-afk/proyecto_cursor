<script setup>
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import {
    dialogoConfirmacion,
    resolverConfirmacion,
} from '../confirmacion.js';

const dialogo = ref(null);
const cancelarBtn = ref(null);
const decidido = ref(false);

function elementosFoco() {
    if (!dialogo.value) {
        return [];
    }

    return [
        ...dialogo.value.querySelectorAll(
            'button:not(:disabled), [href], input:not(:disabled), select:not(:disabled), textarea:not(:disabled), [tabindex]:not([tabindex="-1"])',
        ),
    ];
}

function cancelar() {
    if (decidido.value) {
        return;
    }

    decidido.value = true;
    resolverConfirmacion(false);
}

function confirmar() {
    if (decidido.value) {
        return;
    }

    decidido.value = true;
    resolverConfirmacion(true);
}

function alTeclado(evento) {
    if (!dialogoConfirmacion.visible) {
        return;
    }

    if (evento.key === 'Escape') {
        evento.preventDefault();
        cancelar();
        return;
    }

    if (evento.key !== 'Tab') {
        return;
    }

    const focos = elementosFoco();

    if (focos.length === 0) {
        evento.preventDefault();
        return;
    }

    const primero = focos[0];
    const ultimo = focos[focos.length - 1];

    if (evento.shiftKey && document.activeElement === primero) {
        evento.preventDefault();
        ultimo.focus();
        return;
    }

    if (!evento.shiftKey && document.activeElement === ultimo) {
        evento.preventDefault();
        primero.focus();
    }
}

watch(
    () => dialogoConfirmacion.visible,
    async (visible) => {
        if (!visible) {
            decidido.value = false;
            document.removeEventListener('keydown', alTeclado);
            return;
        }

        decidido.value = false;
        document.addEventListener('keydown', alTeclado);
        await nextTick();
        cancelarBtn.value?.focus();
    },
);

onBeforeUnmount(() => {
    document.removeEventListener('keydown', alTeclado);
});
</script>

<template>
    <div
        v-if="dialogoConfirmacion.visible"
        class="confirmacion-fondo"
        @click.self="cancelar"
    >
        <div
            ref="dialogo"
            class="confirmacion-dialogo"
            role="dialog"
            aria-modal="true"
            aria-labelledby="confirmacion-titulo"
            aria-describedby="confirmacion-mensaje"
        >
            <h2 id="confirmacion-titulo" class="unidades-subtitulo">
                {{ dialogoConfirmacion.titulo }}
            </h2>
            <p v-if="dialogoConfirmacion.accion" class="confirmacion-dato">
                Acción: {{ dialogoConfirmacion.accion }}
            </p>
            <p v-if="dialogoConfirmacion.registro" class="confirmacion-dato">
                Registro: {{ dialogoConfirmacion.registro }}
            </p>
            <p id="confirmacion-mensaje">
                {{ dialogoConfirmacion.mensaje }}
            </p>
            <div class="unidades-acciones">
                <button
                    class="unidades-primario"
                    type="button"
                    :disabled="decidido"
                    @click="confirmar"
                >
                    {{ dialogoConfirmacion.confirmarTexto }}
                </button>
                <button
                    ref="cancelarBtn"
                    type="button"
                    :disabled="decidido"
                    @click="cancelar"
                >
                    {{ dialogoConfirmacion.cancelarTexto }}
                </button>
            </div>
        </div>
    </div>
</template>
