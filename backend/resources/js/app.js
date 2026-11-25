import './bootstrap';

import { Chart, registerables } from 'chart.js';
Chart.register(...registerables);
window.Chart = Chart;

import flatpickr from 'flatpickr';
window.flatpickr = flatpickr;

import html2pdf from 'html2pdf.js';
window.html2pdf = html2pdf;
