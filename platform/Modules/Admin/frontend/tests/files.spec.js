import { test, expect } from "@playwright/test";
import { defaultNavigation } from "../src/navigation.js";

test("设置文件库支持筛选、预览、移动、异步分片上传与重试", async ({ page }, info) => {
    const rows = ["海岸.jpg", "灯塔.jpg", "夏日海湾.mp4"].map((name, i) => ({
        id: i+1, name, url: "/images/journal/rail.svg", type: i === 2 ? "video" : "image",
        size: 936827, created_at: "2026-12-25T02:11:00Z", group_id: null,
    }));
    let groups = [];
    let attempts = 0, chunks = 0;
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const url = new URL(request.url());
        const path = url.pathname.replace("/api/v1/admin", "");
        const reply = (json, status = 200) => route.fulfill({ json, status });
        if (path === "/me") return reply({ data: { id: 1, name: "管理员" } });
        if (path === "/navigation") return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === "/csrf") return reply({ token: "token" });
        if (path === "/files/groups") {
            groups = [{ id: 1, name: request.postDataJSON().name, count: 0 }];
            return reply({ data: groups[0] });
        }
        if (path === "/files/group") {
            rows[0].group_id = request.postDataJSON().group_id;
            return reply({});
        }
        if (path === "/files/url") {
            expect(request.postDataJSON()).toEqual({ url: "https://example.org/pic.jpg", type: "image", group_id: 1 });
            return reply({ duplicate: true, data: rows[0] });
        }
        if (path === "/files/chunks") {
            chunks++;
            return reply({ received: true });
        }
        if (path === "/files" && request.method() === "POST") {
            attempts++;
            if (attempts === 1) return reply({ message: "上传失败" }, 422);
            rows.push({ ...rows[1], id: 4, name: "新图.png" });
            return reply({ data: rows[3] }, 201);
        }
        if (path === "/files") {
            const params = url.searchParams;
            const data = rows.filter(row => row.name.includes(params.get("search")) &&
                (!params.get("group") || row.group_id === Number(params.get("group"))));
            return reply({ data, meta: { total: data.length, page: 1, last: 1 }, groups,
                summary: { count: rows.length, used: 2810481, free: 500000000, ungrouped: rows.length } });
        }
        return reply({}, 404);
    });
    await page.goto("/admin/settings");
    await page.getByRole("link", { name: /文件.*管理您上传/ }).click();
    await expect(page.getByRole("row")).toHaveCount(4);
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBeTruthy();
    await page.screenshot({ path: info.outputPath("files.png"), fullPage: true });
    await page.getByLabel("搜索文件").fill("海岸");
    await expect(page.getByRole("row")).toHaveCount(2);
    await page.getByLabel("预览 海岸.jpg").click();
    await expect(page.getByRole("dialog")).toBeVisible();
    await page.getByLabel("关闭预览").click();
    await page.getByLabel("搜索文件").clear();
    await expect(page.getByRole("row")).toHaveCount(4);
    await page.getByRole("button", { name: "添加分组" }).click();
    await page.getByLabel("分组名称", { exact: true }).fill("风景");
    await page.getByRole("button", { name: "确定" }).click();
    await expect(page.getByRole("heading", { name: "风景" })).toBeVisible();
    await page.getByRole("button", { name: /全部/ }).click();
    await page.getByLabel("选择 海岸.jpg").check();
    await page.getByLabel("目标分组").selectOption("1");
    await page.getByRole("button", { name: "移动" }).click();
    await expect(page.getByText("分组已更新。")).toBeVisible();
    const upload = page.getByRole("button", { name: "上传文件", exact: true });
    const dialog = page.getByRole("dialog", { name: "上传文件" });
    await upload.click();
    await expect(dialog.getByRole("radio", { name: "图片" })).toBeChecked();
    await expect(dialog.getByRole("radio", { name: "本地上传" })).toBeChecked();
    await dialog.screenshot({ path: info.outputPath("upload.png") });
    await dialog.getByLabel("选择文件").setInputFiles([
        { name: "新图.png", mimeType: "image/png", buffer: Buffer.from("test") },
    ]);
    await upload.click();
    await dialog.getByLabel("视频").check();
    await dialog.getByLabel("选择文件").setInputFiles([
        { name: "大视频.mp4", mimeType: "video/mp4", buffer: Buffer.alloc(2000000) },
    ]);
    await expect(page.getByText("上传失败", { exact: true })).toBeVisible();
    await page.getByRole("button", { name: "重试" }).click();
    await expect(page.getByText("已完成 100%")).toHaveCount(2);
    expect(chunks).toBe(3);
    await upload.click();
    await dialog.getByLabel("URL 添加").check();
    await dialog.getByLabel("选择分组").selectOption("1");
    await dialog.getByLabel("文件 URL").fill("https://example.org/pic.jpg");
    await dialog.getByRole("button", { name: "添加到文件库" }).click();
    await expect(page.getByText(/重复素材，已跳过/)).toBeVisible();
    await expect(page.getByRole("button", { name: "新图.png", exact: true })).toBeVisible();
});
