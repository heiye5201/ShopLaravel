<script setup>
import { computed, onMounted, onBeforeUnmount, reactive, ref } from "vue";
import { api, errorText } from "../api";
import RichTextEditor from "../components/RichTextEditor.vue";
import { useRoute, useRouter } from "vue-router";

const route = useRoute();
const router = useRouter();
const activeTab = ref(route.query.tab === "policy" ? "policy" : "custom");
const pages = ref([]);
const loading = ref(true);
const loaded = ref(false);
const saving = ref(false);
const editing = computed(() => Boolean(route.params.kind || route.params.pageId));
const error = ref("");
const notice = ref("");
const contentEditor = ref(null);
const form = reactive({ id: null, kind: "custom", title: "", status: "draft", policy_type: "", content: "" });
const customPages = computed(() => pages.value.filter(page => page.kind === "custom"));
const policyPages = computed(() => pages.value.filter(page => page.kind === "policy"));
const policyTypes = { privacy: "隐私政策", terms: "服务条款", refund: "退款政策", shipping: "配送政策", other: "其他条款" };
const editorTitle = computed(() => `${form.id ? '编辑' : '创建'}${form.kind === 'custom' ? '自定义页面' : '政策条款'}`);
let disposed = false;

async function load() {
    loading.value = true;
    error.value = "";
    try {
        const result = await api("/shop/pages");
        if (disposed) return;
        pages.value = result.data;
        if (route.params.pageId) {
            const page = pages.value.find(page => String(page.id) === route.params.pageId);
            if (!page) throw new Error("页面不存在，请返回页面列表。");
            Object.assign(form, page);
        } else if (route.params.kind) {
            Object.assign(form, { id: null, kind: route.params.kind, title: "", status: "draft", policy_type: route.params.kind === "policy" ? "privacy" : "", content: "" });
        }
        loaded.value = true;
    } catch (cause) {
        if (!disposed) error.value = errorText(cause);
    } finally {
        if (!disposed) loading.value = false;
    }
}

function edit(kind, page = null) {
    router.push(page ? `/shop/pages/${page.id}/edit` : `/shop/pages/create/${kind}`);
}

function close() {
    router.push({ path: "/shop/pages", query: { tab: form.kind } });
}

async function save() {
    if (saving.value) return;
    if (!contentEditor.value?.validate()) return;
    if (!form.content.trim()) {
        error.value = "请填写页面内容。";
        return;
    }
    if (Array.from(form.content).length > 50000) {
        error.value = "页面内容不能超过50000个字符。";
        return;
    }
    saving.value = true;
    error.value = "";
    try {
        const body = { kind: form.kind, title: form.title.trim(), status: form.status, policy_type: form.kind === 'policy' ? form.policy_type : null, content: form.content };
        const { data } = await api(form.id ? `/shop/pages/${form.id}` : "/shop/pages", { method: form.id ? "PATCH" : "POST", body });
        if (disposed) return;
        await router.push({ path: "/shop/pages", query: { tab: data.kind, saved: "1" } });
    } catch (cause) {
        if (!disposed) error.value = errorText(cause);
    } finally {
        if (!disposed) saving.value = false;
    }
}

function formatTime(value) {
    return value ? new Date(value).toLocaleString("zh-CN", { hour12: false }) : "—";
}

onMounted(() => {
    if (!editing.value && route.query.saved) notice.value = `${activeTab.value === 'custom' ? '自定义页面' : '政策条款'}已保存。`;
    load();
});
onBeforeUnmount(() => { disposed = true; });
const tabs = [
    { id: "custom", label: "自定义页面" },
    { id: "policy", label: "政策条款页" },
];

function navigateTab(event, index) {
    let next;
    if (event.key === "ArrowRight" || event.key === "ArrowLeft") next = 1 - index;
    else if (event.key === "Home") next = 0;
    else if (event.key === "End") next = tabs.length - 1;
    else return;
    event.preventDefault();
    activeTab.value = tabs[next].id;
    document.getElementById(`pages-tab-${tabs[next].id}`)?.focus();
}
</script>

