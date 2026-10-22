import { initDropdown } from '../dropdown.js';
import { initPaginate, panelCheckbox } from '../paginate.js';
import { initPanel } from '../panel.js';
import { initSearch } from '../search.js';

document.addEventListener('DOMContentLoaded', initDropdown);
document.addEventListener('DOMContentLoaded', () => initSearch('/list'));
document.addEventListener('DOMContentLoaded', () => initPanel(panelCheckbox));
document.addEventListener('DOMContentLoaded', () => {
    const cityUrl = document.getElementById('cityUrlSetter').value;

    initPaginate({
        page: '/list/' + cityUrl,
        data: '/api/v1/search-list/' + cityUrl,
    });
});
