import { post, del } from './ajax.js';

let map, favButton;
let fav, extId;

export async function initMap()
{
    const { Map } = await google.maps.importLibrary('maps');
    const { AdvancedMarkerElement } = await google.maps.importLibrary('marker');

    let lat = parseFloat(document.getElementById('latSetter').value);
    let lng = parseFloat(document.getElementById('lngSetter').value);

    //history.replaceState(null, null, URL_BASE + query);

    // map
    map = new Map(document.getElementById('map'), {
        zoom: 16,
        center: {
            lat: lat,
            lng: lng,
        },
        disableDefaultUI: true,
        clickableIcons: false,
        mapId: 'dog-cafe-map',  // COUPLED:google-maps-map-id. = js:map.js mapId, google-console:Map ID
    });

    let iconImageSelected = new google.maps.marker.PinElement({
        glyphColor: 'white',
        background: '#ed2020',
        borderColor: 'black',
    });

    let marker = new google.maps.marker.AdvancedMarkerElement({
        map: map,
        position: { lat: lat, lng: lng },
        content: iconImageSelected.element,
        zIndex: 2,
    });
}

export function initFav()
{
    fav = parseInt(document.getElementById('favSetter').value);
    extId = document.getElementById('extIdSetter').value;

    favButton = document.getElementById('favButton');
    favButton.addEventListener('click', clickFav);
}

function clickFav()
{
    if (fav) {
        delFav();

    } else {
        addFav()
    }
}

function addFav()
{
    fav = true;
    favButton.innerHTML = '<img src="/images/core/fav-on.svg" />';

    post(
        '/api/v1/favs',
        {
            ext_id: extId,
        },
    );
}

function delFav()
{
    fav = false;
    favButton.innerHTML = '<img src="/images/core/fav-off.svg" />';

    del('/api/v1/favs/' + extId);
}
