import TomSelect from 'tom-select';
import { evaluatePasswordStrength, initPasswordStrengthMeters } from './password-strength';
import { TripinMap } from './geospatial';
import { initAdminAnalytics } from './admin-analytics';

window.TomSelect = TomSelect;
window.evaluatePasswordStrength = evaluatePasswordStrength;
window.TripinMap = TripinMap;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordStrengthMeters();
    initAdminAnalytics();
});
