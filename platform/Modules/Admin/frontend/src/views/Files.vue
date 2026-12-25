<script setup>
import { computed, onMounted, onBeforeUnmount, reactive, ref, watch } from "vue";
import MediaUploadDialog from "../components/MediaUploadDialog.vue";
import Icon from "../components/Icon.vue";
import { api, errorText } from "../api";
import { uploadMedia } from "../mediaUpload";

const library = ref({ data: [], groups: [], meta: { page: 1, last: 1 }, summary: { used: 0, free: 0, count: 0, ungrouped: 0 } });
const summary = computed(() => library.value.summary);
const filters = reactive({ group: "", search: "", type: "", size: "", from: "", to: "", sort: "newest" });
const groupSearch = ref("");
const groups = computed(() => [
    { id: "", name: "全部", count: summary.value.count },
    { id: 0, name: "未分组", count: summary.value.ungrouped },
    ...library.value.groups,
]);
const active = computed(() => groups.value.find(g => g.id === filters.group)?.name || "全部");
const matched = computed(() => groups.value.filter(g => g.name.toLowerCase().includes(groupSearch.value.trim().toLowerCase())));
const checked = ref([]);
const destination = ref("");
const uploader = ref(null);
const preview = ref(null);
const current = ref(null);
const groupDialog = ref(null);
const groupName = ref("");
const groupError = ref("");
const pending = ref(false);
const loading = ref(false);
const error = ref("");
const notice = ref("");
const uploads = ref([]);
let revision = 0;
let timer;
let disposed = false;
let nextId = 1;
let running = 0;

function bytes(n) {
    const unit = Math.min(4, Math.floor(Math.log2(Math.max(1, n)) / 10));
    return Number((n / 1024 ** unit).toFixed(2)) + " " + ["B", "KB", "MB", "GB", "TB"][unit];
}

function date(value) {
    return new Date(value).toLocaleString("sv-SE", { timeZone: "Asia/Shanghai" });
}

async function load(page = 1) {
    clearTimeout(timer);
    const version = ++revision;
    error.value = "";
    checked.value = [];
    destination.value = "";
    if (filters.from && filters.to && filters.from > filters.to) {
        loading.value = false;
        error.value = "开始日期不能晚于结束日期。";
        return;
    }
    loading.value = true;
    try {
        const result = await api("/files?" + new URLSearchParams({ ...filters, page }));
        if (version !== revision) return;
        if (page > result.meta.last) return load(result.meta.last);
        library.value = result;
    } catch (e) {
        if (version === revision) error.value = errorText(e);
    } finally {
        if (version === revision) loading.value = false;
    }
}
watch(filters, () => {
    revision++;
    notice.value = "";
    clearTimeout(timer);
    timer = setTimeout(() => load(), 220);
});
onMounted(() => load());
onBeforeUnmount(() => { disposed = true; clearTimeout(timer); });

function enqueue(items) {
    for (const item of items) {
        uploads.value.push({ ...item, id: nextId++, progress: 0, status: "等待中" });
    }
    pump();
}

function pump() {
    while (running < 2) {
        const job = uploads.value.find(item => item.status === "等待中");
        if (!job) return;
        running++;
        job.status = "上传中";
        job.progress = 0;
        uploadMedia(job, percent => job.progress = percent)
            .then(result => {
                job.status = result.duplicate ? "重复素材，已跳过" : "已完成";
                job.progress = 100;
                job.file = null;
                if (!disposed) load();
            })
            .catch(e => { job.status = "失败"; job.error = errorText(e); })
            .finally(() => { running--; pump(); });
    }
}

async function createGroup() {
    pending.value = true;
    groupError.value = "";
    try {
        const { data } = await api("/files/groups", { method: "POST", body: { name: groupName.value.trim() } });
        groupDialog.value.close();
        groupSearch.value = "";
        filters.group = data.id;
    } catch (e) {
        groupError.value = errorText(e);
    } finally {
        pending.value = false;
    }
}

async function move() {
    pending.value = true;
    try {
        await api("/files/group", { method: "PATCH", body: { ids: checked.value, group_id: destination.value || null } });
        notice.value = "分组已更新。";
        await load(library.value.meta.page);
    } catch (e) {
        error.value = errorText(e);
    } finally {
        pending.value = false;
    }
}

async function copy(url) {
    const link = new URL(url, location.origin).href;
    try {
        if (!navigator.clipboard) throw new Error();
        await navigator.clipboard.writeText(link);
        notice.value = "文件链接已复制。";
    } catch {
        window.prompt("复制文件链接", link);
    }
}
</script>

