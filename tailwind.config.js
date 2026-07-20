/** Nutrisia SPK — Tailwind config
 *  Production build: `npm install && npm run build` (Vite).
 *  The same palette is also inlined in resources/views/partials/head.blade.php
 *  so the app renders via the Tailwind Play CDN before you run the build.
 */
export default {
  content: [
    './resources/**/*.blade.php',
    './resources/**/*.js',
  ],
  theme: {
    extend: {
      fontFamily: {
        serif: ["'Cormorant Garamond'", 'serif'],
        sans:  ["'Jost'", 'sans-serif'],
      },
      colors: {
        cream:     '#f7f3ec',
        card:      '#fffdfa',
        cardalt:   '#fbf9f5',
        line:      '#ece5d6',
        linesoft:  '#f3ede0',
        sidebar:   '#2c4650',
        sidebardk: '#233840',
        sbtext:    '#8fa4ad',
        sbbright:  '#f2ede3',
        gold:      '#c8a165',
        golddk:    '#b8935a',
        goldtx:    '#8a6a3f',
        ink:       '#2f3a3f',
        inkdeep:   '#233842',
        muted:     '#8b8578',
        okbg:      '#dcebdc',
        oktx:      '#4e7a58',
        costbg:    '#efe3cf',
        costtx:    '#9a7b4f',
        benbg:     '#dcebe0',
        bentx:     '#4e7a58',
        maroon:    '#a35e5b',
      },
      boxShadow: {
        soft: '0 10px 30px rgba(30,40,45,0.06)',
        pop:  '0 16px 40px rgba(30,40,45,0.16)',
      },
    },
  },
  plugins: [],
};
