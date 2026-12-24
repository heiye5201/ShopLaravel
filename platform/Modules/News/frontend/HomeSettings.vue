<script setup>
import { computed, onMounted, ref } from "vue";
import { api, errorText } from "../../Admin/frontend/src/api";

const path = "/apps/news/home";
const labels = { lead: "头条与精选", apps: "已安装应用", features: "图文专栏" };
const articles = ref([]);
const settings = ref(null);
const defaults = ref(null);
const busy = ref(false);
const error = ref("");
const notice = ref("");
const channels = computed(() => [...new Set(articles.value.map(item => item.section))]);
const ordered = computed(() => [...new Set([...settings.value.blocks, ...Object.keys(labels)])]);

function move(list, index, offset) {
    list.splice(index + offset, 0, list.splice(index, 1)[0]);
}

async function request(save = false) {
    if (busy.value) return;
    busy.value = true;
    notice.value = error.value = "";
    try {
        const result = await api(path, save ? { method: "PUT", body: settings.value } : {});
        articles.value = result.articles;
        defaults.value = result.defaults;
        settings.value = result.data;
        if (save) notice.value = "首页配置已保存。";
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        busy.value = false;
    }
}
function reset() {
    settings.value = JSON.parse(JSON.stringify(defaults.value));
    error.value = "";
    notice.value = "已恢复默认选项，保存后生效。";
}
onMounted(() => request());
</script>

<template>
    <div class="page-heading">
        <div><p class="eyebrow">NEWS</p><h1>首页配置</h1></div>
        <RouterLink class="button secondary" to="/apps/news">返回新闻管理</RouterLink>
    </div>
    <form v-if="settings" @submit.prevent="request(true)" @input="notice = ''">
        <fieldset :disabled="busy">
            <section class="panel">
                <h2>首页板块</h2>
                <p>勾选要显示的板块，按从上到下的顺序排列。至少保留一个板块。</p>
                <div v-for="(key,i) in ordered" :key="key" class="line">
                    <label class="check"><input type="checkbox" v-model="settings.blocks" :value="key" />{{ labels[key] }}</label>
                    <template v-if="settings.blocks.includes(key)">
                        <button type="button" class="text-link" :disabled="!i" @click="move(settings.blocks,i,-1)">上移</button>
                        <button type="button" class="text-link" :disabled="i === settings.blocks.length-1" @click="move(settings.blocks,i,1)">下移</button>
                    </template>
                </div>
            </section>
            <section v-if="settings.blocks.includes('lead')" class="panel">
                <h2>头条与精选</h2>
                <p>仅可选择已发布文章。未指定或已撤回的位置按发布时间自动补齐。</p>
                <label>头条标签<input required maxlength="16" v-model.trim="settings.lead_title" /></label>
                <label>头条文章
                    <select v-model="settings.lead_id">
                        <option :value="null">自动选择最新文章</option>
                        <option v-for="item in articles" :key="item.id" :value="item.id" :disabled="settings.pick_ids.includes(item.id)">{{ item.title }}</option>
                    </select>
                </label>
                <label class="check"><input type="checkbox" v-model="settings.show_picks" />显示编辑精选</label>
                <template v-if="settings.show_picks">
                    <label>精选标题<input required maxlength="16" v-model.trim="settings.picks_title" /></label>
                    <div v-for="(id,i) in settings.pick_ids" :key="id" class="line">
                        <span>{{ i+1 }}. {{ articles.find(a => a.id === id)?.title }}</span>
                        <button class="text-link" type="button" :disabled="!i" @click="move(settings.pick_ids,i,-1)">上移</button>
                        <button class="text-link" type="button" @click="settings.pick_ids.splice(i,1)">移除</button>
                    </div>
                    <label v-if="settings.pick_ids.length < 3">添加精选文章
                        <select @change="settings.pick_ids.push(Number($event.target.value)); $event.target.value = ''">
                            <option disabled selected value="">按顺序选择，最多 3 篇</option>
                            <option v-for="item in articles" :key="item.id" :disabled="item.id === (settings.lead_id ?? articles[0]?.id) || settings.pick_ids.includes(item.id)" :value="item.id">{{ item.title }}</option>
                        </select>
                    </label>
                </template>
            </section>
            <section v-if="settings.blocks.includes('features')" class="panel">
                <h2>图文专栏</h2>
                <label>专栏标题<input required maxlength="16" v-model.trim="settings.features_title" /></label>
                <label>最多展示篇数<input v-model.number="settings.limit" type="number" required min="1" max="24" /></label>
            </section>
            <section class="panel">
                <h2>首页导航</h2>
                <p>按勾选顺序显示栏目，最多 12 个。不勾选时自动展示所有已发布栏目。</p>
                <div class="line channels">
                    <label v-for="name in channels" :key="name" class="check">
                        <input type="checkbox" :value="name" v-model="settings.sections" :disabled="settings.sections.length >= 12 && !settings.sections.includes(name)" />{{ name }}
                    </label>
                </div>
                <p v-if="settings.sections.length">{{ settings.sections.join(' → ') }}</p>
            </section>
            <div class="line actions">
                <button class="button primary">保存配置</button>
                <button class="button secondary" type="button" @click="reset">恢复默认</button>
                <a href="/index" target="_blank" rel="noopener">查看首页 ↗</a>
            </div>
        </fieldset>
    </form>
    <p v-if="error" class="field-error" role="alert">{{ error }} <button v-if="!settings" @click="request()">重试</button></p>
    <p v-if="busy" role="status">处理中…</p>
    <p v-else-if="notice" role="status">{{ notice }}</p>
</template>

<style scoped>
fieldset { padding:0; margin:0; border:0; min-width:0; display:grid; gap:16px; grid-template-columns:minmax(0,1fr) }
.panel { padding:20px; margin:0 }
h2 { font-size:17px; margin:0 0 12px }
p { line-height:1.7; font-size:14px }
label { display:grid; gap:8px; margin-top:16px }
.line,.check { display:flex; align-items:center; gap:12px; margin-top:14px }
.line > :first-child:not(button) { flex:1; margin:0; overflow-wrap:anywhere }
.line button { flex-shrink:0 }
.channels,.actions { flex-wrap:wrap }
.channels label { flex:none!important; margin:0 }
.check input { width:16px; height:16px }
select { min-width:0; max-width:100%; width:100% }
button:disabled { opacity:.4 }
</style>
