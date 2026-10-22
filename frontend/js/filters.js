// The venue filters chosen in the panel, and the query string they make, shared by the page's modules
export const parameters = {};
export let query = '';

export function setQuery()
{
    let segments = [];
    let types = [];

    if (parameters.typesCafes) {
        types.push('cafe');
    }

    if (parameters.typesRestaurants) {
        types.push('restaurant');
    }

    if (parameters.typesBars) {
        types.push('bar');
    }

    if (types.length > 0 && types.length < 3) {
        segments.push('types=' + types.join());
    }

    if (parameters.openNow) {
        segments.push('open_now');
    }

    if (segments.length) {
        query = '?' + segments.join('&');
    } else {
        query = '';
    }
}
