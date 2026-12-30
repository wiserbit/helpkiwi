<script setup>
import { onMounted, ref, watch } from 'vue';
import { detectDirection, renderSafeContent } from '../../widget/formatter';

const props = defineProps({
    content: {
        type: String,
        default: '',
    },
});

const container = ref(null);

const render = () => {
    const el = container.value;
    if (!el) return;
    while (el.firstChild) {
        el.removeChild(el.firstChild);
    }
    el.setAttribute('dir', detectDirection(props.content || ''));
    el.appendChild(renderSafeContent(props.content || '', document));
};

onMounted(render);
watch(() => props.content, render);
</script>

<template>
    <div ref="container" class="hk-markdown space-y-2 break-words leading-relaxed" />
</template>

<style scoped>
.hk-markdown :deep(p) {
    margin: 0;
}
.hk-markdown :deep(.hb-md-h) {
    margin: 0.35rem 0 0.15rem;
    font-weight: 700;
    line-height: 1.3;
}
.hk-markdown :deep(h3.hb-md-h) {
    font-size: 0.95rem;
}
.hk-markdown :deep(h4.hb-md-h) {
    font-size: 0.875rem;
}
.hk-markdown :deep(ul.hb-md-list) {
    list-style-type: disc;
    padding-inline-start: 1.25rem;
    margin: 0.25rem 0;
}
.hk-markdown :deep(ol.hb-md-list) {
    list-style-type: decimal;
    padding-inline-start: 1.25rem;
    margin: 0.25rem 0;
}
.hk-markdown :deep(.hb-md-list li) {
    margin: 0.15rem 0;
}
.hk-markdown :deep(code) {
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 0.85em;
    background: rgba(148, 163, 184, 0.2);
    padding: 0.1rem 0.3rem;
    border-radius: 0.25rem;
}
.hk-markdown :deep(pre) {
    margin: 0.35rem 0;
    padding: 0.65rem 0.75rem;
    border-radius: 0.5rem;
    background: rgba(15, 23, 42, 0.9);
    color: #e2e8f0;
    overflow-x: auto;
}
.hk-markdown :deep(pre code) {
    background: transparent;
    padding: 0;
    font-size: 0.8em;
}
.hk-markdown :deep(a) {
    text-decoration: underline;
    text-underline-offset: 2px;
}
</style>
