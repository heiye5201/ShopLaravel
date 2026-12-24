import { test, expect } from "@playwright/test";
import { defaultNavigation } from "../src/navigation.js";

test("应用市场安装新闻后可管理草稿并发布", async ({ page }) => {
    const app = { title: "新闻管理", slug: "news", installed: false, url: "/news", manage: "/apps/news" };
    const articles = [];
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const path = new URL(request.url()).pathname.replace("/api/v1/admin", "");
        const reply = json => route.fulfill({ json });
        if (path === "/me") return reply({ data: { id: 1, name: "管理员" } });
        if (path === "/navigation") return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === "/csrf") return reply({ token: "test-token" });
        if (path === "/apps") return reply({ data: [app] });
        if (path === "/apps/news") {
            app.installed = request.postDataJSON().installed;
            return reply({ data: [app] });
        }
        if (path.startsWith("/apps/news/articles")) {
            if (request.method() === "GET")
                return reply({ data: path.endsWith("/1") ? articles[0] : articles, last_page: 1 });
            const data = request.postDataJSON();
            articles[0] = { ...data, id: 1, published_at: data.published ? new Date().toISOString() : null };
            return reply({ data: articles[0] });
        }
        return route.fulfill({ status: 404 });
    });
    await page.goto("/admin/apps/news");
    await expect(page).toHaveURL(/apps\/marketplace$/);
    await page.getByRole("article").getByRole("button").click();
    await page.getByRole("button", { name: "安装", exact: true }).click();
    await page.getByRole("navigation", { name: "应用视图" }).getByText("已安装应用").click();
    await page.getByText("管理新闻").click();
    await page.getByRole("button", { name: "创建新闻" }).click();
    await page.getByLabel("新闻标题").fill("城市新发现");
    await page.getByLabel("栏目", { exact: true }).fill("城市");
    await page.getByLabel("摘要").fill("摘要测试");
    await page.getByLabel("新闻正文").fill("文章内容");
    await page.getByRole("button", { name: "保存草稿" }).click();
    await expect(page.getByRole("row").last()).toContainText("草稿");
    await page.getByRole("button", { name: "编辑", exact: true }).click();
    await expect(page.getByLabel("新闻正文")).toContainText("文章内容");
    await page.getByRole("button", { name: "发布新闻" }).click();
    await expect(page.getByRole("row").last()).toContainText("已发布");
});

test("首页配置支持选择头条、排序、隐藏板块和刷新回填", async ({ page }) => {
    const defaults = {
        blocks: ["lead", "apps", "features"], lead_id: null, pick_ids: [], show_picks: true,
        lead_title: "封面故事", picks_title: "编辑精选", features_title: "图文专栏", limit: 9, sections: [],
    };
    const articles = [{ id: 1, title: "海岸", section: "旅行" }, { id: 2, title: "长椅", section: "城市" }];
    let data = defaults;
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const path = new URL(request.url()).pathname.replace("/api/v1/admin", "");
        const reply = json => route.fulfill({ json });
        if (path === "/me") return reply({ data: { id: 1, name: "管理员" } });
        if (path === "/navigation") return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === "/csrf") return reply({ token: "test-token" });
        if (path === "/apps") return reply({ data: [{ slug: "news", installed: true }] });
        if (path === "/apps/news/articles") return reply({ data: articles });
        if (path === "/apps/news/home") {
            if (request.method() === "PUT") data = request.postDataJSON();
            return reply({ data, defaults, articles });
        }
        return route.fulfill({ status: 404 });
    });
    await page.goto("/admin/apps/news");
    const settings = page.getByRole("link", { name: "首页配置" });
    const create = page.getByRole("button", { name: "创建新闻" });
    await expect(settings).toBeVisible();
    const left = await settings.boundingBox();
    const right = await create.boundingBox();
    expect(Math.abs(left.y - right.y)).toBeLessThan(3);
    expect(right.x - left.x - left.width).toBeGreaterThan(0);
    expect(right.x - left.x - left.width).toBeLessThanOrEqual(16);
    await settings.click();
    await page.getByLabel("头条文章").selectOption("2");
    await page.getByLabel("添加精选文章").selectOption("1");
    await page.getByRole("button", { name: "下移" }).first().click();
    await page.getByRole("checkbox", { name: "图文专栏" }).uncheck();
    await page.getByRole("checkbox", { name: "城市" }).check();
    await page.getByRole("button", { name: "保存配置" }).click();
    await expect(page.getByText("首页配置已保存。")).toBeVisible();
    expect(data.blocks).toEqual(["apps", "lead"]);
    expect(data.pick_ids).toEqual([1]);
    expect(data.sections).toEqual(["城市"]);
    await page.reload();
    await expect(page.getByLabel("头条文章")).toHaveValue("2");
    await expect(page.getByRole("checkbox", { name: "图文专栏" })).not.toBeChecked();
});
