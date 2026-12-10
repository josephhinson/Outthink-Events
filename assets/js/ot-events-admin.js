/**
 * Out:Think Events: Event Details box on the event edit screen.
 *
 * - Live preview of how each freeform date field will be read. Parsing happens in
 *   PHP (same rules as strtotime), so the preview matches what gets saved.
 * - "Multi-day event" shows the Start Date field and relabels the date "End Date".
 */
( function () {
	const config = window.otEventsAdmin;
	if ( ! config ) {
		return;
	}
	const { ajaxUrl, nonce, unreadable } = config;

	// Live date previews.
	document.querySelectorAll( '[data-ot-date-preview]' ).forEach( ( input ) => {
		const preview = document.getElementById( input.dataset.otDatePreview );
		if ( ! preview ) {
			return;
		}
		let timer;
		let latest = 0;

		const show = ( text, isError ) => {
			preview.textContent = text;
			preview.style.color = isError ? '#b32d2e' : '';
		};

		const check = () => {
			const value = input.value.trim();
			if ( ! value ) {
				show( '', false );
				return;
			}
			const request = ++latest;
			const body = new URLSearchParams( { action: 'ot_events_parse_date', nonce, value } );
			fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body } )
				.then( ( response ) => response.json() )
				.then( ( json ) => {
					if ( request !== latest ) {
						return; // A newer keystroke already sent its own request.
					}
					if ( json.success ) {
						show( json.data.label, json.data.past );
					} else {
						show( unreadable, true );
					}
				} )
				.catch( () => {} );
		};

		input.addEventListener( 'input', () => {
			clearTimeout( timer );
			timer = setTimeout( check, 300 );
		} );
	} );

	// Multi-day toggle.
	const toggle = document.getElementById( 'ot_e_multiday' );
	const startWrap = document.querySelector( '.ot-events-start' );
	const dateLabel = document.getElementById( 'ot_e_date_label' );
	if ( toggle && startWrap && dateLabel ) {
		toggle.addEventListener( 'change', () => {
			startWrap.hidden = ! toggle.checked;
			dateLabel.textContent = toggle.checked ? dateLabel.dataset.multi : dateLabel.dataset.single;
			if ( toggle.checked ) {
				document.getElementById( 'ot_e_start_date' ).focus();
			}
		} );
	}
} )();
