/* ===================================
   Restaurant M&S - Location Management
   =================================== */

let map = null;
let marker = null;
let autocomplete = null;

// Initialiser Google Maps
function initMap() {
    const defaultLocation = {
        lat: AppState.location.lat || 36.8065,
        lng: AppState.location.lng || 10.1815
    };

    // Créer la carte
    map = new google.maps.Map(document.getElementById('map'), {
        center: defaultLocation,
        zoom: 14,
        mapTypeId: 'roadmap',
        styles: [
            {
                "featureType": "poi",
                "elementType": "labels",
                "stylers": [{ "visibility": "off" }]
            }
        ]
    });

    // Créer le marqueur
    marker = new google.maps.Marker({
        position: defaultLocation,
        map: map,
        draggable: true,
        title: 'Votre position',
        animation: google.maps.Animation.DROP
    });

    // Mettre à jour la position quand le marqueur est déplacé
    marker.addListener('dragend', updatePositionFromMarker);

    // Centrer la carte quand on clique dessus
    map.addListener('click', function (event) {
        marker.setPosition(event.latLng);
        updatePositionFromMarker();
    });

    // Initialiser l'autocomplete
    initAutocomplete();

    // Ajouter le bouton de géolocalisation
    addLocationButton();
}

// Initialiser l'autocomplete
function initAutocomplete() {
    const input = document.getElementById('addressInput');
    if (!input) return;

    autocomplete = new google.maps.places.Autocomplete(input, {
        componentRestrictions: { country: 'tn' },
        fields: ['address_components', 'geometry', 'formatted_address']
    });

    autocomplete.bindTo('bounds', map);

    autocomplete.addListener('place_changed', function () {
        const place = autocomplete.getPlace();
        if (!place.geometry) {
            showNotification('Erreur', 'Aucun détail disponible pour cette adresse', 'error');
            return;
        }

        // Centrer la carte
        map.setCenter(place.geometry.location);
        map.setZoom(16);

        // Déplacer le marqueur
        marker.setPosition(place.geometry.location);

        // Mettre à jour les informations
        updateLocationInfo(place);
    });
}

// Ajouter le bouton de géolocalisation
function addLocationButton() {
    const locationButton = document.createElement("button");
    locationButton.innerHTML = '<i class="fas fa-crosshairs"></i>';
    locationButton.className = 'map-location-btn';
    locationButton.title = 'Utiliser ma position actuelle';

    locationButton.addEventListener("click", getCurrentLocation);

    map.controls[google.maps.ControlPosition.TOP_RIGHT].push(locationButton);
}

// Obtenir la position actuelle
function getCurrentLocation() {
    if (!navigator.geolocation) {
        showNotification('Erreur', 'La géolocalisation n\'est pas supportée', 'error');
        return;
    }

    showNotification('Localisation', 'Recherche de votre position...', 'info');

    navigator.geolocation.getCurrentPosition(
        function (position) {
            const pos = {
                lat: position.coords.latitude,
                lng: position.coords.longitude
            };

            // Centrer la carte
            map.setCenter(pos);
            map.setZoom(16);

            // Déplacer le marqueur
            marker.setPosition(pos);

            // Géocoder la position
            const geocoder = new google.maps.Geocoder();
            geocoder.geocode({ location: pos }, function (results, status) {
                if (status === 'OK' && results[0]) {
                    updateLocationInfo(results[0]);
                    showNotification('Position trouvée', 'Votre position a été détectée', 'success');
                }
            });
        },
        function (error) {
            let errorMsg = 'Impossible d\'obtenir votre position';
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    errorMsg = 'Veuillez autoriser l\'accès à votre position';
                    break;
                case error.POSITION_UNAVAILABLE:
                    errorMsg = 'Position non disponible';
                    break;
                case error.TIMEOUT:
                    errorMsg = 'La demande a expiré';
                    break;
            }
            showNotification('Erreur de géolocalisation', errorMsg, 'error');
        },
        {
            enableHighAccuracy: true,
            timeout: 5000,
            maximumAge: 0
        }
    );
}

