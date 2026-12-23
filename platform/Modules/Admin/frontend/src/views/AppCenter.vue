<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { api, errorText } from "../api";
import Icon from "../components/Icon.vue";

const route = useRoute();
const installedOnly = computed(() => route.path === "/apps/installed");
const apps = ref([]);
const visible = computed(() => apps.value.filter(app => !installedOnly.value || app.installed));
const loading = ref(false);
const busy = ref("");
const error = ref("");
const notice = ref("");

async function load() {
    if (busy.value || loading.value) return;
    loading.value = true;
    error.value = notice.value = "";
    try {
        apps.value = (await api("/apps")).data;
    } catch (e) {
        error.value = errorText(e);
    } finally {
        loading.value = false;
    }
}
watch(() => route.path, load, { immediate: true });

async function toggle(app) {
    if (app.installed && !confirm("卸载后，所有访客将无法进入此应用。确认卸载？")) return;
    busy.value = app.slug;
    error.value = notice.value = "";
    try {
        apps.value = (await api("/apps/" + app.slug, {
            method: "PUT", body: { installed: !app.installed },
        })).data;
        notice.value = app.installed ? "应用已卸载，首页入口已移除。" : "安装成功，应用已显示在项目首页。";
    } catch (e) {
        error.value = errorText(e);
    } finally {
        busy.value = "";
    }
}
</script>

<template>
    <div class="page-heading">
        <h1>{{ route.meta.title }}</h1>
        <RouterLink class="button secondary" :to="installedOnly ? '/apps/marketplace' : '/apps/installed'">
            {{ installedOnly ? '浏览应用市场' : '查看已安装应用' }}
        </RouterLink>
    </div>
    <p v-if="notice" role="status">{{ notice }} <a href="/index" target="_blank" rel="noopener">查看首页 ↗</a></p>
    <p v-if="loading">正在加载应用…</p>
    <p v-else-if="error" role="alert">{{ error }} <button class="button secondary" @click="load">重试</button></p>
    <section v-else-if="!visible.length" class="panel empty-state">
        <span class="empty-icon"><Icon name="grid" :size="34" /></span>
        <h2>{{ route.meta.emptyTitle }}</h2>
    </section>
    <section v-else class="catalog">
        <article v-for="app in visible" :key="app.slug" class="panel app-card">
            <small>{{ app.category }} · {{ app.installed ? '已安装' : '未安装' }}</small>
            <h2>{{ app.title }}</h2>
            <p>{{ app.description }}</p>
            <div>
                <a v-if="app.installed" class="button primary" :href="app.url" target="_blank" rel="noopener">打开应用 ↗</a>
                <button v-if="!app.installed || installedOnly" class="button" :class="app.installed ? 'secondary' : 'primary'" :disabled="!!busy" @click="toggle(app)">
                    {{ busy === app.slug ? '处理中…' : app.installed ? '卸载' : '安装' }}
                </button>
            </div>
        </article>
    </section>
</template>

<style scoped>
.catalog { display:grid; grid-template-columns:repeat(auto-fill,minmax(min(100%,340px),1fr)); gap:16px }
.app-card { padding:22px; margin:0 }
.app-card h2 { margin:12px 0 6px; font-size:19px }
.app-card p { color:#667085; line-height:1.7; margin:0 0 20px }
.app-card small { font-weight:600; color:#46645a }
.app-card div { display:flex; gap:10px }
</style>
