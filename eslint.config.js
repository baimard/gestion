const globals = require('globals');

module.exports = [
    {
        files: ['src/js/**/*.js'],
        languageOptions: {
            ecmaVersion: 'latest',
            sourceType: 'module',
            globals: {
                ...globals.browser,
                OC: 'readonly',
                OCA: 'readonly',
                t: 'readonly',
            },
        },
        rules: {
            'no-undef': 'error',
            'no-unused-vars': ['error', { argsIgnorePattern: '^_' }],
            'no-restricted-properties': ['error', {
                property: 'innerHTML',
                message: 'Use textContent for text and append or replaceChildren for DOM nodes.',
            }],
        },
    },
];
