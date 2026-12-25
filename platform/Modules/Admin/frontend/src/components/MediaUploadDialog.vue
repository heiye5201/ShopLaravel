<script setup>
import { computed, ref } from "vue";
import Icon from "./Icon.vue";

defineProps({ groups: { type: Array, required: true } });
const emit = defineEmits(["enqueue"]);
const dialog = ref(null);
const picker = ref(null);
const type = ref("image");
const method = ref("local");
const group = ref(0);
const url = ref("");
const drag = ref(false);
const error = ref("");
const image = computed(() => type.value === "image");
const accept = computed(() => image.value ? "image/jpeg,image/png,image/gif,image/webp" : "video/mp4,video/webm,video/quicktime");
const limit = computed(() => image.value ? "小于 8 MB 的图片" : "不超过 100 MB 的视频");

function open(currentGroup) {
    type.value = "image";
    method.value = "local";
    group.value = currentGroup || 0;
    drag.value = false;
    error.value = url.value = "";
    dialog.value.showModal();
}

function enqueue(items) {
    emit("enqueue", items.map(item => ({ ...item, type: type.value, group: group.value })));
    dialog.value.close();
}

function local(files) {
    drag.value = false;
    const items = Array.from(files);
    picker.value.value = "";
    if (!items.length) return;
    const invalid = items.find(file => !accept.value.split(",").includes(file.type)
        || !file.size || (image.value ? file.size >= 8388608 : file.size > 104857600));
    if (invalid) {
        error.value = invalid.name + " 不符合要求，请选择" + limit.value + "。";
        return;
    }
    enqueue(items.map(file => ({ name: file.name, file })));
}

function remote() {
    try {
        const link = new URL(url.value.trim());
        if (!["http:", "https:"].includes(link.protocol) || link.username || link.password) throw new Error();
        enqueue([{ name: link.pathname.split("/").pop() || link.hostname, url: link.href }]);
    } catch {
        error.value = "请填写有效的 HTTP 或 HTTPS 文件直链。";
    }
}
defineExpose({ open });
</script>

<template>
    <dialog ref="dialog" class="upload-dialog" aria-labelledby="upload-title">
        <header>
            <h2 id="upload-title">上传文件</h2>
            <button type="button" aria-label="关闭上传" @click="dialog.close()"><Icon name="close" :size="22" /></button>
        </header>
        <div class="content" @change="error = ''">
            <fieldset>
                <legend>文件类型</legend>
                <label><input v-model="type" type="radio" name="type" value="image" />图片</label>
                <label><input v-model="type" type="radio" name="type" value="video" />视频</label>
            </fieldset>
            <fieldset>
                <legend>上传方式</legend>
                <label><input v-model="method" type="radio" name="method" value="local" />本地上传</label>
                <label><input v-model="method" type="radio" name="method" value="url" />URL 添加</label>
            </fieldset>
            <label class="group">选择分组
                <select v-model="group">
                    <option v-for="item in groups" :key="item.id" :value="item.id">{{ item.name }}</option>
                </select>
            </label>
            <div v-if="method === 'local'">
                <p>本地上传</p>
                <input ref="picker" type="file" multiple hidden aria-label="选择文件" :accept="accept" @change.stop="local($event.target.files)" />
                <button type="button" class="drop" :class="{ drag }" @click="picker.click()"
                    @dragover.prevent="drag = true" @dragleave="drag = false" @drop.prevent="local($event.dataTransfer.files)">
                    <Icon name="plus" :size="20" />
                    <span>拖拽到此处或点击上传{{ limit }}</span>
                </button>
            </div>
            <form v-else @submit.prevent="remote">
                <label>文件 URL
                    <input v-model.trim="url" type="url" placeholder="https://" maxlength="2048" required />
                </label>
                <small>请输入{{ limit }}的公开直链，不支持需要登录或跳转的地址。</small>
                <button class="add" :disabled="!url">添加到文件库</button>
            </form>
            <p v-if="error" role="alert">{{ error }}</p>
            <small>上传相同的素材将会自动过滤</small>
        </div>
    </dialog>
</template>

<style scoped>
.upload-dialog { border:0; padding:0; width:min(504px,94vw); max-height:92dvh; color:#595959; border-radius:5px; box-shadow:0 16px 64px #12223230; font-size:14px }
.upload-dialog::backdrop { background:#141c3066 }
header { display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e8e8e8; padding:10px 10px 10px 20px }
h2 { color:#252525; font-size:16px; font-weight:600 }
button { background:none; border:0; padding:0; color:#909090 }
header button { width:28px; height:28px }
.content { padding:24px 20px; border-bottom:1px solid #eee }
fieldset { margin:0; padding:0; border:0 }
fieldset,.group { margin-bottom:17px }
legend { padding:0; margin-bottom:10px }
label { display:block; font-weight:400; color:inherit; font-size:14px }
fieldset label { display:flex; align-items:center; gap:8px; line-height:23px; cursor:pointer }
.upload-dialog input[type=radio] { appearance:none; width:16px; height:16px; padding:0; margin:0; border:1px solid #d6d6d6; border-radius:50%; cursor:pointer }
.upload-dialog input[type=radio]:checked { border-color:#ff862f; background:radial-gradient(circle,#ff862f 40%,white 44%) }
.upload-dialog select,.upload-dialog input[type=url] { display:block; margin-top:11px; height:34px; padding:5px 10px; border-radius:4px; border:1px solid #dadada; color:inherit }
.upload-dialog select { border-color:#ff953e }
.drop { display:flex; flex-direction:column; align-items:center; justify-content:center; gap:9px; width:108px; min-height:106px; margin-top:12px; padding:8px; color:#555; background:#fafafa; border:1px dashed #cecece; border-radius:4px }
.drop:hover,.drop.drag { background:#fff6ed; border-color:#ff862f }
.drop > * { pointer-events:none }
small,.drop span { display:block; font-size:12px; line-height:18px; color:#8c96a9 }
small { margin-top:14px }
.add { margin-top:14px; border-radius:4px; background:#ff862f; color:white; padding:8px 18px }
[role=alert] { color:#c0392b; margin-top:12px; overflow-wrap:anywhere }
</style>
