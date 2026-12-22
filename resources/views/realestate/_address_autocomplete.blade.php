{{-- Real Estate agency address (user, 8 Dec): Google address suggestions on the address field; choosing one keeps its
     latitude / longitude and fills the city and the zip code. Loaded like the store form (settings/googleMapKey, Places);
     when Maps cannot load, the address stays a plain field. Never .filter(...)[0].long_name on address_components. --}}
<script>
    /* reAddressAutocomplete({input, lat, lng, city, zip, country: function () { return 'IN' or ''; }, onPick})
       Optional (Travel routes, 22 Dec): useName (the field keeps the place's name, e.g. a bus station, not its full address)
       and address (a field that keeps the full address). */
    function reAddressComponent(place, type) {
        var list = (place && place.address_components) || [];
        for (var i = 0; i < list.length; i++) {
            var types = list[i] && list[i].types;
            if (Array.isArray(types) && types.indexOf(type) !== -1) {
                return list[i].long_name || '';
            }
        }
        return '';
    }
    function reAddressFill(place, o) {
        if (!place || !place.geometry || !place.geometry.location) {
            return false;
        }
        var loc = place.geometry.location;
        $(o.lat).val(typeof loc.lat === 'function' ? loc.lat() : loc.lat);
        $(o.lng).val(typeof loc.lng === 'function' ? loc.lng() : loc.lng);
        if (o.useName && place.name) { $(o.input).val(place.name); } else if (place.formatted_address) { $(o.input).val(place.formatted_address); }
        if (o.address) { $(o.address).val(place.formatted_address || ''); }
        var city = reAddressComponent(place, 'locality') || reAddressComponent(place, 'administrative_area_level_2') || reAddressComponent(place, 'postal_town');
        var zip = reAddressComponent(place, 'postal_code');
        if (city) { $(o.city).val(city); }
        if (zip) { $(o.zip).val(zip); }
        return true;
    }
    var reMapsReady = false;
    async function reAddressAutocomplete(o) {
        /* typing again after a choice: the place (and its coordinates) is no longer known */
        $(o.input).on('input', function () { $(o.lat).val(''); $(o.lng).val(''); if (o.address) { $(o.address).val(''); } });
        try {
            if (!(window.google && google.maps && google.maps.places)) {
                var snap = await firebase.firestore().collection('settings').doc('googleMapKey').get();
                var key = snap.exists ? (snap.data() || {}).key : '';
                if (!key) { return; }
                await new Promise(function (resolve) {
                    var s = document.createElement('script');
                    s.src = 'https://maps.googleapis.com/maps/api/js?key=' + encodeURIComponent(key) + '&libraries=places&v=quarterly';
                    s.async = true; s.defer = true;
                    var t = setTimeout(resolve, 6000);
                    s.onload = function () { clearTimeout(t); resolve(); };
                    s.onerror = function () { clearTimeout(t); resolve(); };
                    document.head.appendChild(s);
                });
            }
            if (!(window.google && google.maps && google.maps.places)) { return; }
            var ac = new google.maps.places.Autocomplete($(o.input)[0], { fields: ['formatted_address', 'geometry', 'address_components'].concat(o.useName ? ['name'] : []) });
            var restrict = function () {
                var c = (o.country && o.country()) || '';
                ac.setComponentRestrictions(c ? { country: c.toLowerCase() } : null);
            };
            restrict();
            o.restrict = restrict;
            ac.addListener('place_changed', function () {
                try { reAddressFill(ac.getPlace(), o); } catch (e) { /* a bad place never breaks the form */ }
                if (o.onPick) { o.onPick(); }
            });
            reMapsReady = true;
        } catch (e) {
            reMapsReady = false;
        }
    }
</script>
