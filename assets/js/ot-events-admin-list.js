/**
 * Out:Think Events: fill the Quick Edit event fields with the row's current values.
 * Values come from the hidden .ot-events-inline-data element in the Event Date column.
 */
( function () {
	if ( typeof window.inlineEditPost === 'undefined' ) {
		return;
	}
	const wpEdit = window.inlineEditPost.edit;

	window.inlineEditPost.edit = function ( id ) {
		wpEdit.apply( this, arguments );

		const postId = typeof id === 'object' ? parseInt( this.getId( id ), 10 ) : parseInt( id, 10 );
		const row = document.getElementById( 'post-' + postId );
		const editRow = document.getElementById( 'edit-' + postId );
		const data = row && row.querySelector( '.ot-events-inline-data' );
		if ( ! data || ! editRow ) {
			return;
		}

		const fields = {
			ot_e_venue: data.dataset.venue,
			ot_e_location: data.dataset.location,
			ot_e_start_date: data.dataset.startDate,
			ot_e_date: data.dataset.date,
			ot_e_time: data.dataset.time,
			ot_e_link: data.dataset.link,
			ot_e_link_to: data.dataset.linkTo || 'local',
		};
		Object.keys( fields ).forEach( ( name ) => {
			const input = editRow.querySelector( '[name="' + name + '"]' );
			if ( input ) {
				input.value = fields[ name ] || ( name === 'ot_e_link_to' ? 'local' : '' );
			}
		} );
	};
} )();
