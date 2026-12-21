import TomSelect from 'tom-select';
import { evaluatePasswordStrength, initPasswordStrengthMeters } from './password-strength';
import { TripinMap } from './geospatial';
// [IMPROVISASI - Task 1] Modul grafik analitik dashboard admin (Chart.js)
import { initAdminAnalytics } from './admin-analytics';

window.TomSelect = TomSelect;
window.evaluatePasswordStrength = evaluatePasswordStrength;
window.TripinMap = TripinMap;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordStrengthMeters();
    // [IMPROVISASI - Task 1] Hanya aktif otomatis jika #analyticsSection ada di halaman
    initAdminAnalytics();
});