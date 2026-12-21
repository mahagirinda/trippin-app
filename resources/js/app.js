import TomSelect from 'tom-select';
import { evaluatePasswordStrength, initPasswordStrengthMeters } from './password-strength';
import { TripinMap } from './geospatial';

window.TomSelect = TomSelect;
window.evaluatePasswordStrength = evaluatePasswordStrength;
window.TripinMap = TripinMap;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordStrengthMeters();
});
