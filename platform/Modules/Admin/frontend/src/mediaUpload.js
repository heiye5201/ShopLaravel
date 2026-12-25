import { api } from "./api";

const chunkSize = 768 * 1024;

// getRandomValues also works on local HTTP development domains.
function uploadId() {
    const bytes = crypto.getRandomValues(new Uint8Array(16));
    bytes[6] = (bytes[6] & 15) | 64;
    bytes[8] = (bytes[8] & 63) | 128;
    return Array.from(bytes, (byte, i) =>
        ([4, 6, 8, 10].includes(i) ? "-" : "") + byte.toString(16).padStart(2, "0")
    ).join("");
}

export async function uploadMedia({ file, url, type, group }, progress) {
    if (url) {
        return api("/files/url", { method: "POST", body: { url, type, group_id: group || null } });
    }
    if (!file.size || file.size > 100 * 1024 * 1024) throw new Error("文件不能为空，最大支持 100 MB。");
    const id = uploadId();
    const split = file.size > chunkSize;
    for (let offset = 0; offset < file.size; offset += chunkSize) {
        const part = file.slice(offset, offset + chunkSize);
        const body = new FormData();
        body.append("type", type);
        if (group) body.append("group_id", group);
        if (split) {
            body.append("chunk", part, "chunk.bin");
            body.append("upload", id);
            body.append("offset", offset);
            body.append("total", file.size);
            body.append("name", file.name);
        } else {
            body.append("file", file);
        }
        const result = await api(split ? "/files/chunks" : "/files", {
            method: "POST", body,
            onProgress: ratio => progress(Math.floor(99 * (offset + part.size * ratio) / file.size)),
        });
        if (offset + part.size === file.size) return result;
    }
}
