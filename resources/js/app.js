import TomSelect from 'tom-select';
import { evaluatePasswordStrength, initPasswordStrengthMeters } from './password-strength';
import { TripinMap } from './geospatial';
import { initAdminAnalytics } from './admin-analytics';
import { TripinPexels } from './pexels-lazy';
import { TripinCurrencyInput, initCurrencyInputs } from './currency-input';

window.TomSelect = TomSelect;
window.evaluatePasswordStrength = evaluatePasswordStrength;
window.TripinMap = TripinMap;
window.TripinPexels = TripinPexels;
window.TripinCurrencyInput = TripinCurrencyInput;

document.addEventListener('DOMContentLoaded', () => {
    initPasswordStrengthMeters();
    initAdminAnalytics();
    initCurrencyInputs(document);
    TripinPexels.observe(document);
    TripinPexels.initDestinationGallery(document);
});
