import TomSelect from 'tom-select';
import { evaluatePasswordStrength, initPasswordStrengthMeters } from './password-strength';

window.TomSelect = TomSelect;
window.evaluatePasswordStrength = evaluatePasswordStrength;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordStrengthMeters();
});