<template>
    <div class="files">
        <RouterLink class="back" to="/settings">‹ 设置</RouterLink>
        <div class="title">
            <h1>文件</h1>
            <button class="orange" @click="uploader.open(filters.group)">上传文件</button>
            <MediaUploadDialog ref="uploader" :groups="groups.slice(1)" @enqueue="enqueue" />
        </div>
        <div v-if="uploads.length" class="queue">
            <div v-for="job in uploads" :key="job.id">
                <span>{{ job.name }}</span>
                <progress :value="job.url && job.status === '上传中' ? undefined : job.progress" max="100"></progress>
                <span>{{ job.status }}{{ job.url && job.status === '上传中' ? '' : ' ' + job.progress + '%' }}</span>
                <template v-if="job.status === '失败'">
                    <span class="error">{{ job.error }}</span>
                    <button @click="job.status = '等待中'; pump()">重试</button>
                </template>
                <button v-if="job.status === '失败' || job.progress === 100" aria-label="移除上传记录" @click="uploads = uploads.filter(item => item.id !== job.id)">×</button>
            </div>
        </div>
        <div class="workspace">
            <aside>
                <h2>空间</h2>
                <progress :value="summary.used" :max="Math.max(1,summary.used + summary.free)"></progress>
                <p>已用 {{ bytes(summary.used) }} · 可用 {{ bytes(summary.free) }}</p>
                <h2>分组</h2>
                <button class="orange" @click="groupError = groupName = ''; groupDialog.showModal()">添加分组</button>
                <input v-model="groupSearch" type="search" placeholder="请输入分组名称筛选" aria-label="搜索分组" />
                <div class="groups">
                    <button v-for="g in matched" :key="g.id" :aria-pressed="filters.group === g.id" @click="filters.group = g.id">
                        <span>{{ g.name }}</span><span>{{ g.count }}</span>
                    </button>
                </div>
            </aside>
            <section>
                <h2>{{ active }}</h2>
                <div class="filters">
                    <label class="search"><input v-model="filters.search" aria-label="搜索文件" type="search" placeholder="请输入文件名进行筛选" maxlength="255" /><Icon name="search" :size="17" /></label>
                    <div class="dates">
                        <label><span v-if="!filters.from">开始日期</span><input v-model="filters.from" type="date" aria-label="开始日期" :max="filters.to" /></label> ~
                        <label><span v-if="!filters.to">结束日期</span><input v-model="filters.to" type="date" aria-label="结束日期" :min="filters.from" /></label>
                    </div>
                    <select v-model="filters.size" aria-label="文件大小">
                        <option value="">文件大小</option><option value="small">小于 1 MB</option>
                        <option value="medium">1 至不足 10 MB</option><option value="large">至少 10 MB</option>
                    </select>
                    <select v-model="filters.type" aria-label="文件类型">
                        <option value="">文件类型</option><option value="image">图片</option><option value="video">视频</option>
                    </select>
                    <select v-model="filters.sort" aria-label="排序">
                        <option value="newest">最新添加</option><option value="oldest">最早添加</option>
                        <option value="largest">从大到小</option><option value="smallest">从小到大</option><option value="name">文件名</option>
                    </select>
                </div>
                <div v-if="checked.length" class="bulk">
                    已选 {{ checked.length }} 项
                    <select v-model="destination" aria-label="目标分组">
                        <option value="" disabled>移动到分组</option>
                        <option v-for="g in groups.slice(1)" :key="g.id" :value="g.id">{{ g.name }}</option>
                    </select>
                    <button class="orange" :disabled="pending || destination === ''" @click="move">移动</button>
                </div>
                <p v-if="error" class="error" role="alert">{{ error }} <button @click="load()">重试</button></p>
                <p v-if="notice" role="status">{{ notice }}</p>
                <div class="table-scroll" :aria-busy="loading">
                    <table>
                        <thead><tr>
                            <th><input type="checkbox" aria-label="全选本页" :disabled="!library.data.length" :checked="!!checked.length && checked.length === library.data.length" :indeterminate="checked.length > 0 && checked.length < library.data.length" @change="checked = $event.target.checked ? library.data.map(row => row.id) : []" /></th>
                            <th colspan="2">文件名</th><th>添加日期</th><th>大小</th><th>操作</th>
                        </tr></thead>
                        <tbody>
                            <tr v-for="file in library.data" :key="file.id">
                                <td><input v-model="checked" type="checkbox" :aria-label="'选择 ' + file.name" :value="file.id" /></td>
                                <td><button class="thumb" :aria-label="'预览 ' + file.name" @click="current = file; preview.showModal()">
                                    <img v-if="file.type === 'image'" loading="lazy" :src="file.url" alt="" />
                                    <span v-else>▶</span>
                                </button></td>
                                <td><button class="filename" @click="current = file; preview.showModal()">{{ file.name }}</button></td>
                                <td>{{ date(file.created_at) }}</td><td>{{ bytes(file.size) }}</td>
                                <td><button class="copy" @click="copy(file.url)">复制链接</button></td>
                            </tr>
                        </tbody>
                    </table>
                    <p v-if="!library.data.length && !error" class="empty">{{ loading ? '正在加载…' : '暂无匹配的文件' }}</p>
                </div>
                <div class="pages">
                    <span>共 {{ library.meta.total }} 个文件</span>
                    <button :disabled="library.meta.page <= 1 || loading" @click="load(library.meta.page - 1)">上一页</button>
                    {{ library.meta.page }} / {{ library.meta.last }}
                    <button :disabled="library.meta.page >= library.meta.last || loading" @click="load(library.meta.page + 1)">下一页</button>
                </div>
            </section>
        </div>
        <dialog ref="groupDialog" aria-label="添加分组">
            <form @submit.prevent="createGroup">
                <h2>添加分组</h2>
                <input v-model="groupName" required maxlength="60" autofocus aria-label="分组名称" placeholder="请输入分组名称" />
                <p v-if="groupError" class="error" role="alert">{{ groupError }}</p>
                <div class="pages">
                    <button type="button" @click="groupDialog.close()">取消</button>
                    <button class="orange" :disabled="pending || !groupName.trim()">确定</button>
                </div>
            </form>
        </dialog>
        <dialog ref="preview" aria-label="文件预览" @close="current = null">
            <template v-if="current">
                <div class="title"><h2>{{ current.name }}</h2><button aria-label="关闭预览" @click="preview.close()">✕</button></div>
                <img v-if="current.type === 'image'" :src="current.url" :alt="current.name" />
                <video v-else controls :src="current.url"></video>
                <p>{{ current.mime_type }} · {{ bytes(current.size) }} · {{ date(current.created_at) }}</p>
            </template>
        </dialog>
    </div>
