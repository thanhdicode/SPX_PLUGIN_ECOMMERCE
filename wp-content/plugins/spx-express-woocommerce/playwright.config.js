const { defineConfig } = require('@playwright/test');
module.exports = defineConfig({ testDir: './tests/e2e', use: { baseURL: process.env.WP_BASE_URL || 'http://localhost:8080' } });
