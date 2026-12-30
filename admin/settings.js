// Only reflect native form navigation. A cancelled disconnect stays idle.
( () => {
	const actions = document.querySelector( '.persel-settings .persel-actions' );
	if ( ! actions ) {
		return;
	}
	const status = actions.querySelector( '[role="status"]' );
	function reset() {
		actions.querySelectorAll( '[aria-busy]' ).forEach( ( button ) => {
			button.textContent = button.dataset.label;
			button.removeAttribute( 'aria-busy' );
		} );
		status.textContent = '';
	}
	actions.addEventListener( 'submit', ( event ) => {
		if ( event.defaultPrevented ) {
			return;
		}
		reset();
		const button = event.target.querySelector( 'button' );
		button.dataset.label = button.textContent;
		button.textContent = event.target.dataset.progress;
		button.setAttribute( 'aria-busy', 'true' );
		status.textContent = button.textContent;
	} );
	window.addEventListener( 'pageshow', reset );
} )();
