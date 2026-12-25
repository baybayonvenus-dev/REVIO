import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../assets/prefer-domain.js', import.meta.url), 'utf8');
for (const mode of ['ready', 'dns', 'timeout', 'input', 'wrong-site', '503', 'custom', 'preview']) {
    test('preferred domain: ' + mode, async () => {
        const host = ({custom: 'www.reviocse.tech', preview: 'revio-test.vercel.app'})[mode] || 'revio-brown-nu.vercel.app';
        const location = new URL('https://' + host + '/features?q=a#faq');
        const window = Object.assign(new EventTarget(), {AbortController});
        let destination, calls = 0, timeout;
        location.replace = url => destination = url;
        const fetch = async (url, options) => {
            calls++;
            if (mode === 'dns') throw new TypeError('DNS');
            if (mode === 'timeout') timeout();
            if (mode === 'input') window.dispatchEvent(new Event('input'));
            return {ok: mode !== '503', headers: new Headers(mode === 'wrong-site' ? {} : {'X-Revio-Ready':'1'})};
        };
        runInNewContext(script, {location, window, URL, AbortController, fetch, setTimeout: f => timeout = f, clearTimeout});
        await new Promise(resolve => setImmediate(resolve));
        assert.equal(calls, ['custom', 'preview'].includes(mode) ? 0 : 1);
        assert.equal(destination, mode === 'ready' ? 'https://www.reviocse.tech/features?q=a#faq' : undefined);
    });
}
