import { existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import tailwindcss from '@tailwindcss/vite';
import laravel from 'laravel-vite-plugin';
import { defineConfig, loadEnv } from 'vite';

/** Panelden sonradan açılabilen her yazı tipi, araç ve ekran pakete girer; sunucuda derleme gerekmez. */
const files = (directory) => readdirSync(directory).filter((file) => /\.(css|js)$/.test(file)).map((file) => `${directory}/${file}`);
const shared = ['resources/js/site.js', ...['resources/css/fonts', 'resources/css/tools', 'resources/js/tools', 'resources/panel', 'resources/library'].flatMap(files)];

/** Kurgusal kimliklerin stili; dağıtım paketinde bu dizin yoktur. */
const fictional = 'tasarim-kutuphanesi/onizleme.css';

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

    return { key, theme };
}

export default defineConfig(({ mode }) => {
    const site = resolveSite(mode);

    return {
        plugins: [
            laravel({
                input: [site.theme, ...shared, ...(existsSync(fictional) ? [fictional] : [])],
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
