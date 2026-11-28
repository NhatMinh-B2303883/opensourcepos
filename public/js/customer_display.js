(() => {
    'use strict';

    const storageKey = 'osposCustomerDisplay';
    const channelPrefix = 'ospos-customer-display:';
    const display = document.getElementById('customer-display-screen');
    if (typeof BroadcastChannel === 'undefined') {
        document.getElementById('open-customer-display')?.setAttribute('disabled', '');
        return;
    }

    if (display) {
        const key = location.hash.slice(1);
        if (!/^[a-f0-9-]{36}$/.test(key)) {
            return;
        }

        const channel = new BroadcastChannel(channelPrefix + key);
        const field = name => document.getElementById('display-' + name);
        const status = field('status');
        let lastMessage;
        let currentSnapshot = '';

        const render = snapshot => {
            const rows = snapshot.items.map(item => {
                const row = document.createElement('tr');
                item.forEach((value, index) => {
                    const cell = row.insertCell();
                    cell.textContent = value;
                    if (index > 0) cell.className = 'text-end';
                });
                return row;
            });
            const taxes = snapshot.taxes.flatMap(([label, value]) => {
                const term = document.createElement('dt');
                term.className = 'col-7';
                term.textContent = label;
                const amount = document.createElement('dd');
                amount.className = 'col-5 text-end mb-0';
                amount.textContent = value;
                return [term, amount];
            });
            field('company').textContent = snapshot.company;
            field('items').replaceChildren(...rows);
            field('taxes').replaceChildren(...taxes);
            field('subtotal').textContent = snapshot.subtotal;
            field('discount').textContent = snapshot.discount;
            field('total').textContent = snapshot.total;
            status.textContent = status.dataset[snapshot.status] ?? status.dataset.waiting;
        };

        channel.onmessage = ({data}) => {
            if (data?.kind !== 'snapshot') return;
            clearTimeout(lastMessage);
            const serialized = JSON.stringify(data.value);
            if (serialized !== currentSnapshot) {
                render(data.value);
                currentSnapshot = serialized;
            }
            lastMessage = setTimeout(() => {
                status.textContent = status.dataset.waiting;
                field('items').replaceChildren();
                field('taxes').replaceChildren();
                for (const key of ['total', 'subtotal', 'discount']) field(key).textContent = '';
                currentSnapshot = '';
                channel.postMessage({kind: 'request'});
            }, 15000);
        };
        channel.postMessage({kind: 'request'});
        addEventListener('pagehide', () => channel.close(), {once: true});
        return;
    }

    const payload = document.getElementById('customer-display-data');
    if (!payload) return;

    const launch = document.getElementById('open-customer-display');
    let key = sessionStorage.getItem(storageKey);
    let publisher;
    const connect = () => {
        const channel = new BroadcastChannel(channelPrefix + key);
        const snapshot = JSON.parse(payload.textContent);
        const publish = () => channel.postMessage({kind: 'snapshot', value: snapshot});
        channel.onmessage = ({data}) => {
            if (data?.kind === 'request') publish();
        };
        publish();
        const heartbeat = setInterval(publish, 3000);
        addEventListener('pagehide', () => {
            clearInterval(heartbeat);
            channel.close();
        }, {once: true});
        return channel;
    };

    if (key) publisher = connect();
    launch?.addEventListener('click', () => {
        if (!key) {
            key = crypto.randomUUID();
            sessionStorage.setItem(storageKey, key);
        }
        publisher ??= connect();
        window.open(launch.dataset.url + '#' + key, '_blank', 'noopener');
    });
})();
