import { createRouter, createWebHistory } from "vue-router";
import { api } from "./api";
import { auth, checkSession } from "./auth";
import Login from "./views/Login.vue";
import Dashboard from "./views/Dashboard.vue";
import Products from "./views/Products.vue";
import Marketing from "./views/Marketing.vue";
import AccountSettings from "./views/Settings.vue";
import NotFound from "./views/NotFound.vue";

async function requireNews() {
    if (!(await api("/apps")).data.some(app => app.slug === "news" && app.installed && app.enabled !== false))
        return "/apps/marketplace";
}

export const router = createRouter({
    history: createWebHistory("/admin"),
    routes: [
        {
            path: "/login",
            component: Login,
            meta: { title: "登录", public: true },
        },
        { path: "/", component: Dashboard, meta: { title: "工作台" } },
        { path: "/products", component: Products, meta: { title: "商品列表" } },
        { path: "/products/inventory", component: () => import("./views/Inventory.vue"), meta: { title: "库存列表" } },
        { path: "/products/categories", component: () => import("./views/Categories.vue"), meta: { title: "商品分类" } },
        { path: "/products/categories/create", component: () => import("./views/CategoryEditor.vue"), meta: { title: "创建分类" } },
        { path: "/products/categories/:categoryId/edit", component: () => import("./views/CategoryEditor.vue"), meta: { title: "编辑分类" } },
        { path: "/products/:id/edit", component: Products, meta: { title: "编辑商品" } },
        { path: "/products/create", component: Products, meta: { title: "添加商品" } },
        {
            path: "/advanced-styles",
            component: () => import("./views/AdvancedStyles.vue"),
            meta: { title: "高级样式" },
        },
        {
            path: "/advanced-styles/new",
            component: () => import("./views/AdvancedStyleEditor.vue"),
            meta: { title: "创建高级样式" },
        },
        {
            path: "/advanced-styles/:id/edit",
            component: () => import("./views/AdvancedStyleEditor.vue"),
            meta: { title: "编辑高级样式" },
        },
        {
            path: "/marketing",
            component: Marketing,
            meta: { title: "AI 营销" },
        },
        { path: "/orders", component: () => import("./views/OrderSection.vue"), meta: { title: "所有订单", description: "订单列表功能尚未接入。" } },
        { path: "/orders/abandoned", component: () => import("./views/OrderSection.vue"), meta: { title: "弃单管理", description: "弃单管理功能尚未接入。" } },
        { path: "/customers", component: () => import("./views/Customers.vue"), meta: { title: "顾客管理" } },
        { path: "/shop", redirect: "/shop/pages" },
        { path: "/shop/design", component: () => import("./views/ShopSection.vue"), meta: { title: "店铺装修", description: "店铺装修功能尚未接入。" } },
        { path: "/shop/pages", component: () => import("./views/ShopPages.vue"), meta: { title: "页面管理" } },
        { path: "/shop/pages/create/:kind(custom|policy)", component: () => import("./views/ShopPages.vue"), meta: { title: "创建页面" } },
        { path: "/shop/pages/:pageId/edit", component: () => import("./views/ShopPages.vue"), meta: { title: "编辑页面" } },
        { path: "/shop/menus", component: () => import("./views/Menus.vue"), meta: { title: "菜单栏" } },
        {
            path: "/apps/news",
            component: () => import("../../../News/frontend/News.vue"),
            meta: { title: "新闻管理" },
            beforeEnter: requireNews,
        },
        {
            path: "/apps/news/home",
            component: () => import("../../../News/frontend/HomeSettings.vue"),
            meta: { title: "首页配置" },
            beforeEnter: requireNews,
        },
        { path: "/shop/seo", component: () => import("./views/ShopSeo.vue"), meta: { title: "主页SEO" } },
        { path: "/apps", redirect: "/apps/installed" },
        {
            path: "/apps/installed",
            component: () => import("./views/AppCenter.vue"),
            meta: { title: "已安装应用", emptyTitle: "暂无已安装的应用" },
        },
        {
            path: "/apps/marketplace",
            component: () => import("./views/AppCenter.vue"),
            meta: { title: "应用市场", emptyTitle: "暂无可用应用" },
        },
        { path: "/settings", component: () => import("./views/SettingsOverview.vue"), meta: { title: "设置" } },
        { path: "/settings/files", component: () => import("./views/Files.vue"), meta: { title: "文件" } },
        { path: "/settings/account", component: AccountSettings, meta: { title: "账号设置" } },
        {
            path: "/:pathMatch(.*)*",
            component: NotFound,
            meta: { title: "页面不存在" },
        },
    ],
});

router.beforeEach(async (to) => {
    document.title = `${to.meta.title} · Shop Studio`;
    try {
        await checkSession();
    } catch {
        if (!to.meta.public)
            return { path: "/login", query: { connection: "failed" } };
    }
    if (!to.meta.public && !auth.user)
        return { path: "/login", query: { redirect: to.fullPath } };
    if (to.path === "/login" && auth.user) return "/";
});

window.addEventListener("admin:unauthorized", () => {
    const hadSession = auth.user !== null;
    auth.user = null;
    if (hadSession && router.currentRoute.value.path !== "/login") {
        const redirect = router.currentRoute.value.fullPath;
        router.replace({ path: "/login", query: { redirect } });
    }
});