// Mettre à jour la position depuis le marqueur
function updatePositionFromMarker() {
    const position = marker.getPosition();
    const geocoder = new google.maps.Geocoder();

    geocoder.geocode({ location: position }, function (results, status) {
        if (status === 'OK' && results[0]) {
            updateLocationInfo(results[0]);
        }
    });
}

// Mettre à jour les informations de localisation
function updateLocationInfo(place) {
    let city = 'Tunis';
    let address = place.formatted_address || '';

    // Trouver la ville dans les composants d'adresse
    for (const component of place.address_components || []) {
        if (component.types.includes('locality')) {
            city = component.long_name;
        }
    }

    // Mettre à jour les champs
    const citySelect = document.getElementById('citySelect');
    const detailedAddress = document.getElementById('detailedAddress');
    const addressInput = document.getElementById('addressInput');

    if (citySelect && Object.keys(tunisCities).includes(city)) {
        citySelect.value = city;
    }

    if (detailedAddress) {
        detailedAddress.value = address;
    }

    if (addressInput) {
        addressInput.value = address;
    }

    // Sauvegarder temporairement
    AppState.location = {
        ...AppState.location,
        city: city,
        address: address,
        lat: place.geometry.location.lat(),
        lng: place.geometry.location.lng()
    };
}

// Sélectionner une ville
function selectCity() {
    const city = document.getElementById('citySelect')?.value;
    if (!city || !tunisCities[city]) return;

    const coords = tunisCities[city];
    map.setCenter(coords);
    map.setZoom(14);
    marker.setPosition(coords);

    // Mettre à jour la localisation
    AppState.location = {
        ...AppState.location,
        city: city,
        lat: coords.lat,
        lng: coords.lng
    };
}

// Changer le type de carte
function setMapType(type) {
    if (!map) return;

    map.setMapTypeId(type);

    // Mettre à jour les boutons actifs
    document.querySelectorAll('.map-type-btn').forEach(btn => {
        btn.classList.remove('active');
    });

    event?.target?.classList.add('active');
}

// Sauvegarder la localisation
function saveLocation() {
    const city = document.getElementById('citySelect')?.value;
    const address = document.getElementById('detailedAddress')?.value.trim();
    const deliveryName = document.getElementById('deliveryName')?.value.trim();
    const deliveryPhone = document.getElementById('deliveryPhone')?.value.trim();
    const instructions = document.getElementById('deliveryInstructions')?.value.trim();

    // Validation
    if (!deliveryName) {
        showNotification('Erreur', 'Veuillez entrer votre nom', 'error');
        return;
    }

    if (!deliveryPhone) {
        showNotification('Erreur', 'Veuillez entrer votre numéro de téléphone', 'error');
        return;
    }

    if (!marker) {
        showNotification('Erreur', 'Veuillez sélectionner une position sur la carte', 'error');
        return;
    }

    // Sauvegarder la localisation
    AppState.location = {
        city: city || 'Tunis',
        address: address || '',
        lat: marker.getPosition().lat(),
        lng: marker.getPosition().lng(),
        deliveryName: deliveryName,
        deliveryPhone: deliveryPhone,
        instructions: instructions
    };

    localStorage.setItem('ms_location', JSON.stringify(AppState.location));

    // Mettre à jour l'affichage
    updateLocationDisplay();

    // Fermer le modal
    LocationManager.closeModal();

    // Confirmation
    showNotification('Localisation enregistrée', 'Votre adresse de livraison a été sauvegardée', 'success');
}

