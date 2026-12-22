<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const article = ref(null);

onMounted(() => {
    window.Echo?.channel('articles').listen('NewArticleEvent', (event) => {
        article.value = event.article;
    });
});

onUnmounted(() => window.Echo?.leaveChannel('articles'));
</script>

<template>
    <div aria-live="polite" aria-atomic="true">
        <aside v-if="article" class="article-notice" role="status" @keydown.esc="article = null">
            <button type="button" aria-label="Закрыть уведомление" @click="article = null">×</button>
            <strong>Добавлена новая статья</strong>
            <a :href="'/articles/' + article.id">{{ article.name }}</a>
        </aside>
    </div>
</template>
