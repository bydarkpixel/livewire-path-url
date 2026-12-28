import assert from 'node:assert/strict';
import { after, afterEach, before, test } from 'node:test';
import { setTimeout as sleep } from 'node:timers/promises';
import { openPage, startDemo } from './support.js';

let demo;
let page;
let errors;

before(async () => {
    demo = await startDemo();
});

after(() => demo?.stop());

afterEach(async () => {
    await page?.context().close();
});

async function open(path) {
    ({ page, errors } = await openPage(demo, path));
}

/** The address and the component have to agree, and to stay that way. */
async function expectPage(address, state) {
    const expected = { address, state };

    try {
        await page.waitForFunction(
            (wanted) =>
                window.location.pathname + window.location.search === wanted.address &&
                document.querySelector('#state')?.textContent === wanted.state,
            expected,
        );
        await page.waitForLoadState('networkidle');
    } catch {
        // The comparison below shows what is different.
    }

    assert.deepEqual(
        await page.evaluate(() => ({
            address: window.location.pathname + window.location.search,
            state: document.querySelector('#state')?.textContent,
        })),
        expected,
    );
    assert.deepEqual(errors, []);
}

function catalog({ category = '', color = '', number = 1, search = '' } = {}) {
    return `category=${category} color=${color} page=${number} search=${search}`;
}

/** Marks the document, to see whether it was loaded again. */
function mark() {
    return page.evaluate(() => {
        window.isSameDocument = true;
    });
}

function isSameDocument() {
    return page.evaluate(() => window.isSameDocument === true);
}

test('filters change the path, and a reload keeps them', async () => {
    await open('/catalog');
    await expectPage('/catalog', catalog());

    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));

    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.reload();
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.click('#reset');
    await expectPage('/catalog', catalog());
});

test('a direct link opens the filters', async () => {
    await open('/catalog/hats/blue?page=2');

    await expectPage('/catalog/hats/blue?page=2', catalog({ category: 'hats', color: 'blue', number: 2 }));
});

test('a filter without the ones before it gets a placeholder', async () => {
    await open('/catalog');

    await page.click('#blue');
    await expectPage('/catalog/all/blue', catalog({ color: 'blue' }));

    await page.click('#hats');
    await expectPage('/catalog/hats/blue', catalog({ category: 'hats', color: 'blue' }));

    await page.goBack();
    await expectPage('/catalog/all/blue', catalog({ color: 'blue' }));
});

test('back and forward restore the filters without loading the page again', async () => {
    await open('/catalog');
    await mark();

    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.goBack();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.goBack();
    await expectPage('/catalog', catalog());
    await page.goForward();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.goForward();
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    assert.equal(await isSameDocument(), true);
});

test('back and forward work after a reload', async () => {
    await open('/catalog');
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.reload();
    await page.goBack();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.goBack();
    await expectPage('/catalog', catalog());
    await page.goForward();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
});

test('back from another page shows the last filters', async () => {
    await open('/catalog');
    await page.click('#hats');
    await expectPage('/catalog/hats', catalog({ category: 'hats' }));

    await page.click('#plain');
    await expectPage('/plain', 'plain');

    await page.goBack();
    await expectPage('/catalog/hats', catalog({ category: 'hats' }));
    await page.goBack();
    await expectPage('/catalog', catalog());
});

test('the path and the query of Livewire change together', async () => {
    await open('/catalog/shoes');

    await page.click('#page-2');
    await expectPage('/catalog/shoes?page=2', catalog({ category: 'shoes', number: 2 }));

    await page.click('#red');
    await expectPage('/catalog/shoes/red?page=2', catalog({ category: 'shoes', color: 'red', number: 2 }));

    await page.fill('#search', 'boot');
    await expectPage(
        '/catalog/shoes/red?page=2&search=boot',
        catalog({ category: 'shoes', color: 'red', number: 2, search: 'boot' }),
    );

    await page.click('#hats');
    await expectPage('/catalog/hats/red?search=boot', catalog({ category: 'hats', color: 'red', search: 'boot' }));

    await page.goBack();
    await expectPage(
        '/catalog/shoes/red?page=2&search=boot',
        catalog({ category: 'shoes', color: 'red', number: 2, search: 'boot' }),
    );
    await page.goBack();
    await expectPage('/catalog/shoes/red?page=2', catalog({ category: 'shoes', color: 'red', number: 2 }));
    await page.goBack();
    await expectPage('/catalog/shoes?page=2', catalog({ category: 'shoes', number: 2 }));
    await page.goBack();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
});

