#!/usr/bin/env node
/**
 * Guard env saat build di Vercel.
 *
 * Tujuan: membuat salah konfigurasi terlihat di log build (bukan diam-diam
 * jatuh ke SQLite sementara di /tmp). Default hanya WARNING agar deploy tidak
 * terblokir; set ROIS_STRICT_DB_CHECK=1 untuk menjadikannya hard failure.
 */
const isVercel = Boolean(process.env.VERCEL || process.env.VERCEL_ENV) || process.env.CI === '1';

if (!isVercel) {
    process.exit(0);
}

const env = (key) => (process.env[key] ?? '').trim();
const has = (key) => env(key) !== '';

const serverDrivers = ['mysql', 'mariadb', 'pgsql', 'sqlsrv'];
const connection = env('DB_CONNECTION').toLowerCase();
const credentialsPresent = has('DB_HOST') && has('DB_USERNAME') && has('DB_DATABASE');
const usesServerDatabase = serverDrivers.includes(connection) || (connection === '' && credentialsPresent);

const errors = [];
const warnings = [];

if (!usesServerDatabase) {
    errors.push(
        'Database TIDAK persisten: ' +
            (connection === '' ? 'DB_CONNECTION kosong' : `DB_CONNECTION=${connection}`) +
            '. Runtime akan memakai SQLite sementara di /tmp (data hilang saat cold start).\n' +
            '  Set di Vercel: DB_CONNECTION=mysql, DB_HOST, DB_PORT=4000, DB_DATABASE, DB_USERNAME, DB_PASSWORD, MYSQL_ATTR_SSL_CA.',
    );
}

if (usesServerDatabase) {
    ['DB_HOST', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD'].forEach((key) => {
        if (!has(key)) {
            errors.push(`${key} belum diset padahal driver database server aktif.`);
        }
    });
}

const recommended = {
    APP_KEY: 'wajib untuk enkripsi cookie/sesi',
    APP_URL: 'dipakai Telegram webhook & link di notifikasi',
    CRON_SECRET: 'tanpa ini /api/cron/run selalu 403',
    OWNER_USERNAME: 'login dashboard',
    OWNER_PASSWORD: 'login dashboard',
    TELEGRAM_BOT_TOKEN: 'notifikasi & webhook Telegram',
    TELEGRAM_OWNER_CHAT_ID: 'notifikasi & webhook Telegram',
};

Object.entries(recommended).forEach(([key, reason]) => {
    if (!has(key)) {
        warnings.push(`${key} belum diset (${reason}).`);
    }
});

warnings.forEach((message) => console.warn(`[rois-os][env] WARNING: ${message}`));

if (errors.length > 0) {
    const strict = env('ROIS_STRICT_DB_CHECK') === '1';

    errors.forEach((message) => console.error(`[rois-os][env] ${strict ? 'ERROR' : 'WARNING'}: ${message}`));

    if (strict) {
        console.error('[rois-os][env] ROIS_STRICT_DB_CHECK=1 → build dihentikan.');
        process.exit(1);
    }

    console.warn('[rois-os][env] Build dilanjutkan; cek status runtime di /api/health.');
}

process.exit(0);
