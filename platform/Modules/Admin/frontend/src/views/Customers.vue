<script setup>
import { onMounted, ref } from "vue";
import { api, errorText } from "../api";
import Icon from "../components/Icon.vue";

const rows = ref([]);
const meta = ref({ current_page: 1, last_page: 1, total: 0 });
const search = ref("");
const loading = ref(false);
const error = ref("");
let filter = "";

function formatDate(value) {
    return value ? new Date(value).toLocaleString("zh-CN", { hour12: false }) : "暂无记录";
}

async function load(page = 1, query = filter) {
    if (loading.value) return;
    loading.value = true;
    error.value = "";
    filter = query.trim();
    try {
        const result = await api("/customers?" + new URLSearchParams({ page, search: filter }));
        rows.value = result.data;
        meta.value = result.meta;
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        loading.value = false;
    }
}

function reset() {
    search.value = "";
    load(1, "");
}

onMounted(() => load());
</script>

<template>
    <div class="page-heading">
        <div><p class="eyebrow">CUSTOMERS</p><h1>顾客管理</h1></div>
        <button class="button secondary" :disabled="loading" @click="load(meta.current_page)">刷新</button>
    </div>
    <section class="panel">
        <form class="table-toolbar" @submit.prevent="load(1, search)">
            <label class="search-input">
                <Icon name="search" :size="16" />
                <input v-model="search" type="search" aria-label="搜索顾客" placeholder="搜索昵称或邮箱" maxlength="255" />
            </label>
            <button class="button primary" :disabled="loading">搜索</button>
            <button type="button" class="button secondary" :disabled="loading" @click="reset">重置</button>
        </form>
        <div v-if="error" role="alert" class="empty-state compact">
            {{ error }}<button class="button secondary" @click="load()">重试</button>
        </div>
        <div v-else-if="loading" role="status" class="empty-state compact">正在加载顾客…</div>
        <div v-else-if="!rows.length" class="empty-state">
            <span class="empty-icon"><Icon name="customers" :size="34" /></span>
            <h3>{{ filter ? "未找到匹配的顾客" : "暂无顾客" }}</h3>
            <p>{{ filter ? "请更换昵称或邮箱重试。" : "顾客在前台注册后会显示在这里。" }}</p>
        </div>
        <template v-else>
            <div class="table-scroll">
                <table>
                    <thead><tr><th>顾客编号</th><th>昵称</th><th>邮箱</th><th>注册时间</th><th>最近登录</th></tr></thead>
                    <tbody>
                        <tr v-for="row in rows" :key="row.id">
                            <td>#{{ row.id }}</td><td>{{ row.name }}</td><td>{{ row.email }}</td>
                            <td>{{ formatDate(row.created_at) }}</td><td>{{ formatDate(row.last_login_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div class="table-pagination">
                <span>共 {{ meta.total }} 位顾客 · 第 {{ meta.current_page }} / {{ meta.last_page }} 页</span>
                <div>
                    <button class="button secondary" :disabled="meta.current_page <= 1" @click="load(meta.current_page - 1)">上一页</button>
                    <button class="button secondary" :disabled="meta.current_page >= meta.last_page" @click="load(meta.current_page + 1)">下一页</button>
                </div>
            </div>
        </template>
    </section>
</template>
