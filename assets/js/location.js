
let userLocation = null;
let map = null;
let marker = null;
let autocomplete = null;

function initLocation() {
    userLocation = Storage.get(APP_CONFIG.storageKeys.LOCATION, {
        city: APP_CONFIG.defaultLocation.city,
        address: '',
        lat: APP_CONFIG.defaultLocation.lat,
        lng: APP_CONFIG.defaultLocation.lng,
        deliveryName: '',
        deliveryPhone: '',
        instructions: ''
    });
    updateLocationDisplay();
}

function initMap() {
    const defaultLocation = {
        lat: userLocation.lat || APP_CONFIG.defaultLocation.lat,
        lng: userLocation.lng || APP_CONFIG.defaultLocation.lng
    };
    
    map = new google.maps.Map(document.getElementById('map'), {
        center: defaultLocation,
        zoom: 14,
        mapTypeId: 'roadmap'
    });
    
    marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        draggable: true,
        title: 'Votre position'
    });
    
    marker.addListener('dragend', updatePositionFromMarker);
    map.addListener('click', function(event) {
        marker.setPosition(event.latLng);
        updatePositionFromMarker();
    });
    
    const input = document.getElementById('addressInput');
    if (input && typeof google.maps.places !== 'undefined') {
        autocomplete = new google.maps.places.Autocomplete(input);
        autocomplete.bindTo('bounds', map);
        autocomplete.addListener('place_changed', handlePlaceChanged);
    }
}

function updatePositionFromMarker() {
    const position = marker.getPosition();
    const geocoder = new google.maps.Geocoder();
    
    geocoder.geocode({ location: position }, function(results, status) {
        if (status === 'OK' && results[0]) {
            updateLocationInfo(results[0]);
        }
    });
}

function handlePlaceChanged() {
    const place = autocomplete.getPlace();
    if (!place.geometry) return;
    
    map.setCenter(place.geometry.location);
    map.setZoom(16);
    marker.setPosition(place.geometry.location);
    updateLocationInfo(place);
}

function updateLocationInfo(place) {
    let city = APP_CONFIG.defaultLocation.city;
    let address = place.formatted_address || '';
    
    for (const component of place.address_components) {
        if (component.types.includes('locality')) {
            city = component.long_name;
        }
    }
    
    const citySelect = document.getElementById('citySelect');
    const detailedAddress = document.getElementById('detailedAddress');
    const addressInput = document.getElementById('addressInput');
    
    if (citySelect) citySelect.value = Object.keys(tunisCities).includes(city) ? city : APP_CONFIG.defaultLocation.city;
    if (detailedAddress) detailedAddress.value = address;
    if (addressInput) addressInput.value = address;
    
    userLocation = {
        ...userLocation,
        city: city,
        address: address,
        lat: place.geometry.location.lat(),
        lng: place.geometry.location.lng()
    };
}

function getCurrentLocation() {
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const pos = {
                    lat: position.coords.latitude,
                    lng: position.coords.longitude
                };
                
                map.setCenter(pos);
                map.setZoom(16);
                marker.setPosition(pos);
                
                const geocoder = new google.maps.Geocoder();
                geocoder.geocode({ location: pos }, function(results, status) {
                    if (status === 'OK' && results[0]) {
                        updateLocationInfo(results[0]);
                    }
                });
            },
            function() {
                showToast('error', 'Erreur', 'Impossible d\'obtenir votre position');
            }
        );
    } else {
        showToast('error', 'Erreur', 'La géolocalisation n\'est pas supportée');
    }
}

function selectCity() {
    const city = document.getElementById('citySelect').value;
    if (tunisCities[city]) {
        const coords = tunisCities[city];
        map.setCenter(coords);
        map.setZoom(14);
        marker.setPosition(coords);
        
        userLocation = {
            ...userLocation,
            city: city,
            lat: coords.lat,
            lng: coords.lng
        };
    }
}

function setMapType(type) {
    if (map) {
        map.setMapTypeId(type);
        document.querySelectorAll('.map-btn').forEach(btn => btn.classList.remove('active'));
        event.target.classList.add('active');
    }
}

function searchAddress(event) {
    if (event.key === 'Enter' && autocomplete) {
        const place = autocomplete.getPlace();
        if (place && place.geometry) {
            map.setCenter(place.geometry.location);
            map.setZoom(16);
            marker.setPosition(place.geometry.location);
            updateLocationInfo(place);
        }
    }
}

function saveLocation() {
    const city = document.getElementById('citySelect').value;
    const address = document.getElementById('detailedAddress').value.trim();
    const deliveryName = document.getElementById('deliveryName').value.trim();
    const deliveryPhone = document.getElementById('deliveryPhone').value.trim();
    const instructions = document.getElementById('deliveryInstructions').value.trim();
    
    if (!deliveryName || !deliveryPhone) {
        showToast('error', 'Erreur', 'Veuillez remplir votre nom et téléphone');
        return;
    }
    
    if (!Utils.validatePhone(deliveryPhone)) {
        showToast('error', 'Erreur', 'Numéro de téléphone invalide');
        return;
    }
    
    userLocation = {
        city: city,
        address: address,
        lat: marker.getPosition().lat(),
        lng: marker.getPosition().lng(),
        deliveryName: deliveryName,
        deliveryPhone: deliveryPhone,
        instructions: instructions
    };
    
    Storage.set(APP_CONFIG.storageKeys.LOCATION, userLocation);
    updateLocationDisplay();
    closeLocationModal();
    showToast('success', 'Succès', 'Localisation enregistrée avec succès');
}

function updateLocationDisplay() {
    const locationText = document.getElementById('currentLocation');
    if (locationText) {
        locationText.textContent = userLocation.city;
    }
}

function openLocationModal() {
    document.getElementById('locationModal').classList.add('show');
    
    document.getElementById('citySelect').value = userLocation.city || APP_CONFIG.defaultLocation.city;
    document.getElementById('detailedAddress').value = userLocation.address || '';
    document.getElementById('deliveryName').value = userLocation.deliveryName || '';
    document.getElementById('deliveryPhone').value = userLocation.deliveryPhone || '';
    document.getElementById('deliveryInstructions').value = userLocation.instructions || '';
    
    if (map && marker) {
        const coords = userLocation.lat && userLocation.lng ? 
            { lat: userLocation.lat, lng: userLocation.lng } : 
            tunisCities[userLocation.city] || APP_CONFIG.defaultLocation;
        
        map.setCenter(coords);
        marker.setPosition(coords);
    }
}

function closeLocationModal() {
    document.getElementById('locationModal').classList.remove('show');
}