<script setup>
import { computed, onMounted, reactive, ref } from "vue";
import { api, errorText } from "../api";

const form = reactive({ title: "", description: "", keywords: "" });
const loading = ref(true);
const loaded = ref(false);
const saving = ref(false);
const error = ref("");
const notice = ref("");
const keywordInput = ref("");
const keywords = computed(() => [...new Set(form.keywords.split(/[,，\n]/).map(value => value.trim()).filter(Boolean))]);
const titleLength = computed(() => Array.from(form.title).length);
const descriptionLength = computed(() => Array.from(form.description).length);

function limitText(field, limit, event) {
    if (event.isComposing) return;
    const value = Array.from(event.target.value).slice(0, limit).join("");
    form[field] = value;
    event.target.value = value;
    notice.value = "";
}

function addKeyword(event) {
    if (event?.isComposing || event?.keyCode === 229) return;
    event?.preventDefault();
    const values = keywordInput.value.split(/[,，\n]/).map(value => value.trim()).filter(Boolean);
    const nextKeywords = [...new Set([...keywords.value, ...values])];
    if (nextKeywords.length > 10) {
        error.value = "搜索引擎关键词最多添加10个。";
        return false;
    }
    const next = nextKeywords.join(",");
    if (Array.from(next).length > 1000) {
        error.value = "搜索引擎关键词总长度不能超过1000个字符。";
        return false;
    }
    error.value = "";
    if (values.length) notice.value = "";
    form.keywords = next;
    keywordInput.value = "";
    return true;
}

function removeKeyword(keyword) {
    form.keywords = keywords.value.filter(value => value !== keyword).join(",");
    notice.value = "";
}

async function load() {
    loading.value = true;
    error.value = "";
    try {
        const { data } = await api("/shop/seo");
        Object.assign(form, data);
        loaded.value = true;
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        loading.value = false;
    }
}

async function save() {
    error.value = "";
    if (addKeyword() === false) return;
    saving.value = true;
    error.value = "";
    notice.value = "";
    try {
        const { data } = await api("/shop/seo", { method: "PUT", body: form });
        Object.assign(form, data);
        notice.value = "SEO设置已保存。";
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        saving.value = false;
    }
}

onMounted(load);
</script>

<template>
    <div class="page-heading">
        <div>
            <p class="eyebrow">SHOP</p>
            <h1>主页SEO</h1>
            <p class="muted">编辑商城主页的搜索引擎信息。</p>
        </div>
    </div>
    <section class="panel">
        <div class="panel-heading">
            <div><h2>SEO设置</h2></div>
        </div>
        <div v-if="error" class="alert error" role="alert">
            {{ error }}
            <button v-if="!loaded && !loading" @click="load">重试</button>
        </div>
        <div v-if="notice" class="alert success" role="status">{{ notice }}</div>
        <p v-if="loading" class="loading-line">正在加载SEO设置…</p>
        <form v-if="loaded" class="settings-form" @submit.prevent="save">
            <fieldset class="seo-fields" :disabled="saving">
            <label>
                <span class="seo-label">SEO标题 <span class="seo-counter">使用的字符长度 {{ titleLength }}/75</span></span>
                <input
                    v-model="form.title"
                    name="seo_title"
                    type="text"
                    @input="limitText('title', 75, $event)"
                    @compositionend="limitText('title', 75, $event)"
                    placeholder="请输入SEO标题"
                />
            </label>
            <label>
                <span class="seo-label">SEO详情 <span class="seo-counter">使用的字符长度 {{ descriptionLength }}/320</span></span>
                <input
                    v-model="form.description"
                    name="seo_description"
                    type="text"
                    @input="limitText('description', 320, $event)"
                    @compositionend="limitText('description', 320, $event)"
                    placeholder="请输入SEO详情"
                />
            </label>
            <div>
                <label for="seo-keyword-input" class="seo-label">搜索引擎关键词 <span class="seo-counter">关键词个数 {{ keywords.length }}/10</span></label>
                <div class="keyword-editor">
                    <span v-for="keyword in keywords" :key="keyword" class="option-chip">
                        {{ keyword }}
                        <button type="button" :aria-label="`删除关键词：${keyword}`" @click="removeKeyword(keyword)">×</button>
                    </span>
                    <input
                        id="seo-keyword-input"
                        v-model="keywordInput"
                        name="seo_keywords"
                        type="text"
                        maxlength="1000"
                        placeholder="输入关键词后按回车添加"
                        aria-describedby="seo-keyword-hint"
                        @keydown.enter="addKeyword"
                        @input="notice = ''"
                    />
                </div>
                <p id="seo-keyword-hint" class="muted keyword-hint">按回车生成标签，点击 × 删除；也可用逗号分隔多个关键词。</p>
            </div>
            <button class="button primary" :disabled="saving">
                {{ saving ? "保存中…" : "保存更改" }}
            </button>
            </fieldset>
        </form>
    </section>
</template>

<style scoped>
.seo-fields {
    display: grid;
    gap: 18px;
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
}
.seo-fields > button {
    justify-self: start;
}
.seo-label {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: baseline;
    gap: 8px;
}
.seo-counter {
    color: var(--muted, #a3a8b6);
    font-size: 12px;
    font-weight: normal;
}
.keyword-editor {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
    margin-top: 8px;
    border: 1px solid #e3e6ef;
    border-radius: 7px;
    padding: 8px 12px;
    background: #fff;
}
.keyword-editor:focus-within {
    border-color: var(--primary, #8b75b9);
}
.keyword-editor input {
    flex: 1;
    width: auto;
    min-width: min(200px, 100%);
    border: 0;
    padding: 4px 0;
    box-shadow: none;
    outline: none;
}
.keyword-editor .option-chip {
    max-width: 100%;
    overflow-wrap: anywhere;
}
.keyword-hint {
    margin: 8px 0 0;
    font-size: 12px;
}
</style>
