import { existsSync, mkdirSync, readFileSync, writeFileSync } from 'node:fs';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';

/** Site anahtarı kabuktan ya da .env içinden gelir. Geçersizse derleme durur. */
function resolveSite(mode) {
    const key = process.env.SITE_KEY ?? loadEnv(mode, process.cwd(), 'SITE_').SITE_KEY;

    if (!key || !/^[a-z0-9]+(-[a-z0-9]+)*$/.test(key)) {
        throw new Error(`SITE_KEY tanımsız veya geçersiz: "${key ?? ''}"`);
    }

    const definition = `resources/sites/${key}/site.json`;
    const theme = `resources/sites/${key}/theme.css`;

    if (!existsSync(definition) || JSON.parse(readFileSync(definition, 'utf8')).key !== key) {
        throw new Error(`"${key}" için ${definition} bulunamadı veya anahtarı eşleşmiyor.`);
    }

    if (!existsSync(theme)) {
        throw new Error(`"${key}" için ${theme} bulunamadı.`);
    }

    return { key, theme };
}

export default defineConfig(({ mode }) => {
    const site = resolveSite(mode);

    return {
        plugins: [
            laravel({
                input: [site.theme],
                refresh: ['resources/views/**', `resources/sites/${site.key}/views/**`],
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
