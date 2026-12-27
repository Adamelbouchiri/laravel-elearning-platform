{{--
  FullCalendar with a loading, an empty and an error state. A phone gets a list.
  A click on an event sends "calendar-open" with its details.
--}}
@props(['url', 'key', 'empty', 'details'])
<div x-data="{ state: 'loading' }" x-on:calendar-state.window="state = $event.detail">
    <p role="status" class="muted min-h-7" x-text="{ loading: 'Loading the calendar…', empty: @js($empty) }[state] ?? ''">Loading the calendar…</p>
    <div x-cloak x-show="state === 'error'" role="alert" class="mb-4">
        <p>The calendar did not load. Check your connection and try again.</p>
        <x-button type="button" variant="quiet" class="mt-3" x-on:click="window.calendar ? window.calendar.refetchEvents() : location.reload()">Try again</x-button>
    </div>
    <div id="calendar" class="mt-2"></div>
</div>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.11/index.global.min.js" defer></script>
<script>
    window.addEventListener('load', () => {
        const setState = (state) => window.dispatchEvent(new CustomEvent('calendar-state', { detail: state }));

        if (!window.FullCalendar) {
            return setState('error');
        }

        // A list repeats a long event on every day. Show it once, on its first visible day.
        const once = (event, firstDay) => {
            const dates = { start: new Date(event.start), end: new Date(event.end) };

            if (dates.end - dates.start < 24 * 60 * 60 * 1000) return event;

            return dates.start < firstDay
                ? { ...event, dates, start: firstDay, end: null, allDay: true }
                : { ...event, dates, end: null };
        };

        const phone = window.matchMedia('(max-width: 47.99rem)').matches;

        window.calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
            initialView: phone ? 'listMonth' : 'dayGridMonth',
            headerToolbar: { left: 'title', right: phone ? 'today prev,next' : 'dayGridMonth,listMonth today prev,next' },
            buttonText: { today: 'Today', dayGridMonth: 'Month', listMonth: 'List' },
            height: 'auto',
            firstDay: 1,
            dayMaxEvents: 5,
            lazyFetching: false,
            eventDisplay: 'block',
            allDayText: 'Started',
            displayEventEnd: false,
            eventInteractive: true,
            eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
            noEventsContent: '',
            events: async (range, done, failed) => {
                setState('loading');
                try {
                    const query = new URLSearchParams({ from: range.startStr.slice(0, 10), to: range.endStr.slice(0, 10) });
                    const response = await fetch(`{{ $url }}?${query}`, { headers: { Accept: 'application/json' } });
                    if (!response.ok) throw new Error(`Status ${response.status}`);
                    const events = (await response.json())[@js($key)];
                    done(window.calendar.view.type === 'listMonth' ? events.map((event) => once(event, range.start)) : events);
                    setState(events.length ? 'ready' : 'empty');
                } catch (error) {
                    failed(error);
                    setState('error');
                }
            },
            eventClick: ({ event }) => window.dispatchEvent(new CustomEvent('calendar-open', {
                detail: { start: event.start, end: event.end, ...event.extendedProps.dates, ...event.extendedProps, id: event.id, title: event.title },
            })),
            eventContent: ({ event, view }) => {
                // textContent, never HTML: people choose these names themselves.
                const line = (tag, text) => Object.assign(document.createElement(tag), { textContent: text, className: 'block text-left font-[inherit]' });
                const title = line(view.type === 'listMonth' ? 'button' : 'strong', event.title); // a button takes the focus in the list
                title.classList.replace('font-[inherit]', 'font-bold');

                return { domNodes: [title, line('span', ({!! $details !!})(event))] };
            },
        });
        window.calendar.render();
    });
</script>
