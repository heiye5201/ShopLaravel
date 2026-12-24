import { test, expect } from "@playwright/test";
import { defaultNavigation } from "../src/navigation.js";

test("市场安装、已安装列表、打开入口和卸载", async ({ page }) => {
    const app = { title: "钢铁前线 · 坦克大战", slug: "tank-battle", url: "/apps/tank-battle/play", installed: false };
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const path = new URL(request.url()).pathname.replace("/api/v1/admin", "");
        const reply = json => route.fulfill({ json });
        if (path === "/me") return reply({ data: { id: 1, name: "管理员" } });
        if (path === "/navigation") return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === "/csrf") return reply({ token: "test-token" });
        if (path === "/apps") return reply({ data: [app] });
        if (path === "/apps/tank-battle" && request.method() === "PUT") {
            app.installed = request.postDataJSON().installed;
            return reply({ data: [app] });
        }
        return route.fulfill({ status: 404 });
    });
    await page.goto("/admin/apps/marketplace");
    await page.getByRole("article").getByRole("button").click();
    await page.getByRole("button", { name: "安装", exact: true }).click();
    await expect(page.getByRole("status")).toContainText("安装成功");
    await page.getByRole("navigation", { name: "应用视图" }).getByText("已安装应用").click();
    await expect(page.getByRole("navigation", { name: "应用视图" }).locator('[aria-current="page"]').filter({ hasText: "已安装应用" })).toBeVisible();
    await page.reload();
    await expect(page.getByText("打开应用", { exact: false })).toHaveAttribute("href", app.url);
    page.once("dialog", dialog => dialog.accept());
    await page.getByRole("button", { name: "删除" }).click();
    await expect(page.getByText("暂无已安装的应用")).toBeVisible();
});

test("应用图标、分类搜索、切换视图和快捷操作", async ({ page }) => {
    const apps = [
        { slug: "news", title: "新闻管理", installed: true, enabled: true, category: "内容", logo: "/images/apps/news.svg", manage: "/apps/news", url: "/news", description: "创建、编辑和发布新闻，管理首页头条、精选文章与栏目。" },
        { slug: "tank-battle", title: "钢铁前线 · 坦克大战", installed: true, enabled: true, category: "游戏", logo: "/images/apps/tank-battle.svg", url: "/apps/tank-battle/play", description: "驾驶坦克穿越三张战场，拾取补给，击毁 12 辆敌方坦克。" },
    ];
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const path = new URL(request.url()).pathname.replace("/api/v1/admin", "");
        const reply = json => route.fulfill({ json });
        if (path === "/me") return reply({ data: { id: 1, name: "管理员" } });
        if (path === "/navigation") return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === "/csrf") return reply({ token: "test-token" });
        if (path === "/apps/news" && request.method() === "PATCH") Object.assign(apps[0], request.postDataJSON());
        return reply({ data: apps });
    });
    apps[0].hot_rank = 1;
    apps[1].hot_rank = 2;
    await page.goto("/admin/apps/marketplace");
    const market = page.getByRole("article");
    await expect(market.first()).toContainText("新闻管理");
    await expect(market.getByText("已安装", { exact: true })).toHaveCount(2);
    await expect(market.getByRole("switch")).toHaveCount(0);
    await expect(page.getByLabel("应用排序")).toHaveValue("hot");
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    const first = await market.first().boundingBox();
    const second = await market.last().boundingBox();
    if (page.viewportSize().width < 640) {
        expect(second.y).toBeGreaterThanOrEqual(first.y + first.height);
    } else {
        expect(second.y).toBe(first.y);
        expect(first.width).toBeLessThan(page.viewportSize().width / 3);
    }
    await page.screenshot({ path: test.info().outputPath("market.png") });
    await page.getByLabel("应用排序").selectOption("name");
    await expect(market.first()).toContainText("坦克大战");
    await market.first().getByRole("button").click();
    await expect(page.getByRole("dialog").getByRole("link")).toHaveAttribute("href", apps[1].url);
    await page.keyboard.press("Escape");
    await page.getByRole("navigation", { name: "应用视图" }).getByText("已安装应用").click();
    const cards = page.getByRole("article");
    await expect(cards).toHaveCount(2);
    await expect(cards.first().locator("img")).toHaveAttribute("src", apps[0].logo);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    await page.getByLabel("搜索应用").fill("坦克");
    await expect(cards).toHaveCount(1);
    await page.getByLabel("搜索应用").clear();
    await page.getByLabel("应用分类").selectOption("内容");
    await expect(cards).toHaveCount(1);
    await page.getByRole("button", { name: "切换列表视图" }).click();
    await cards.getByText("固定到导航栏").click();
    await expect(cards.getByText("取消固定")).toBeVisible();
    await cards.getByText("置顶", { exact: true }).click();
    await expect(cards.getByText("取消置顶")).toBeVisible();
    await cards.getByRole("switch").click();
    await expect(cards.getByRole("switch")).not.toBeChecked();
    await expect(cards.getByText("管理新闻")).toHaveCount(0);
});
