<script setup>
import { computed, ref, watch } from "vue";
import { useRoute } from "vue-router";
import { api, errorText } from "../api";
import { navigation } from "../navigation";
import Icon from "../components/Icon.vue";

const route = useRoute();
const installedOnly = computed(() => route.path === "/apps/installed");
const apps = ref([]);
const search = ref("");
const category = ref("");
const privateOnly = ref(false);
const compact = ref(false);
const sort = ref("hot");
const selected = ref(null);
const details = ref(null);

function showDetails(app) {
    selected.value = app;
    details.value.showModal();
}
const loading = ref(false);
const busy = ref(false);
const error = ref("");
const notice = ref("");
const scope = computed(() => apps.value.filter(app =>
    (!installedOnly.value || app.installed) && (!privateOnly.value || app.private)
));
const categories = computed(() => [...new Set(scope.value.map(app => app.category).filter(Boolean))]);
const visible = computed(() => {
    const matches = scope.value.filter(app =>
        (!category.value || app.category === category.value) &&
        app.title.toLowerCase().includes(search.value.trim().toLowerCase())
    );
    if (installedOnly.value) return matches;
    return matches.sort((a, b) => {
        if (sort.value === "hot") {
            const rank = (a.hot_rank ?? Infinity) - (b.hot_rank ?? Infinity);
            if (rank) return rank;
        }
        if (sort.value === "available" && a.installed !== b.installed)
            return Number(a.installed) - Number(b.installed);
        return a.title.localeCompare(b.title, "zh-CN");
    });
});

function resetFilters() {
    search.value = category.value = "";
    privateOnly.value = false;
}

function update(data) {
    apps.value = data;
    navigation.shortcuts = data.filter(app => app.installed && app.enabled && app.in_navigation);
    if (!categories.value.includes(category.value)) category.value = "";
}

async function load() {
    resetFilters();
    details.value?.close();
    if (busy.value || loading.value) return;
    loading.value = true;
    error.value = notice.value = "";
    try {
        update((await api("/apps")).data);
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        loading.value = false;
    }
}
watch(() => route.path, load, { immediate: true });

