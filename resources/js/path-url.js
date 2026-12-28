(function () {
    'use strict';

    // A new history entry of Livewire's #[Url] does not keep this key, which shows that the entry is new.
    const MARK = 'pathUrl';

    let pushNext = false;
    let restoring = null;

    // Whether wire:navigate handles a step back or forward right now.
    let isGoingBack = false;

    function findOwner() {
        return window.Livewire.all().find((component) => component.snapshot.memo[MARK]);
    }

    function addressOf(component) {
        const url = new URL(window.location.href);

        url.pathname = component.snapshot.memo[MARK].path;

        return url;
    }

    function isElsewhere(component) {
        return addressOf(component).pathname !== window.location.pathname;
    }

    // wire:navigate goes back to the address in its own state, and new entries copy that state.
    function hasOtherAddress(alpine, url) {
        return Boolean(alpine?.url) && alpine.url !== url.href;
    }

    /** Gives the page the address of the component. */
    function updateAddress() {
        const component = findOwner();

        if (!component || restoring) {
            return;
        }

        const url = addressOf(component);
        const state = { ...window.history.state };
        const isKnown = Boolean(state[MARK]);
        const isMoving = isElsewhere(component);
        const method = isMoving && isKnown && pushNext ? 'pushState' : 'replaceState';

        pushNext = false;

        // Browsers limit how often the history can change.
        if (isKnown && !isMoving && !hasOtherAddress(state.alpine, url)) {
            return;
        }

        if (hasOtherAddress(state.alpine, url)) {
            state.alpine = { ...state.alpine, url: url.href };
        }

        window.history[method]({ ...state, [MARK]: true }, '', url.href);
    }

    /** Gives the component the filters of the address. */
    async function restore(component) {
        const current = { path: window.location.pathname };
        let isFound;

        restoring = current;

        try {
            isFound = await component.$wire.$call('__pathUrl', current.path);
        } catch {
            isFound = false;
        }

        if (restoring !== current) {
            return;
        }

        restoring = null;

        if (findOwner() !== component) {
            return;
        }

        if (isFound === false) {
            window.location.reload();

            return;
        }

        updateAddress();
    }

    function onPopState() {
        const component = findOwner();

        // The page that wire:navigate still loads comes with the right filters.
        if (!component || isGoingBack) {
            return;
        }

        const isLate = restoring && restoring.path !== window.location.pathname;

        if (isLate || (!restoring && isElsewhere(component))) {
            restore(component);
        }
    }

    function onNavigated() {
        const wasGoingBack = isGoingBack;
        const component = findOwner();

        isGoingBack = false;

        // Livewire has to see the event first, so that isGoingBack is known.
        window.addEventListener('popstate', onPopState);

        // The page can still have the filters that the visitor left it with.
        if (component && wasGoingBack && isElsewhere(component)) {
            restore(component);

            return;
        }

        updateAddress();
    }

    function start() {
        window.Livewire.interceptMessage(({ onSuccess }) => {
            onSuccess(({ payload, onRender }) => {
                pushNext ||= Boolean(payload.snapshot.memo[MARK]?.push);

                // #[Url] changes the query in the same step or in a microtask.
                onRender(() => queueMicrotask(updateAddress));
            });
        });

        document.addEventListener('livewire:navigate', ({ detail }) => {
            isGoingBack = detail.history;
        });

        document.addEventListener('livewire:navigated', onNavigated);
    }

    if (window.Livewire) {
        start();
    } else {
        document.addEventListener('livewire:init', start, { once: true });
    }
})();
