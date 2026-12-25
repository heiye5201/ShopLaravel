<script setup>
import { RouterLink } from "vue-router";
import Icon from "../components/Icon.vue";

const cards = [
    { title: "基础信息", icon: "store" },
    { title: "物流管理", icon: "box" },
    { title: "通知", icon: "mail" },
    { title: "收款方式", icon: "grid" },
    { title: "结账设置", icon: "orders" },
    { title: "操作日志", icon: "edit" },
    { title: "员工账号", icon: "customers" },
    { title: "文件", icon: "folder", to: "/settings/files", description: "管理您上传的图片和视频" },
    {
        title: "政策条款",
        icon: "orders",
        to: { path: "/shop/pages", query: { tab: "policy" } },
        description: "管理隐私政策、服务条款和退款政策。",
    },
    {
        title: "账号设置",
        icon: "lock",
        to: "/settings/account",
        description: "管理你的个人信息与登录密码。",
    },
];
</script>

<template>
    <div class="page-heading">
        <h1>设置</h1>
    </div>
    <div class="settings-overview">
        <component
            :is="card.to ? RouterLink : 'div'"
            v-for="card in cards"
            :key="card.title"
            :to="card.to"
            class="panel settings-tile"
        >
            <svg v-if="card.icon === 'folder'" width="44" height="44" viewBox="0 0 44 44" fill="none" stroke="#252525" stroke-width="2.5" stroke-linecap="round">
                <path d="M3 12a5 5 0 0 1 5-5h7l6 5h15a5 5 0 0 1 5 5v17a5 5 0 0 1-5 5H8a5 5 0 0 1-5-5zM3 18h38" />
                <path d="M10 32h9" stroke="#ff873a" />
            </svg>
            <Icon v-else :name="card.icon" :size="36" />
            <h2>{{ card.title }}</h2>
            <p class="muted">{{ card.description ?? "暂未开放" }}</p>
        </component>
    </div>
</template>

<style scoped>
.settings-overview {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.settings-tile {
    display: flex;
    min-height: 184px;
    padding: 20px 12px;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-align: center;
}
.settings-tile h2 {
    font-size: 16px;
}
.settings-tile :is(h2, p) {
    margin: 0;
}
a.settings-tile:hover,
a.settings-tile:focus-visible {
    border-color: currentColor;
}
@media (max-width: 1100px) {
    .settings-overview {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}
</style>