<template>
    <div class="page-heading">
        <div>
            <p class="eyebrow">SHOP</p>
            <h1>页面管理</h1>
            <p class="muted">管理商城的自定义页面与政策条款页。</p>
        </div>
        <div v-if="!editing" class="page-actions">
            <button type="button" class="button primary" :disabled="!loaded || loading" @click="edit('custom')">创建自定义页面</button>
            <button type="button" class="button secondary" :disabled="!loaded || loading" @click="edit('policy')">创建政策条款</button>
        </div>
        <button v-else type="button" class="button secondary" :disabled="saving" @click="close">返回列表</button>
    </div>

    <p v-if="error" class="alert error" role="alert">{{ error }} <button @click="load" :disabled="loading">重试</button></p>
    <p v-if="notice" class="alert success" role="status">{{ notice }}</p>
    <p v-if="loading" class="loading-line" role="status">正在加载页面…</p>

    <section v-if="editing && loaded" class="panel">
        <div class="panel-heading"><h2>{{ editorTitle }}</h2></div>
        <form class="settings-form" @submit.prevent="save">
            <fieldset class="page-fields" :disabled="saving">
                <label v-if="form.kind === 'policy'">条款类型<select v-model="form.policy_type" aria-label="条款类型" required><option v-for="(label, value) in policyTypes" :key="value" :value="value">{{ label }}</option></select></label>
                <label>{{ form.kind === 'custom' ? '标题' : '条款名称' }}<input v-model="form.title" required maxlength="255" :placeholder="form.kind === 'custom' ? '请输入页面标题' : '请输入条款名称'" /></label>
                <label v-if="form.kind === 'custom'">状态<select v-model="form.status" aria-label="状态"><option value="draft">草稿</option><option value="published">已发布</option></select></label>
                <RichTextEditor ref="contentEditor" v-model="form.content" label="内容" placeholder="请输入页面内容…" :disabled="saving" />
                <div class="page-actions"><button type="button" class="button secondary" @click="close">取消</button><button class="button primary" :disabled="saving">{{ saving ? '保存中…' : '保存' }}</button></div>
            </fieldset>
        </form>
    </section>

    <section v-else-if="loaded && !editing" class="panel">
        <div class="page-tabs" role="tablist" aria-label="页面类型">
            <button
                v-for="(tab, index) in tabs"
                :id="`pages-tab-${tab.id}`"
                :key="tab.id"
                type="button"
                role="tab"
                :aria-selected="activeTab === tab.id"
                :aria-controls="`pages-panel-${tab.id}`"
                :tabindex="activeTab === tab.id ? 0 : -1"
                :class="{ active: activeTab === tab.id }"
                @click="activeTab = tab.id"
                @keydown="navigateTab($event, index)"
            >{{ tab.label }}</button>
        </div>
        <div v-show="activeTab === 'custom'" id="pages-panel-custom" role="tabpanel" aria-labelledby="pages-tab-custom" tabindex="0">
            <div class="table-scroll">
                <table aria-labelledby="pages-tab-custom">
                    <thead>
                        <tr>
                            <th scope="col">标题</th>
                            <th scope="col">状态</th>
                            <th scope="col">修改时间</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="page in customPages" :key="page.id">
                            <td><button type="button" class="text-link" @click="edit('custom', page)">{{ page.title }}</button></td>
                            <td><span class="status" :class="page.status === 'published' ? 'available' : 'unavailable'">{{ page.status === 'published' ? '已发布' : '草稿' }}</span></td>
                            <td>{{ formatTime(page.updated_at) }}</td>
                        </tr>
                        <tr v-if="!customPages.length">
                            <td colspan="3">
                                <div class="empty-state compact"><p>暂无自定义页面</p></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div v-show="activeTab === 'policy'" id="pages-panel-policy" role="tabpanel" aria-labelledby="pages-tab-policy" tabindex="0">
            <div class="table-scroll">
                <table aria-labelledby="pages-tab-policy">
                    <thead>
                        <tr>
                            <th scope="col">条款类型</th>
                            <th scope="col">条款名称</th>
                            <th scope="col">修改时间</th>
                            <th scope="col">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="page in policyPages" :key="page.id">
                            <td>{{ policyTypes[page.policy_type] || page.policy_type }}</td>
                            <td>{{ page.title }}</td>
                            <td>{{ formatTime(page.updated_at) }}</td>
                            <td><button type="button" class="text-link" @click="edit('policy', page)">编辑</button></td>
                        </tr>
                        <tr v-if="!policyPages.length">
                            <td colspan="4">
                                <div class="empty-state compact"><p>暂无政策条款页</p></div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</template>

<style scoped>
.panel {
    min-width: 0;
}
.page-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.page-fields {
    display: grid;
    gap: 18px;
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
}
.page-fields label > select {
    margin-top: 8px;
}
.page-tabs {
    display: flex;
    gap: 24px;
    padding: 0 22px;
    border-bottom: 1px solid #e3e6ef;
}
.page-tabs button {
    padding: 18px 0;
    border: 0;
    border-bottom: 2px solid transparent;
    background: transparent;
    color: var(--muted, #a3a8b6);
    font: inherit;
    cursor: pointer;
}
.page-tabs button.active {
    color: var(--primary, #8b75b9);
    border-bottom-color: currentColor;
    font-weight: 600;
}
.page-tabs button:focus-visible {
    outline: 2px solid var(--primary, #8b75b9);
    outline-offset: -4px;
}
</style>