test('one click that changes the path and the query is one step back', async () => {
    await open('/catalog');

    await page.click('#hats-3');
    await expectPage('/catalog/hats?page=3', catalog({ category: 'hats', number: 3 }));

    await page.goBack();
    await expectPage('/catalog', catalog());
    await page.goForward();
    await expectPage('/catalog/hats?page=3', catalog({ category: 'hats', number: 3 }));
});

test('unrelated query parameters and the hash stay', async () => {
    await open('/catalog?ref=mail#products');

    await page.click('#shoes');
    await expectPage('/catalog/shoes?ref=mail', catalog({ category: 'shoes' }));

    assert.equal(new URL(page.url()).hash, '#products');
});

test('quick clicks end at the last one', async () => {
    await open('/catalog');

    for (const id of ['slow', 'shoes', 'hats', 'red', 'shoes', 'blue']) {
        await page.click(`#${id}`);
    }

    await expectPage('/catalog/shoes/blue', catalog({ category: 'shoes', color: 'blue' }));

    await page.reload();
    await expectPage('/catalog/shoes/blue', catalog({ category: 'shoes', color: 'blue' }));
});

test('quick steps back end at the right filters', async () => {
    await open('/catalog');
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));
    await page.click('#hats');
    await expectPage('/catalog/hats/red', catalog({ category: 'hats', color: 'red' }));

    await page.evaluate(() => {
        window.history.back();
        window.history.back();
    });
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));

    await page.evaluate(() => {
        window.history.back();
        window.history.forward();
        window.history.forward();
    });
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));
});

test('back wins over a click that is still loading', async () => {
    await open('/catalog');
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));

    await page.click('#slow');
    await page.goBack();
    await expectPage('/catalog', catalog());

    await page.goForward();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
});

test('a step back that is still loading does not change the address of the next one', async () => {
    await open('/catalog');
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.route('**/livewire-*/update', async (route) => {
        await sleep(300);
        await route.continue();
    });
    await page.goBack();
    await page.waitForRequest('**/livewire-*/update');
    await page.goBack();
    await page.evaluate(() => {
        window.addresses = [];
        setInterval(() => window.addresses.push(window.location.pathname), 1);
    });

    await expectPage('/catalog', catalog());
    assert.deepEqual(await page.evaluate(() => [...new Set(window.addresses)]), ['/catalog']);
});

test('back to another page after a reload does not ask the component of this page', async () => {
    await open('/tags/new');
    await page.click('#home');
    await expectPage('/', 'home');
    await page.click('#catalog');
    await expectPage('/catalog', catalog());
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.reload();
    await mark();

    const updates = [];

    page.on('request', (request) => request.method() === 'POST' && updates.push(request.url()));
    await page.evaluate(() => window.history.go(-3));

    await expectPage('/tags/new', 'tag=new');
    assert.equal(await isSameDocument(), true);
    assert.deepEqual(updates, []);
});

test('back loads the page again when the request fails', async () => {
    await open('/catalog');
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await mark();

    await page.route('**/livewire-*/update', (route) => route.abort(), { times: 1 });
    await page.goBack();
    await page.waitForFunction(() => window.isSameDocument !== true);
    errors.length = 0;

    await expectPage('/catalog', catalog());
});

test('back to another value of a locked property loads the page again', async () => {
    await open('/team/red');
    await page.click('#blue');
    await expectPage('/team/blue', 'team=blue tab=');
    await page.click('#photos');
    await expectPage('/team/blue/photos', 'team=blue tab=photos');
    await mark();

    await page.goBack();
    await expectPage('/team/blue', 'team=blue tab=');
    assert.equal(await isSameDocument(), true);

    await page.goBack();
    await expectPage('/team/red', 'team=red tab=');
    assert.equal(await isSameDocument(), false);
});

test('letters of every language and signs with a meaning in addresses are safe', async () => {
    const category = 'Černé boty & 50% #1?';

    await open('/catalog');
    await page.click('#unicode');

    const address = `/catalog/${encodeURIComponent(category).replace('%26', '&')}`;

    await expectPage(address, catalog({ category }));
    await page.reload();
    await expectPage(address, catalog({ category }));

    await page.click('#red');
    await expectPage(`${address}/red`, catalog({ category, color: 'red' }));
    await page.goBack();
    await expectPage(address, catalog({ category }));
});

