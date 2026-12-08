import L from 'leaflet';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';

L.Icon.Default.mergeOptions({
    iconRetinaUrl: markerIcon2x,
    iconUrl: markerIcon,
    shadowUrl: markerShadow,
});

document.querySelectorAll('[data-report-location-map]').forEach((element) => {
    const latitude = Number(element.dataset.latitude);
    const longitude = Number(element.dataset.longitude);
    const validCoordinates = Number.isFinite(latitude)
        && Number.isFinite(longitude)
        && latitude >= -90
        && latitude <= 90
        && longitude >= -180
        && longitude <= 180;

    if (!validCoordinates) {
        return;
    }

    const map = L.map(element, {
        scrollWheelZoom: false,
        zoomControl: true,
    }).setView([latitude, longitude], Number(element.dataset.zoom) || 17);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map);

    const markerLabel = element.dataset.markerLabel ?? '';
    const marker = L.marker([latitude, longitude], {
        alt: markerLabel,
        keyboard: true,
        title: markerLabel,
    }).addTo(map);
    const popupContent = document.createElement('span');
    popupContent.textContent = markerLabel;
    marker.bindPopup(popupContent, { autoPan: false }).openPopup();

    map.whenReady(() => {
        const zoomIn = element.querySelector('.leaflet-control-zoom-in');
        const zoomOut = element.querySelector('.leaflet-control-zoom-out');

        if (zoomIn) {
            zoomIn.title = element.dataset.zoomIn ?? '';
            zoomIn.setAttribute('aria-label', element.dataset.zoomIn ?? '');
        }

        if (zoomOut) {
            zoomOut.title = element.dataset.zoomOut ?? '';
            zoomOut.setAttribute('aria-label', element.dataset.zoomOut ?? '');
        }
    });
});
