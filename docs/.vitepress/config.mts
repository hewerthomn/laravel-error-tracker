import { defineConfig } from 'vitepress';

export default defineConfig({
  lang: 'en-US',
  title: 'Laravel Error Tracker',
  description: 'Laravel-first self-hosted error tracking package',
  base: '/',
  cleanUrls: true,
  head: [
    ['link', { rel: 'icon', type: 'image/svg+xml', href: '/favicon.svg' }],
  ],
  themeConfig: {
    siteTitle: 'Laravel Error Tracker',
    nav: [
      { text: 'Guide', link: '/installation' },
      { text: 'GitHub', link: 'https://github.com/hewerthomn/laravel-error-tracker' },
    ],
    sidebar: [
      {
        text: 'Getting started',
        items: [
          { text: 'Overview', link: '/' },
          { text: 'Installation', link: '/installation' },
          { text: 'Basic Setup', link: '/basic-setup' },
          { text: 'Configuration', link: '/configuration' },
          { text: 'Updating', link: '/updating' },
        ],
      },
      {
        text: 'Features',
        items: [
          { text: 'Dashboard', link: '/dashboard' },
          { text: 'Advanced Search', link: '/advanced-search' },
          { text: 'Smart Stack Trace', link: '/smart-stack-trace' },
          { text: 'Feedback', link: '/feedback' },
          { text: 'Notifications', link: '/notifications' },
          { text: 'GitHub Issue Integration', link: '/github-issue-integration' },
          { text: 'Auto Resolve', link: '/auto-resolve' },
        ],
      },
      {
        text: 'Operations',
        items: [
          { text: 'Diagnostics', link: '/diagnostics' },
          { text: 'Demo Data', link: '/demo-data' },
          { text: 'Commands', link: '/commands' },
          { text: 'Security', link: '/security' },
        ],
      },
    ],
    search: {
      provider: 'local',
    },
    socialLinks: [
      { icon: 'github', link: 'https://github.com/hewerthomn/laravel-error-tracker' },
    ],
    editLink: {
      pattern: 'https://github.com/hewerthomn/laravel-error-tracker/edit/main/docs/:path',
      text: 'Edit this page on GitHub',
    },
  },
});
