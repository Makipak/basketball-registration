/**
 * Salin teks ke clipboard. Memakai Clipboard API bila tersedia (HTTPS/localhost),
 * dengan fallback execCommand untuk http non-localhost (mis. 192.168.x.x).
 */
export async function copyText(text: string): Promise<boolean> {
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return true;
        }
    } catch {
        // lanjut ke fallback
    }

    try {
        const el = document.createElement('textarea');
        el.value = text;
        el.style.position = 'fixed';
        el.style.opacity = '0';
        document.body.appendChild(el);
        el.select();
        const ok = document.execCommand('copy');
        document.body.removeChild(el);
        return ok;
    } catch {
        return false;
    }
}
