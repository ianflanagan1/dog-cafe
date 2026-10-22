import { initDropdown } from '../dropdown.js';
import { initPaginate } from '../paginate.js';

document.addEventListener('DOMContentLoaded', initDropdown);
document.addEventListener('DOMContentLoaded', () => initPaginate({
    page: '/favs',
    data: '/api/v1/search-favs',
}));
