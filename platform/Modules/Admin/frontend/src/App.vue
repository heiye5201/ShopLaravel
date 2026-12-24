<script setup>
import { ref, watch } from "vue";
import { useRoute, useRouter } from "vue-router";
import { auth } from "./auth";
import { api } from "./api";
import Icon from "./components/Icon.vue";
import { visibleNavigation as groups, navigation, loadNavigation, resetNavigation } from "./navigation";

const route = useRoute();
const router = useRouter();
const mobileOpen = ref(false);
const accountMenu = ref(null);
const notificationMenu = ref(null);
const loggingOut = ref(false);
const sectionsOpen = ref({});
const logoutError = ref("");
watch(() => auth.user?.id, id => { resetNavigation(); if (id) loadNavigation(); }, { immediate: true });
function isSectionActive(path) {
    return route.path === path || route.path.startsWith(path + "/");
}
function isSectionOpen(path) {
    return sectionsOpen.value[path] ?? isSectionActive(path);
}
function isChildSelected(path, parent) {
    if (path === parent.path) {
        return (route.path === path || route.path.startsWith(path + "/")) && !parent.children.some(child => child.path !== path && (route.path === child.path || route.path.startsWith(child.path + "/")));
    }
    return route.path === path || route.path.startsWith(path + "/");
}
watch(
    () => route.path,
    () => {
        mobileOpen.value = false;
        closeMenu(accountMenu.value);
        closeMenu(notificationMenu.value);
        sectionsOpen.value = {};
        logoutError.value = "";
    },
);
function closeMenu(menu, restoreFocus = false) {
    if (!menu?.open) return;
    menu.open = false;
    if (restoreFocus) menu.querySelector("summary").focus();
}

function onMenuFocusOut(event) {
    if (!event.currentTarget.contains(event.relatedTarget)) closeMenu(event.currentTarget);
}

async function logout() {
    loggingOut.value = true;
    logoutError.value = "";
    try {
        await api("/logout", { method: "POST" });
        auth.user = null;
        await router.replace("/login");
    } catch (error) {
        logoutError.value = error.message;
    } finally {
        loggingOut.value = false;
    }
}
</script>

<template>
    <RouterView v-if="route.meta.public" />
    <div v-else-if="auth.user && route.matched.length" class="app-shell">
        <button
            v-if="mobileOpen"
            class="sidebar-overlay"
            aria-label="关闭导航"
            @click="mobileOpen = false"
        ></button>
        <aside class="sidebar" :class="{ open: mobileOpen }">
            <RouterLink to="/" class="brand"
                ><span class="brand-symbol"><Icon name="box" :size="23" /></span
                ><span
                    >Shop Studio<small>商城管理工作空间</small></span
                ></RouterLink
            >
            <nav aria-label="后台栏目">
                <div
                    v-for="group in groups"
                    :key="group.id"
                    class="nav-group"
                >
                    <p>{{ group.label }}</p>
                    <template v-for="item in group.items" :key="item.path">
                        <template v-if="item.children">
                            <button class="nav-item nav-parent" :class="{ 'section-active': isSectionActive(item.path) }" :aria-expanded="isSectionOpen(item.path)" :aria-controls="`navigation-${item.path.slice(1)}`" @click="sectionsOpen[item.path] = !isSectionOpen(item.path)">
                                <Icon :name="item.icon" /><span>{{ item.title }}</span><Icon name="chevron" :size="14" class="nav-chevron" :class="{ expanded: isSectionOpen(item.path) }" />
                            </button>
                            <div v-show="isSectionOpen(item.path)" :id="`navigation-${item.path.slice(1)}`" class="nav-children">
                                <RouterLink v-for="child in item.children" :key="child.path" :to="child.path" class="nav-item nav-child" :class="{ selected: isChildSelected(child.path, item) }" :aria-current="(isChildSelected(child.path, item)) ? 'page' : undefined">
                                    <span>{{ child.title }}</span>
                                </RouterLink>
                            </div>
                        </template>
                        <RouterLink v-else :to="item.path" class="nav-item" :class="{ selected: route.path === item.path || route.path.startsWith(item.path + '/') }">
                            <Icon :name="item.icon" /><span>{{ item.title }}</span>
                        </RouterLink>
                    </template>
                </div>
                <div v-if="navigation.shortcuts.length" class="nav-group">
                    <p>常用应用</p>
                    <template v-for="app in navigation.shortcuts" :key="app.slug">
                        <RouterLink v-if="app.manage" :to="app.manage" class="nav-item" :class="{ selected: route.path.startsWith(app.manage) }">
                            <img :src="app.logo" alt="" width="22" height="22" /><span>{{ app.title }}</span>
                        </RouterLink>
                        <a v-else :href="app.url" target="_blank" rel="noopener" class="nav-item">
                            <img :src="app.logo" alt="" width="22" height="22" /><span>{{ app.title }}</span>
                        </a>
                    </template>
                </div>
            </nav>
        </aside>
        <div class="main-shell">
            <header class="topbar">
                <div class="breadcrumb">
                    <button
                        class="icon-button mobile-menu"
                        aria-label="打开导航"
                        @click="mobileOpen = true"
                    >
                        <Icon name="menu" /></button
                    ><span>管理后台</span
                    ><Icon name="chevron" :size="14" /><strong>{{
                        route.meta.title
                    }}</strong>
                </div>
                <div class="topbar-right">
                    <details
                        ref="notificationMenu"
                        class="topbar-menu"
                        @focusout="onMenuFocusOut"
                        @keydown.esc.stop="closeMenu(notificationMenu, true)"
                    >
                        <summary class="icon-button notification-trigger" aria-label="通知" title="通知">
                            <Icon name="bell" :size="19" />
                        </summary>
                        <section class="topbar-menu-panel notification-panel" aria-label="后台通知">
                            <h2>通知</h2>
                            <p class="muted">暂无通知</p>
                        </section>
                    </details>
                    <a class="icon-button" href="/liquid/theme-demo" target="_blank" rel="noopener" aria-label="预览" title="预览">
                        <Icon name="eye" :size="19" />
                    </a>
                    <details
                        ref="accountMenu"
                        class="topbar-menu account-menu"
                        @focusout="onMenuFocusOut"
                        @keydown.esc.stop="closeMenu(accountMenu, true)"
                    >
                        <summary class="user-link">
                            <span class="user-avatar" aria-hidden="true">{{ auth.user.name.slice(0, 1).toUpperCase() }}</span>
                            <span>{{ auth.user.name }}</span>
                            <Icon name="chevron" :size="14" />
                        </summary>
                        <div class="topbar-menu-panel account-menu-panel">
                            <RouterLink to="/settings/account" @click="closeMenu(accountMenu, true)">
                                <Icon name="settings" :size="16" />账号设置
                            </RouterLink>
                            <button type="button" :disabled="loggingOut" @click="logout">
                                <Icon name="logout" :size="16" />退出登录
                            </button>
                        </div>
                    </details>
                </div>
            </header>
            <main class="main-content">
                <p v-if="navigation.error" class="alert error" role="alert">{{ navigation.error }} <button class="text-link" @click="loadNavigation">重试</button></p>
                <div v-if="logoutError" class="alert error" role="alert">
                    {{ logoutError }} <button @click="logout">重试退出</button>
                </div>
                <RouterView :key="route.path" />
            </main>
            <footer class="app-footer">
                <span>Shop Studio</span><span>把时间留给更好的经营。</span>
            </footer>
        </div>
    </div>
</template>