async function change(app, body, message) {
    if (busy.value) return;
    if (body.installed === false && !confirm("确认卸载「" + app.title + "」？首页和导航入口会同时移除，应用数据将保留。")) return;
    busy.value = true;
    error.value = notice.value = "";
    try {
        update((await api("/apps/" + app.slug, {
            method: "installed" in body ? "PUT" : "PATCH", body,
        })).data);
        notice.value = message;
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="center">
        <div class="heading">
            <h1>应用中心</h1>
            <button class="orange" :aria-pressed="privateOnly" @click="privateOnly = !privateOnly; category = ''">
                {{ privateOnly ? "返回全部应用" : "私有应用" }}
            </button>
        </div>
        <section class="surface">
            <nav aria-label="应用视图">
                <RouterLink to="/apps/installed">已安装应用</RouterLink>
                <RouterLink to="/apps/marketplace">应用市场</RouterLink>
            </nav>
            <div class="filters">
                <label>
                    <Icon name="search" :size="19" />
                    <input v-model="search" type="search" aria-label="搜索应用" placeholder="输入应用名称进行搜索" />
                </label>
                <select v-model="category" aria-label="应用分类">
                    <option value="">{{ privateOnly ? '私有应用' : '全部应用' }} ({{ scope.length }})</option>
                    <option v-for="name in categories" :key="name" :value="name">{{ name }} ({{ scope.filter(app => app.category === name).length }})</option>
                </select>
                <select v-if="!installedOnly" v-model="sort" class="sort" aria-label="应用排序">
                    <option value="hot">热门应用</option>
                    <option value="name">按名称</option>
                    <option value="available">未安装优先</option>
                </select>
                <button class="display" :aria-label="compact ? '切换卡片视图' : '切换列表视图'" @click="compact = !compact">
                    <Icon v-if="compact" name="grid" :size="17" />
                    <svg v-else width="18" height="18" viewBox="0 0 20 20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round">
                        <path d="M3 5h.2M3 10h.2M3 15h.2M7 5h10M7 10h10M7 15h10"/>
                    </svg>
                </button>
            </div>
            <p v-if="notice" role="status">{{ notice }}</p>
            <p v-if="error" role="alert">{{ error }} <button @click="load">重新加载</button></p>
            <p v-if="loading" class="empty-state">正在加载应用…</p>
            <div v-else-if="!visible.length && !error" class="empty-state">
                <Icon name="grid" :size="32" />
                <h2>{{ search || category ? '未找到匹配的应用' : privateOnly ? '暂无私有应用' : route.meta.emptyTitle }}</h2>
                <button v-if="search || category || privateOnly" @click="resetFilters">显示全部</button>
                <RouterLink v-else-if="installedOnly" to="/apps/marketplace">浏览应用市场</RouterLink>
            </div>
            <div v-if="!installedOnly" class="catalog market" :class="{ compact }">
                <article v-for="app in visible" :key="app.slug" :aria-label="app.title">
                    <button class="market-card" :aria-label="app.title + '详情'" @click="showDetails(app)">
                        <img :src="app.logo || '/images/apps/default.svg'" alt="" width="68" height="68" />
                        <span class="market-info">
                            <span class="market-title">
                                <span>{{ app.title }}</span>
                                <span v-if="app.installed" class="badge">已安装</span>
                            </span>
                            <span class="description">{{ app.description }}</span>
                        </span>
                    </button>
                </article>
            </div>
            <div v-else class="catalog" :class="{ compact }">
                <article v-for="app in visible" :key="app.slug" :aria-label="app.title">
                    <div class="state">
                        <span v-if="app.pinned">已置顶</span>
                        <button role="switch" class="switch" :aria-checked="app.enabled !== false"
                            :aria-label="app.title + '启用状态'" :disabled="busy"
                            @click="change(app, { enabled: app.enabled === false }, app.enabled === false ? '应用已启用' : '应用已停用，数据已保留')" />
                    </div>
                    <div class="summary">
                        <img :src="app.logo || '/images/apps/default.svg'" width="68" height="68" alt="" />
                        <div>
                            <h2>{{ app.title }}</h2>
                            <p>{{ app.description }}</p>
                        </div>
                    </div>
                    <div class="links">
                        <template v-if="app.enabled !== false">
                            <RouterLink v-if="app.manage" :to="app.manage">管理新闻</RouterLink>
                            <a :href="app.url" target="_blank" rel="noopener">打开应用 ↗</a>
                        </template>
                        <span v-else>已停用</span>
                    </div>
                    <div class="controls">
                        <button :disabled="busy || (app.enabled === false && !app.in_navigation)"
                            @click="change(app, { in_navigation: !app.in_navigation }, app.in_navigation ? '已取消固定' : '已固定到导航栏')">
                            {{ app.in_navigation ? '取消固定' : '固定到导航栏' }}
                        </button>
                        <button :disabled="busy" @click="change(app, { pinned: !app.pinned }, app.pinned ? '已取消置顶' : '应用已置顶')">
                            {{ app.pinned ? '取消置顶' : '置顶' }}
                        </button>
                        <button class="remove" title="卸载应用" :disabled="busy" @click="change(app, { installed: false }, '应用已卸载')">删除</button>
                    </div>
                </article>
            </div>
            <dialog ref="details" aria-labelledby="app-title" @click.self="details.close()">
                <div v-if="selected" class="detail">
                    <button class="close" aria-label="关闭" @click="details.close()"><Icon name="close" /></button>
                    <img :src="selected.logo || '/images/apps/default.svg'" alt="" width="68" height="68" />
                    <h2 id="app-title">{{ selected.title }}</h2>
                    <p>{{ selected.description }}</p>
                    <button v-if="!selected.installed" class="orange" :disabled="busy"
                        @click="details.close(); change(selected, { installed: true }, '安装成功')">安装</button>
                    <RouterLink v-else-if="selected.enabled === false" class="orange" to="/apps/installed">前往已安装应用启用</RouterLink>
                    <RouterLink v-else-if="selected.manage" class="orange" :to="selected.manage">管理应用</RouterLink>
                    <a v-else class="orange" :href="selected.url" target="_blank" rel="noopener">打开应用 ↗</a>
                </div>
            </dialog>
        </section>
    </div>
</template>

<style scoped>
.center { --orange:#ff862f; color:#555; container-type:inline-size }
.heading,.filters,nav,.summary,.state,.links,.controls { display:flex; align-items:center }
.heading { justify-content:space-between; margin-bottom:12px }
h1 { font-size:22px; color:#252525 }
button { color:inherit; border:0; background:none; padding:0 }
button:disabled { cursor:default }
.orange { color:white; background:var(--orange); border-radius:4px; padding:9px 17px; line-height:22px; font-size:16px }
.orange:hover { background:#eb721b }
.surface { background:white; border-radius:9px; min-height:440px; padding-bottom:24px }
nav { gap:32px }
nav a { padding:15px 17px 11px; font-size:16px; font-weight:600; border-bottom:3px solid transparent }
nav a.router-link-active { color:var(--orange); border-color:currentColor }
.filters { padding:23px 9px 16px; gap:11px; flex-wrap:wrap }
.filters label,select,.display { height:34px; border:1px solid #d7d7d7; border-radius:4px; background:white; display:flex; align-items:center; color:#555 }
.filters label { flex:1; min-width:120px; padding-left:11px; color:#bbb }
.filters label:focus-within,select:focus,.display:hover { border-color:var(--orange) }
.filters input { min-width:0; height:100%; padding:0 6px; background:transparent; border:0; outline:0; box-shadow:none; color:#444 }
.filters input::placeholder { color:#aaa }
select { width:auto; min-width:126px; padding:0 9px }
.display { width:36px; justify-content:center }
.catalog { padding:0 8px; display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:15px }
article { display:flex; flex-direction:column; padding:16px; border-radius:6px; box-shadow:0 2px 15px #30476a0d; border:1px solid #f5f6f9; min-width:0 }
article:hover { box-shadow:0 4px 18px #30476a16 }
.state { justify-content:flex-end; gap:12px; font-size:12px; color:#d66316; min-height:22px }

.switch { width:44px; height:22px; border-radius:16px; padding:2px; background:#c5cbd4 }
.switch:before { content:''; display:block; width:18px; height:18px; border-radius:50%; background:white; box-shadow:0 1px 4px #0002; transition:transform .15s }
.switch[aria-checked=true] { background:var(--orange) }
.switch[aria-checked=true]:before { transform:translateX(22px) }
.summary { align-items:flex-start; gap:19px; margin:3px 4px 12px; flex:1 }
.summary img { flex:none; filter:drop-shadow(0 2px 1px #0001) }
h2 { font-size:15px; line-height:1.6; margin:0 0 3px; font-weight:500 }
.summary p { line-height:1.6; font-size:13px; color:#8195af; margin:0; overflow-wrap:anywhere }
.links,.controls { gap:18px; flex-wrap:wrap; line-height:22px }
.links { font-size:13px; color:#61738b; margin:0 4px 10px }
.controls { color:#f47722; font-size:14px }
.controls button:first-child { margin-right:auto }
.remove,[role=alert] { color:#ed3936 }
.links a:hover,.controls button:hover,nav a:hover,.empty-state a,.empty-state button { color:#d86010; text-decoration:underline }
[role=status],[role=alert] { padding:0 16px 12px; font-size:13px; margin:0 }
.empty-state { gap:12px }
.compact { grid-template-columns:1fr }
.compact article { display:grid; grid-template-columns:1fr auto; gap:10px 24px }
.compact .summary { grid-area:1/1/3/2; margin:0 }
.compact .links { grid-area:3/1; margin:0 }
.compact .controls { grid-area:3/2 }
.compact img { width:48px; height:48px }
@container (max-width:910px) { .catalog:not(.compact) { grid-template-columns:repeat(2,minmax(0,1fr)) } }
@container (max-width:635px) {
    .catalog:not(.compact) { grid-template-columns:1fr }
    .filters label { flex-basis:100% }
    .filters select { flex:1 }
    .compact article { display:flex; gap:6px }
    .compact .summary { order:-1 }
    .summary { gap:12px }
    nav { gap:6px }
    nav a { padding-inline:12px }
    .controls { gap:14px }
}
select.sort { min-width:94px }
.market article { display:block; padding:0; border:0; box-shadow:0 2px 14px #30476a08 }
.market article:hover,.market article:focus-within { box-shadow:0 4px 22px #30476a1c }
.market-card { width:100%; height:100%; min-height:182px; display:flex; align-items:flex-start; gap:20px; text-align:left; padding:40px 20px 28px; border-radius:5px }
.market-card img { flex:none; filter:drop-shadow(0 2px 1px #0001) }
.market-info { min-width:0; flex:1; overflow-wrap:anywhere }
.market-title { display:flex; justify-content:space-between; align-items:flex-start; gap:6px; font-size:14px; line-height:22px; font-weight:500 }
.market-card:hover .market-title,.market-card:focus-visible .market-title { color:#334bba }
.badge { flex:none; color:#506369; background:#d1f5fc; border-radius:14px; padding:0 12px; font-size:12px; font-weight:400 }
.description { display:block; color:#869bb5; font-size:12px; line-height:18px; margin-top:3px }
.compact .market-card { min-height:0; padding:16px 20px; align-items:center }
dialog { padding:0; width:min(390px,90vw); border:none; color:#424955; border-radius:12px; box-shadow:0 20px 64px #16213030 }
dialog::backdrop { background:#18213455 }
.detail { padding:32px; text-align:center }
.detail h2 { font-size:19px; margin:12px 0 8px }
.detail p { color:#64758b; line-height:1.7; margin-bottom:22px }
.detail .orange { display:inline-block; font-size:14px; min-width:110px }
.close { position:absolute; top:12px; right:12px; padding:5px }
@container (max-width:635px) {
    .filters { gap:7px }
    .filters select { min-width:0; padding-inline:5px; font-size:13px }
    .market-card { gap:12px; padding:24px 14px; min-height:134px }
    .market-card img { width:54px; height:54px }
    .compact .market-card img { width:38px; height:38px }
    .badge { padding-inline:8px }
}
</style>
