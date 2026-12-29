import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import listPlugin from '@fullcalendar/list';

// Only the pages with a calendar load this. The calendar component starts it.
window.FullCalendar = { Calendar, plugins: [dayGridPlugin, listPlugin] };
