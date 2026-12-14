/* AI Agent Control: shows the description of the profile chosen on the approval screen. */
( function () {
	var s = document.getElementById( 'wcac-profile' ), d = document.getElementById( 'wcac-profile-desc' );
	if ( s && d ) { s.addEventListener( 'change', function () { d.textContent = s.options[ s.selectedIndex ].getAttribute( 'data-desc' ) || ''; } ); }
} )();
