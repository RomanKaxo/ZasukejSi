import './bootstrap';

// Import Swiper bundle with all modules included
import Swiper from 'swiper/bundle';
import 'swiper/css/bundle';

// Bundled rather than pulled from a public CDN at request time: the statistics
// chart is behind a login, and a third-party host is both a dependency the
// site cannot control and one more party seeing who loads the page.
import Chart from 'chart.js/auto';

// Make Swiper globally available and fire a ready event
// so any inline scripts waiting for Swiper can hook in reliably
window.Swiper = Swiper;
// The statistics view looks for window.Chart, as it did with the CDN build.
window.Chart = Chart;
document.dispatchEvent(new CustomEvent('swiper:ready'));

// Note: Alpine is automatically included and started by Livewire 3
// Do NOT import or start Alpine separately to avoid "multiple instances" error

// Keyboard-only focus ring: the CSS in app.css ("Accessibility" block) draws it
// only while this class is set, so a mouse click never paints an outline.
// Typing in a text field does not count (a mouse user clicks in, then types).
const root = document.documentElement;
document.addEventListener('keydown', (e) => {
    const typing = e.target.matches?.('input:not([type=checkbox],[type=radio],[type=file]),textarea,select,[contenteditable]');
    if (e.key === 'Tab' || e.key === 'Escape' || ((e.key === 'Enter' || e.key === ' ') && !typing)) root.classList.add('kbd-nav');
}, true);
document.addEventListener('pointerdown', () => root.classList.remove('kbd-nav'), true);
