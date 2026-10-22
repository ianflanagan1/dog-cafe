import { initDropdown } from '../dropdown.js';
import { loadGoogleMaps } from '../googleMaps.js';
import { initSearch } from '../search.js';
import { initFav, initMap } from '../venue.js';

loadGoogleMaps();
initMap();

document.addEventListener('DOMContentLoaded', initDropdown);
document.addEventListener('DOMContentLoaded', () => initSearch('/list'));
document.addEventListener('DOMContentLoaded', initFav);