test('a value that no segment can hold leaves the address as it was', async () => {
    await open('/catalog/shoes');

    await page.click('#slash');
    await expectPage('/catalog/shoes', catalog({ category: 'a/b' }));

    await page.click('#hats');
    await expectPage('/catalog/hats', catalog({ category: 'hats' }));
    await page.goBack();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
});

test('the address becomes the short one', async () => {
    await open('/catalog/all');

    await expectPage('/catalog', catalog());
});

test('wire:navigate opens filters, and back returns to them', async () => {
    await open('/');
    await mark();

    await page.click('#hats');
    await expectPage('/catalog/hats/blue?page=2', catalog({ category: 'hats', color: 'blue', number: 2 }));

    await page.click('#navigate-shoes');
    await expectPage('/catalog/shoes/blue', catalog({ category: 'shoes', color: 'blue' }));

    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));

    await page.click('#home');
    await expectPage('/', 'home');

    await page.goBack();
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));
    await page.goBack();
    await expectPage('/catalog/shoes/blue', catalog({ category: 'shoes', color: 'blue' }));
    await page.goBack();
    await expectPage('/catalog/hats/blue?page=2', catalog({ category: 'hats', color: 'blue', number: 2 }));
    await page.goBack();
    await expectPage('/', 'home');
    await page.goForward();
    await expectPage('/catalog/hats/blue?page=2', catalog({ category: 'hats', color: 'blue', number: 2 }));

    assert.equal(await isSameDocument(), true);
});

test('back over several filters after wire:navigate skips to the right ones', async () => {
    await open('/');
    await page.click('#catalog');
    await expectPage('/catalog', catalog());
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#red');
    await expectPage('/catalog/shoes/red', catalog({ category: 'shoes', color: 'red' }));
    await page.click('#home');
    await expectPage('/', 'home');

    await page.evaluate(() => window.history.go(-2));
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.goBack();
    await expectPage('/catalog', catalog());
    await page.goBack();
    await expectPage('/', 'home');
});

test('back works after wire:navigate and a reload', async () => {
    await open('/');
    await page.click('#catalog');
    await expectPage('/catalog', catalog());
    await page.click('#shoes');
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.click('#home');
    await expectPage('/', 'home');

    await page.reload();
    await page.goBack();
    await expectPage('/catalog/shoes', catalog({ category: 'shoes' }));
    await page.goBack();
    await expectPage('/catalog', catalog());
    await page.goBack();
    await expectPage('/', 'home');
});

// Without #[Url] on the page, Livewire does not touch the history on its own.
for (const isReloaded of [false, true]) {
    test(`back works on a page without a query${isReloaded ? ', after a reload' : ''}`, async () => {
        await open('/');
        await page.click('#tags');
        await expectPage('/tags', 'tag=');
        await page.click('#new');
        await expectPage('/tags/new', 'tag=new');
        await page.click('#old');
        await expectPage('/tags/old', 'tag=old');
        await page.click('#home');
        await expectPage('/', 'home');

        if (isReloaded) {
            await page.reload();
        }

        await page.evaluate(() => window.history.go(-2));
        await expectPage('/tags/new', 'tag=new');
        await page.goForward();
        await expectPage('/tags/old', 'tag=old');
        await page.goBack();
        await expectPage('/tags/new', 'tag=new');
        await page.goBack();
        await expectPage('/tags', 'tag=');
        await page.goBack();
        await expectPage('/', 'home');
    });
}

test('filters without history replace the address', async () => {
    await open('/');
    await page.goto('/de/shelf/any');
    await expectPage('/de/shelf/any', 'size= row=1');

    await page.click('#row-5');
    await expectPage('/de/shelf/any/5', 'size= row=5');
    await page.click('#large');
    await expectPage('/de/shelf/2/5', 'size=2 row=5');

    await page.goBack();
    await expectPage('/', 'home');
    await page.goForward();
    await expectPage('/de/shelf/2/5', 'size=2 row=5');
});

for (const name of ['lazy', 'shop']) {
    test(`filters work in a component on the page /${name}`, async () => {
        await open(`/${name}/all/red`);
        await expectPage(`/${name}/all/red`, catalog({ color: 'red' }));

        await page.click('#hats');
        await expectPage(`/${name}/hats/red`, catalog({ category: 'hats', color: 'red' }));
        await page.goBack();
        await expectPage(`/${name}/all/red`, catalog({ color: 'red' }));
        await page.goForward();
        await expectPage(`/${name}/hats/red`, catalog({ category: 'hats', color: 'red' }));
    });
}
