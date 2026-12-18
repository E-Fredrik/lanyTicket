const list = document.getElementById('bookings');

if (list) {
    liveBookings(list);
}

async function liveBookings(list) {
    const { createClient } = await import('@supabase/supabase-js');
    const { url, key, user, tokenUrl } = list.dataset;

    const supabase = createClient(url, key, {
        accessToken: async () => {
            const response = await fetch(tokenUrl, { headers: { Accept: 'application/json' } });

            return response.ok ? (await response.json()).token : null;
        },
    });

    // Re-render from the server instead of building rows here, so there is one template.
    const refresh = async () => {
        const response = await fetch(window.location.href);

        if (response.redirected) {
            window.location.href = response.url;
            return;
        }

        if (response.ok) {
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            list.replaceChildren(...page.getElementById('bookings').childNodes);
        }
    };

    await supabase.realtime.setAuth();

    supabase
        .channel('bookings')
        .on('postgres_changes', { event: '*', schema: 'public', table: 'bookings', filter: `user_id=eq.${user}` }, refresh)
        // Also covers anything booked between page load and subscribing, or during a reconnect.
        .subscribe((status) => status === 'SUBSCRIBED' && refresh());
}
