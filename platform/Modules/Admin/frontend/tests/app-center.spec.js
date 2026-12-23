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
    await page.getByRole("button", { name: "安装", exact: true }).click();
    await expect(page.getByRole("status")).toContainText("安装成功");
    await page.getByText("查看已安装应用").click();
    await page.reload();
    await expect(page.getByText("打开应用", { exact: false })).toHaveAttribute("href", app.url);
    page.once("dialog", dialog => dialog.accept());
    await page.getByRole("button", { name: "卸载" }).click();
    await expect(page.getByText("暂无已安装的应用")).toBeVisible();
});
