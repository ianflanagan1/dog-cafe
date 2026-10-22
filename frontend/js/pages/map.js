import { initDropdown } from '../dropdown.js';
import { loadGoogleMaps } from '../googleMaps.js';
import { initMap, panelCheckbox } from '../map.js';
import { initPanel } from '../panel.js';
import { initSearch } from '../search.js';

loadGoogleMaps();
initMap();

document.addEventListener('DOMContentLoaded', initDropdown);
document.addEventListener('DOMContentLoaded', () => initSearch('/map'));
document.addEventListener('DOMContentLoaded', () => initPanel(panelCheckbox));
