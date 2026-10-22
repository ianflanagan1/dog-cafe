import { parameters, setQuery } from './filters.js';

let panel, filterButton, closePanelButton, typesCafes, typesRestaurants, typesBars, openNow;

// onFilterChange(name, checked) is the page's response to a filter being ticked or unticked
export function initPanel(onFilterChange)
{
    panel = document.getElementById('panel');
    filterButton = document.getElementById('filterButton');
    closePanelButton = document.getElementById('closePanelButton');
    typesCafes = document.getElementById('typesCafes');
    typesRestaurants = document.getElementById('typesRestaurants');
    typesBars = document.getElementById('typesBars');
    openNow = document.getElementById('openNow');

    filterButton.addEventListener("click", openPanel);
    closePanelButton.addEventListener("click", closePanel);

    typesCafes.addEventListener('change', (event) => {
        onFilterChange('typesCafes', event.currentTarget.checked);
    });

    typesRestaurants.addEventListener('change', (event) => {
        onFilterChange('typesRestaurants', event.currentTarget.checked);
    });

    typesBars.addEventListener('change', (event) => {
        onFilterChange('typesBars', event.currentTarget.checked);
    });

    openNow.addEventListener('change', (event) => {
        onFilterChange('openNow', event.currentTarget.checked);
    });

    // TODO: check if this might be too early sometimes
    parameters.typesCafes = typesCafes.checked;
    parameters.typesRestaurants = typesRestaurants.checked;
    parameters.typesBars = typesBars.checked;
    parameters.openNow = openNow.checked;

    setQuery();
}

function openPanel()
{
    panel.classList.remove('mobile-hide');
}

export function closePanel()
{
    panel.classList.add('mobile-hide');
}