// Gestionnaire de localisation
const LocationManager = {
    openModal: function () {
        let modal = document.getElementById('locationModal');

        if (!modal) {
            modal = this.createModal();
            document.body.appendChild(modal);
        }

        // Remplir les champs
        this.fillFields();

        // Afficher le modal
        setTimeout(() => {
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';

            // Initialiser la carte si nécessaire
            if (!map) {
                setTimeout(initMap, 300);
            } else {
                // Recentrer la carte
                const coords = AppState.location.lat && AppState.location.lng ?
                    { lat: AppState.location.lat, lng: AppState.location.lng } :
                    tunisCities[AppState.location.city] || tunisCities['Tunis'];

                map.setCenter(coords);
                marker.setPosition(coords);
            }
        }, 10);
    },

    createModal: function () {
        const overlay = document.createElement('div');
        overlay.className = 'modal-overlay';
        overlay.id = 'locationModal';
        overlay.innerHTML = `
            <div class="modal">
                <div class="modal-header">
                    <h2><i class="fas fa-map-marker-alt"></i> Adresse de livraison</h2>
                    <button class="modal-close" onclick="LocationManager.closeModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="form-group">
                        <label class="form-label">Rechercher une adresse</label>
                        <input type="text" class="form-input" id="addressInput" 
                               placeholder="Tapez une adresse...">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Ville</label>
                        <select class="form-select" id="citySelect" onchange="selectCity()">
                            ${Object.keys(tunisCities).map(city =>
            `<option value="${city}">${city}</option>`
        ).join('')}
                        </select>
                    </div>
                    
                    <div class="map-container" id="map"></div>
                    
                    <div class="form-group">
                        <label class="form-label">Adresse détaillée</label>
                        <input type="text" class="form-input" id="detailedAddress" 
                               placeholder="Appartement, étage, bâtiment...">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Nom du destinataire *</label>
                        <input type="text" class="form-input" id="deliveryName" 
                               placeholder="Votre nom complet" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Téléphone *</label>
                        <input type="tel" class="form-input" id="deliveryPhone" 
                               placeholder="+216 XX XXX XXX" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Instructions de livraison</label>
                        <textarea class="form-textarea" id="deliveryInstructions" 
                                  placeholder="Digicode, interphone, étage..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary" onclick="LocationManager.closeModal()">
                        Annuler
                    </button>
                    <button class="btn btn-primary" onclick="saveLocation()">
                        <i class="fas fa-save"></i> Enregistrer
                    </button>
                </div>
            </div>
        `;

        return overlay;
    },

    fillFields: function () {
        setTimeout(() => {
            const citySelect = document.getElementById('citySelect');
            const detailedAddress = document.getElementById('detailedAddress');
            const deliveryName = document.getElementById('deliveryName');
            const deliveryPhone = document.getElementById('deliveryPhone');
            const deliveryInstructions = document.getElementById('deliveryInstructions');
            const addressInput = document.getElementById('addressInput');

            if (citySelect) citySelect.value = AppState.location.city || 'Tunis';
            if (detailedAddress) detailedAddress.value = AppState.location.address || '';
            if (deliveryName) deliveryName.value = AppState.location.deliveryName || '';
            if (deliveryPhone) deliveryPhone.value = AppState.location.deliveryPhone || '';
            if (deliveryInstructions) deliveryInstructions.value = AppState.location.instructions || '';
            if (addressInput) addressInput.value = AppState.location.address || '';
        }, 100);
    },

    closeModal: function () {
        const modal = document.getElementById('locationModal');
        if (modal) {
            modal.classList.remove('active');
            document.body.style.overflow = '';
            setTimeout(() => modal.remove(), 300);
        }
    }
};

// Mettre à jour l'affichage de la localisation
function updateLocationDisplay() {
    const locationElement = document.getElementById('currentLocation');
    if (locationElement) {
        locationElement.textContent = AppState.location.city || 'Tunis';
    }
}

// Exporter pour utilisation globale
window.LocationManager = LocationManager;
window.initMap = initMap;
window.openLocationModal = () => LocationManager.openModal();
window.selectCity = selectCity;
window.setMapType = setMapType;
window.saveLocation = saveLocation;
window.getCurrentLocation = getCurrentLocation;

// Ajouter les styles CSS pour le bouton de localisation
const style = document.createElement('style');
style.textContent = `
    .map-location-btn {
        background: white;
        border: none;
        border-radius: 2px;
        box-shadow: 0 1px 4px rgba(0,0,0,0.3);
        margin: 10px;
        padding: 10px;
        font-size: 18px;
        cursor: pointer;
        transition: all 0.3s ease;
        color: var(--primary-color);
    }
    
    .map-location-btn:hover {
        background: var(--primary-color);
        color: white;
        transform: scale(1.1);
    }
`;
document.head.appendChild(style);