</template>

<style scoped>
.files { --accent:#ff852f; color:#53575c; container-type:inline-size; font-size:14px }
.files button { cursor:pointer; color:inherit; background:none; padding:0; border:0 }
.files button:disabled { cursor:default; opacity:.45 }
.back { color:#60768e; font-size:15px }
.title,.filters,.dates,.bulk,.pages,.queue > div,.groups button { display:flex; align-items:center; gap:10px }
.title { justify-content:space-between; margin:16px 0 }
.title h1 { font-size:22px; color:#252525 }
.files .orange { background:var(--accent); border-radius:4px; color:#fff; padding:7px 16px; box-shadow:0 2px 1px #0001 }
.files .orange:hover { background:#ef731a }
.workspace,.queue { background:white; border:1px solid #e6e7e9; border-radius:3px }
.workspace { display:grid; grid-template-columns:clamp(200px,21%,260px) minmax(0,1fr); min-height:560px }
aside { padding:36px 20px; border-right:2px solid #eee; min-width:0 }
aside h2 { font-size:16px; margin-bottom:18px }
aside p { margin:10px 0 24px; font-size:13px; line-height:1.8 }
progress { height:8px; width:100%; border:none; accent-color:var(--accent); border-radius:5px; overflow:hidden }
progress::-webkit-progress-bar { background:#f2f3f5 }
progress::-webkit-progress-value { background:var(--accent) }
aside .orange { width:100%; margin-bottom:18px }
.files input:not([type=checkbox]),.files select,.dates { padding:6px 10px; border-radius:4px; border:1px solid #d6d7da; height:34px; color:inherit; margin:0; font-size:13px }
.files input[type=checkbox] { width:16px; height:16px; accent-color:var(--accent) }
.files input:focus,.files select:focus { outline:2px solid #ff862f80; box-shadow:none }
.groups { margin:16px -20px 0 }
.groups button { width:100%; padding:14px 20px; justify-content:space-between; border-left:2px solid transparent; overflow-wrap:anywhere; text-align:left }
.groups button[aria-pressed=true],.groups button:hover { color:#ec6c15; background:#fafafa; border-left-color:var(--accent) }
section { min-width:0; padding:24px }
section h2,dialog h2 { font-size:20px; font-weight:500; margin-bottom:14px; overflow-wrap:anywhere }
.filters,.bulk { flex-wrap:wrap; gap:6px; margin-bottom:15px }
.search { flex:1 1 155px; position:relative; min-width:0 }
.search svg { position:absolute; right:10px; top:8px; color:#999; pointer-events:none }
.files .search input { padding-right:29px }
.files select { width:auto; flex:1 1 94px; max-width:140px; text-overflow:ellipsis; padding:5px }
.dates { gap:3px; padding:0 5px; min-width:0; flex:0 1 250px }
.dates label { flex:1; position:relative; min-width:0; font-weight:400; font-size:13px }
.dates label span { position:absolute; background:white; color:#9197a1; inset:0 20px 0 0; display:grid; place-items:center; pointer-events:none }
.dates label:focus-within span { display:none }
.files .dates input { padding:0 2px; width:100%; height:28px; border:none; font-size:12px }
.files th,.files td { padding:14px 8px; color:inherit; font-size:13px; border-color:#eee }
.files th { background:#fafafa; color:#262626; height:66px; font-weight:600 }
.files th:first-child,.files td:first-child { width:36px; text-align:center }
.files th:nth-child(2) { padding-left:80px }
.files td:nth-child(2) { width:72px }
.files .thumb { display:grid; place-items:center; width:58px; height:58px; border:1px solid #d9dde5; color:#ea792a }
.thumb img { width:56px; height:56px; object-fit:contain }
.filename { max-width:clamp(145px,20vw,400px); white-space:normal; text-align:left; overflow-wrap:anywhere }
.files .copy,.filename:hover,.back:hover { color:#ce5a0b }
.pages { margin-top:20px; justify-content:flex-end; font-size:13px; flex-wrap:wrap }
.pages span { margin-right:auto }
.queue { padding:12px 16px; margin-bottom:12px }
.queue > div { flex-wrap:wrap; margin:6px 0; overflow-wrap:anywhere }
.queue progress { width:120px }
.error { color:#bf3828; margin:8px 0 }
.empty { padding:50px 0; text-align:center; color:#798599 }
dialog { max-width:92vw; padding:24px; border:none; border-radius:10px; color:#383c43 }
dialog::backdrop { background:#141c3066 }
dialog form { width:min(320px,72vw) }
dialog img,dialog video { display:block; max-width:100%; max-height:60vh; margin:0 auto 16px }
dialog .title { margin-top:0 }
dialog .title h2 { margin:0; font-size:16px }
@container (min-width:900px) {
    .filters { display:grid; grid-template-columns:minmax(130px,1fr) minmax(215px,252px) repeat(3,minmax(85px,11%)) }
    .files .filters select { width:100% }
}
@container (max-width:820px) {
    .workspace { display:block }
    aside,section { padding:16px }
    aside { border:0; border-bottom:1px solid #eee }
    aside h2 { margin:0 0 6px }
    aside p { margin:4px 0 12px }
    aside .orange { width:auto; margin:6px 8px 6px 0 }
    .files aside input[type=search] { width:calc(100% - 110px) }
    .groups { display:flex; overflow:auto; margin:10px 0 0 }
    .groups button { flex:none; width:auto; padding:9px; border-left:0; border-bottom:2px solid transparent; white-space:nowrap }
    .groups button[aria-pressed=true] { border-bottom-color:var(--accent) }
    .filters label,.dates { flex-basis:100% }
    .files .dates input { flex:1 }
    .files .filters select { flex:1; max-width:none }
}
@container (max-width:650px) {
    .files table,.files tbody,.files thead { display:block; white-space:normal }
    .files tr { display:grid; grid-template-columns:20px 48px minmax(0,1fr) auto; gap:5px 8px; align-items:center; padding:14px 0; border-bottom:1px solid #eee }
    .files th,.files td,.files th:first-child,.files td:first-child,.files th:nth-child(2),.files td:nth-child(2) { padding:0; border:0; height:auto; width:auto; text-align:left; background:none }
    thead tr { background:#fafafa }
    .files th:nth-child(2) { grid-column:2/5 }
    .files th:nth-child(n+3) { display:none }
    .files td:first-child,.files td:nth-child(2) { grid-row:1/4 }
    .files .thumb,.thumb img { width:46px; height:46px }
    .files td:nth-child(3),.files td:nth-child(4) { grid-column:3/5 }
    .files td:nth-child(n+4) { font-size:12px }
    .filename { max-width:100%; font-weight:600 }
    .files input[type=checkbox] { margin:1px }
}
</style>
