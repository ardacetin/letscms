import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';

/** Yerel tasarım kataloğu; müşteri paketinde bu dizin yoktur. */
const catalogue = 'tasarim-kutuphanesi/vite.json';

/** Site anahtarı kabuktan ya da .env içinden gelir. Geçersizse derleme durur. */
function resolveSite(mode) {
    const key = process.env.SITE_KEY ?? loadEnv(mode, process.cwd(), 'SITE_').SITE_KEY;

    if (!key || !/^[a-z0-9]+(-[a-z0-9]+)*$/.test(key)) {
        throw new Error(`SITE_KEY tanımsız veya geçersiz: "${key ?? ''}"`);
    }

    const file = `resources/sites/${key}/site.json`;
    const theme = `resources/sites/${key}/theme.css`;
    const definition = existsSync(file) ? JSON.parse(readFileSync(file, 'utf8')) : {};

    if (definition.key !== key) {
        throw new Error(`"${key}" için ${file} bulunamadı veya anahtarı eşleşmiyor.`);
    }

    if (!existsSync(theme)) {
        throw new Error(`"${key}" için ${theme} bulunamadı.`);
    }

    // Tema ayarlarında adıyla seçilen yazı tipleri (config/designs.php, "fonts").
    const tokens = definition.design?.tokens ?? {};
    const fonts = [...new Set([tokens['font-display'], tokens['font-body']])]
        .filter((font) => font && font !== 'system')
        .map((font) => `resources/css/fonts/${font}.css`);

    const missing = fonts.find((font) => !existsSync(font));

    if (missing) {
        throw new Error(`${file} içinde seçilen yazı tipi yok: ${missing}`);
    }

    return { key, theme, fonts };
}

export default defineConfig(({ mode }) => {
    const site = resolveSite(mode);
    const extra = existsSync(catalogue) ? JSON.parse(readFileSync(catalogue, 'utf8')) : [];

    return {
        plugins: [
            laravel({
                input: [...new Set([site.theme, 'resources/js/site.js', ...site.fonts, ...extra])],
                refresh: ['resources/views/**', `resources/sites/${site.key}/views/**`, 'tasarim-kutuphanesi/views/**'],
            }),
            tailwindcss(),
            {
                // Derlemenin hangi siteye ait olduğu; site:check ve paketleme karşılaştırır.
                name: 'site-stamp',
                apply: 'build',
                closeBundle() {
                    mkdirSync('public/build', { recursive: true });
                    writeFileSync('public/build/site.json', JSON.stringify({ site: site.key }) + '\n');
                },
            },
        ],
    };
});
