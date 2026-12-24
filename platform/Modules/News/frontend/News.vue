<script setup>
import { onMounted, ref } from "vue";
import { api, errorText } from "../../Admin/frontend/src/api";
import RichTextEditor from "../../Admin/frontend/src/components/RichTextEditor.vue";

const path = "/apps/news/articles";
const covers = { rail: "海岸列车", city: "城市街角", moon: "月夜", books: "阅读" };
const list = ref({ data: [], current_page: 1, last_page: 1 });
const search = ref("");
const form = ref(null);
const editor = ref(null);
const busy = ref(false);
const error = ref("");
const notice = ref("");

async function run(task) {
    if (busy.value) return;
    busy.value = true;
    error.value = notice.value = "";
    try {
        await task();
    } catch (cause) {
        error.value = errorText(cause);
    } finally {
        busy.value = false;
    }
}

async function load(page = 1) {
    list.value = await api(path + "?" + new URLSearchParams({ page, search: search.value.trim() }));
}

function open(id) {
    run(async () => {
        form.value = id ? (await api(path + "/" + id)).data : {
            title: "", section: "", intro: "", image: "/images/journal/rail.svg", body: "",
        };
    });
}

function save(published) {
    if (!editor.value.validate()) return;
    if (!published && form.value.published_at && !confirm("撤回后，访客将无法阅读这篇新闻。确认撤回？")) return;
    if (!form.value.body.trim()) {
        error.value = "请填写新闻正文。";
        return;
    }
    run(async () => {
        const { id, title, section, intro, image, body } = form.value;
        await api(id ? path + "/" + id : path, {
            method: id ? "PATCH" : "POST",
            body: { title, section, intro, image, body, published },
        });
        form.value = null;
        notice.value = published ? "新闻已发布。" : "已保存为草稿，前台不可见。";
        search.value = "";
        await load();
    });
}

function upload(event) {
    const file = event.target.files[0];
    if (!file) return;
    event.target.value = "";
    run(async () => {
        const body = new FormData();
        body.append("image", file);
        form.value.image = (await api("/product-images", { method: "POST", body })).data.url;
    });
}

onMounted(() => run(() => load()));
</script>

<template>
    <div class="page-heading">
        <div><p class="eyebrow">NEWS</p><h1>{{ form ? (form.id ? "编辑新闻" : "创建新闻") : "新闻管理" }}</h1></div>
        <div v-if="!form" class="heading-actions">
            <RouterLink class="button secondary" to="/apps/news/home">首页配置</RouterLink>
            <button class="button primary" :disabled="busy" @click="open()">创建新闻</button>
        </div>
        <button v-else class="button secondary" :disabled="busy" @click="form = null; error = ''">返回列表</button>
    </div>
    <p v-if="notice" role="status">{{ notice }} <a href="/index" target="_blank" rel="noopener">查看首页 ↗</a></p>
    <section v-if="!form" class="panel">
        <form class="table-toolbar" @submit.prevent="run(() => load())">
            <label class="search-input"><input v-model="search" type="search" placeholder="按新闻标题搜索" maxlength="120" /></label>
            <button class="button secondary" :disabled="busy">搜索</button>
        </form>
        <p v-if="error" role="alert" class="field-error">{{ error }}</p>
        <p v-else-if="busy" class="empty-state compact">正在加载…</p>
        <p v-else-if="!list.data.length" class="empty-state compact">暂无新闻</p>
        <div v-else class="table-scroll">
            <table>
                <thead><tr><th>新闻标题</th><th>栏目</th><th>状态</th><th>发布时间</th><th>操作</th></tr></thead>
                <tbody>
                    <tr v-for="row in list.data" :key="row.id">
                        <td><button class="text-link title" @click="open(row.id)">{{ row.title }}</button></td>
                        <td>{{ row.section }}</td>
                        <td>{{ row.published_at ? "已发布" : "草稿" }}</td>
                        <td>{{ row.published_at ? new Date(row.published_at).toLocaleString("zh-CN") : "—" }}</td>
                        <td>
                            <button class="text-link" @click="open(row.id)">编辑</button>
                            <a v-if="row.published_at" :href="'/news/' + row.id" target="_blank" rel="noopener">查看 ↗</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="list.last_page > 1" class="table-pagination">
            <button class="button secondary" :disabled="busy || list.current_page <= 1" @click="run(() => load(list.current_page - 1))">上一页</button>
            {{ list.current_page }} / {{ list.last_page }}
            <button class="button secondary" :disabled="busy || list.current_page >= list.last_page" @click="run(() => load(list.current_page + 1))">下一页</button>
        </div>
    </section>
    <form v-else class="panel news-form" @submit.prevent="save($event.submitter?.value === 'publish')">
        <fieldset :disabled="busy">
            <label>新闻标题<input v-model.trim="form.title" required maxlength="120" /></label>
            <label>栏目<input v-model.trim="form.section" required maxlength="20" placeholder="如旅行、城市、自然、文化" /></label>
            <label>摘要<textarea v-model.trim="form.intro" required maxlength="240" rows="3"></textarea></label>
            <div>
                <p>封面图</p>
                <div class="covers">
                    <button v-for="(name, key) in covers" :key="key" type="button" :aria-pressed="form.image === '/images/journal/' + key + '.svg'" @click="form.image = '/images/journal/' + key + '.svg'">
                        <img :src="'/images/journal/' + key + '.svg'" :alt="name" />
                    </button>
                    <img v-if="form.image.startsWith('/storage/')" :src="form.image" alt="上传的封面" />
                </div>
                <label>上传封面（最大 2 MB）<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" @change="upload" /></label>
            </div>
            <RichTextEditor ref="editor" v-model="form.body" label="新闻正文" placeholder="请输入正文…" :disabled="busy" />
            <p class="muted">发布后可在首页配置中指定头条和精选文章。</p>
            <p v-if="error" role="alert" class="field-error">{{ error }}</p>
            <div class="actions">
                <button class="button secondary" type="submit" value="draft">{{ form.published_at ? '撤回为草稿' : '保存草稿' }}</button>
                <button class="button primary" type="submit" value="publish">{{ form.published_at ? '更新发布' : '发布新闻' }}</button>
            </div>
        </fieldset>
    </form>
</template>

<style scoped>
.page-heading { flex-wrap:wrap }
.heading-actions { margin-left:auto }
@media (max-width: 600px) {
    .heading-actions { gap:8px }
    .heading-actions .button { padding:10px; font-size:12px }
}
.news-form { padding:clamp(14px,3vw,30px) }
fieldset { border:0; padding:0; margin:0; min-width:0; display:grid; gap:20px; grid-template-columns:minmax(0,1fr) }
label { display:grid; gap:8px }
.covers,.actions { display:flex; gap:12px; flex-wrap:wrap; margin:12px 0 }
.covers button { background:none; padding:0; border:0; cursor:pointer }
.covers img { display:block; width:110px; height:64px; object-fit:cover; border-radius:4px }
.covers button[aria-pressed=true], .covers > img { outline:3px solid #6455cb; outline-offset:2px }
.title { max-width:330px; white-space:normal; text-align:left; overflow-wrap:anywhere }
td a { margin-left:14px }
.field-error { padding:12px }
</style>
