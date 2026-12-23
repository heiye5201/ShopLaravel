import { test, expect } from "@playwright/test";
import { defaultNavigation } from "../src/navigation.js";

test("页面创建、标签分类、编辑、刷新回填与失败后保留输入", async ({ page }) => {
    const records = [];
    let failSave = false;
    await page.route("**/api/v1/admin/**", async route => {
        const request = route.request();
        const path = new URL(request.url()).pathname.replace('/api/v1/admin', '');
        const reply = (data, status = 200) => route.fulfill({ status, contentType: 'application/json', body: JSON.stringify(data) });
        if (path === '/me') return reply({ data: { id: 1, name: '管理员', email: 'owner@example.com' } });
        if (path === '/navigation') return reply({ data: defaultNavigation, defaults: defaultNavigation });
        if (path === '/csrf') return reply({ token: 'test-token' });
        if (path === '/shop/pages' && request.method() === 'GET') return reply({ data: records });
        if (path.startsWith('/shop/pages') && ['POST', 'PATCH'].includes(request.method())) {
            if (failSave) return reply({ message: '保存失败，请重试' }, 422);
            const body = request.postDataJSON();
            const id = request.method() === 'POST' ? records.length + 1 : Number(path.split('/').at(-1));
            const record = { ...body, id, updated_at: '2026-11-04T08:00:00Z' };
            const index = records.findIndex(item => item.id === id);
            if (index < 0) records.push(record); else records[index] = record;
            return reply({ data: record }, request.method() === 'POST' ? 201 : 200);
        }
        return reply({ message: 'Not found' }, 404);
    });
    await page.goto('/admin/shop/pages');
    await page.getByRole('button', { name: '创建自定义页面', exact: true }).click();
    await page.getByLabel('标题', { exact: true }).fill('关于我们');
    await page.getByLabel('状态', { exact: true }).selectOption('published');
    await page.getByLabel('内容', { exact: true }).evaluate(element => {
        element.innerHTML = '<h2>品牌故事</h2><p><strong>精心设计</strong></p>';
        element.dispatchEvent(new Event('input', { bubbles: true }));
    });
    await page.getByRole('button', { name: '保存', exact: true }).click();
    await expect(page.getByRole('tab', { name: '自定义页面', exact: true })).toHaveAttribute('aria-selected', 'true');
    await expect(page.getByRole('row').filter({ hasText: '关于我们' })).toContainText('已发布');
    await page.getByRole('button', { name: '关于我们', exact: true }).click();
    await expect(page.getByLabel('内容', { exact: true }).locator('h2')).toHaveText('品牌故事');
    await expect(page.getByLabel('内容', { exact: true }).locator('strong')).toHaveText('精心设计');
    await page.getByRole('button', { name: '取消', exact: true }).click();
    await page.getByRole('button', { name: '创建政策条款', exact: true }).click();
    await page.getByLabel('条款类型', { exact: true }).selectOption('refund');
    await page.getByLabel('条款名称', { exact: true }).fill('退货退款说明');
    await page.getByLabel('内容', { exact: true }).fill('退款流程');
    failSave = true;
    await page.getByRole('button', { name: '保存', exact: true }).click();
    await expect(page.getByRole('alert')).toContainText('保存失败');
    await expect(page.getByLabel('条款名称', { exact: true })).toHaveValue('退货退款说明');
    failSave = false;
    await page.getByRole('button', { name: '保存', exact: true }).click();
    await expect(page.getByRole('tab', { name: '政策条款页', exact: true })).toHaveAttribute('aria-selected', 'true');
    await expect(page.getByRole('row').filter({ hasText: '退货退款说明' })).toContainText('退款政策');
    await expect(page.getByRole('button', { name: '关于我们', exact: true })).not.toBeVisible();
    await page.getByRole('button', { name: '编辑', exact: true }).click();
    await expect(page.getByLabel('内容', { exact: true })).toHaveText('退款流程');
    await page.getByLabel('内容', { exact: true }).fill('更新的退款流程');
    await page.getByRole('button', { name: '保存', exact: true }).click();
    await expect(page.getByRole('status')).toContainText('政策条款已保存');
    await page.reload();
    await page.getByRole('tab', { name: '政策条款页', exact: true }).click();
    await page.getByRole('button', { name: '编辑', exact: true }).click();
    await expect(page.getByLabel('内容', { exact: true })).toHaveText('更新的退款流程');
    await page.getByRole('button', { name: '取消', exact: true }).click();
    await expect(page.getByRole('tab', { name: '政策条款页', exact: true })).toBeVisible();

    const returnViaMenu = async () => {
        const open = page.getByRole('button', { name: '打开导航', exact: true });
        if (await open.isVisible()) await open.click();
        await page.getByRole('navigation', { name: '后台栏目' }).getByRole('link', { name: '页面管理', exact: true }).click();
        await expect(page).toHaveURL(/\/admin\/shop\/pages$/);
        await expect(page.getByRole('tab', { name: '自定义页面', exact: true })).toBeVisible();
        await expect(page.getByRole('textbox', { name: '内容', exact: true })).not.toBeVisible();
    };
    for (const [name, kind] of [['创建自定义页面', 'custom'], ['创建政策条款', 'policy']]) {
        await page.getByRole('button', { name, exact: true }).click();
        await expect(page).toHaveURL(new RegExp(`/shop/pages/create/${kind}$`));
        await expect(page.getByRole('textbox', { name: '内容', exact: true })).toBeVisible();
        await returnViaMenu();
    }
    await page.getByRole('button', { name: '关于我们', exact: true }).click();
    await expect(page).toHaveURL(/\/shop\/pages\/1\/edit$/);
    await page.reload();
    await expect(page.getByLabel('内容', { exact: true }).locator('h2')).toHaveText('品牌故事');
    await returnViaMenu();
    await page.getByRole('tab', { name: '政策条款页', exact: true }).click();
    await page.getByRole('button', { name: '编辑', exact: true }).click();
    await expect(page).toHaveURL(/\/shop\/pages\/2\/edit$/);
    await returnViaMenu();
});
