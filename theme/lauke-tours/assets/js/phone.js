/**
 * Teléfono con selector de país (revisión del cliente #1, T17 / TR3 / P1): bandera y prefijo al lado del número.
 * Mejora progresiva sobre cualquier <input type="tel">: sin JS el campo sigue siendo el de siempre.
 *
 * - El campo visible queda con el número local; el nombre (name) pasa a un <input hidden> con el número completo
 *   ("+54 9 261 588 6994"), así el servidor (checkout de Woo, Consultas) recibe lo mismo que antes, en el mismo campo.
 * - Si el valor ya trae "+código" (autocompletado, error de validación que vuelve con el valor), se detecta el país.
 * - País por defecto: el del idioma (es → Argentina, pt → Brasil) o el del navegador (en).
 * - Nombres de países en el idioma de la página (Intl.DisplayNames); códigos de libphonenumber (Google).
 */
( function () {
	const fields = document.querySelectorAll( 'input[type="tel"]:not([data-phone-ready])' );
	if ( ! fields.length ) return;
	const t = window.laukePhone || {};
	const DIAL = 'AC:247,AD:376,AE:971,AF:93,AG:1,AI:1,AL:355,AM:374,AO:244,AR:54,AS:1,AT:43,AU:61,AW:297,AX:358,AZ:994,BA:387,BB:1,BD:880,BE:32,BF:226,BG:359,BH:973,BI:257,BJ:229,BL:590,BM:1,BN:673,BO:591,BQ:599,BR:55,BS:1,BT:975,BW:267,BY:375,BZ:501,CA:1,CC:61,CD:243,CF:236,CG:242,CH:41,CI:225,CK:682,CL:56,CM:237,CN:86,CO:57,CR:506,CU:53,CV:238,CW:599,CX:61,CY:357,CZ:420,DE:49,DJ:253,DK:45,DM:1,DO:1,DZ:213,EC:593,EE:372,EG:20,EH:212,ER:291,ES:34,ET:251,FI:358,FJ:679,FK:500,FM:691,FO:298,FR:33,GA:241,GB:44,GD:1,GE:995,GF:594,GG:44,GH:233,GI:350,GL:299,GM:220,GN:224,GP:590,GQ:240,GR:30,GT:502,GU:1,GW:245,GY:592,HK:852,HN:504,HR:385,HT:509,HU:36,ID:62,IE:353,IL:972,IM:44,IN:91,IO:246,IQ:964,IR:98,IS:354,IT:39,JE:44,JM:1,JO:962,JP:81,KE:254,KG:996,KH:855,KI:686,KM:269,KN:1,KP:850,KR:82,KW:965,KY:1,KZ:7,LA:856,LB:961,LC:1,LI:423,LK:94,LR:231,LS:266,LT:370,LU:352,LV:371,LY:218,MA:212,MC:377,MD:373,ME:382,MF:590,MG:261,MH:692,MK:389,ML:223,MM:95,MN:976,MO:853,MP:1,MQ:596,MR:222,MS:1,MT:356,MU:230,MV:960,MW:265,MX:52,MY:60,MZ:258,NA:264,NC:687,NE:227,NF:672,NG:234,NI:505,NL:31,NO:47,NP:977,NR:674,NU:683,NZ:64,OM:968,PA:507,PE:51,PF:689,PG:675,PH:63,PK:92,PL:48,PM:508,PR:1,PS:970,PT:351,PW:680,PY:595,QA:974,RE:262,RO:40,RS:381,RU:7,RW:250,SA:966,SB:677,SC:248,SD:249,SE:46,SG:65,SH:290,SI:386,SJ:47,SK:421,SL:232,SM:378,SN:221,SO:252,SR:597,SS:211,ST:239,SV:503,SX:1,SY:963,SZ:268,TA:290,TC:1,TD:235,TG:228,TH:66,TJ:992,TK:690,TL:670,TM:993,TN:216,TO:676,TR:90,TT:1,TV:688,TW:886,TZ:255,UA:380,UG:256,US:1,UY:598,UZ:998,VA:39,VC:1,VE:58,VG:1,VI:1,VN:84,VU:678,WF:681,WS:685,XK:383,YE:967,YT:262,ZA:27,ZM:260,ZW:263'.split( ',' ).map( ( p ) => p.split( ':' ) );
	const FREQUENT = [ 'AR', 'BR', 'CL', 'UY', 'US', 'ES' ];
	const lang = ( document.documentElement.lang || 'es' ).slice( 0, 2 );
	let names;
	try { names = new Intl.DisplayNames( [ lang ], { type: 'region' } ); } catch ( e ) { names = { of: ( r ) => r }; }
	const flag = ( r ) => String.fromCodePoint( ...[ ...r ].map( ( c ) => 127397 + c.charCodeAt( 0 ) ) );
	const countries = DIAL.map( ( [ region, code ] ) => ( { region, code, name: names.of( region ) || region } ) )
		.sort( ( a, b ) => a.name.localeCompare( b.name, lang ) );
	const byRegion = Object.fromEntries( countries.map( ( c ) => [ c.region, c ] ) );
	const codes = [ ...new Set( countries.map( ( c ) => c.code ) ) ].sort( ( a, b ) => b.length - a.length );
	const preferred = { AR: 'AR', BR: 'BR', US: 'US', CA: 'CA', GB: 'GB', IT: 'IT', RU: 'RU', AU: 'AU' }; // código compartido (+1, +44…): el país "dueño"
	const regionForCode = ( code ) => Object.values( preferred ).find( ( r ) => byRegion[ r ]?.code === code ) || countries.find( ( c ) => c.code === code )?.region;
	const browserRegion = ( navigator.languages || [] ).map( ( l ) => ( l.split( '-' )[ 1 ] || '' ).toUpperCase() ).find( ( r ) => byRegion[ r ] );
	const defaultRegion = { es: 'AR', pt: 'BR' }[ lang ] || browserRegion || 'US';

	const option = ( c ) => `<option value="${ c.region }">${ flag( c.region ) } ${ c.name } (+${ c.code })</option>`;
	const optionsHtml = `<optgroup label="${ t.frequent || 'Frecuentes' }">${ FREQUENT.filter( ( r ) => byRegion[ r ] ).map( ( r ) => option( byRegion[ r ] ) ).join( '' ) }</optgroup>`
		+ `<optgroup label="${ t.all || 'Todos los países' }">${ countries.map( option ).join( '' ) }</optgroup>`;

	// "+54 9 261…" → { region: 'AR', local: '9 261…' }
	const split = ( value ) => {
		const v = value.trim();
		if ( ! v.startsWith( '+' ) ) return null;
		const digits = v.slice( 1 ).replace( /[^\d]/g, '' );
		const code = codes.find( ( c ) => digits.startsWith( c ) );
		if ( ! code ) return null;
		// Lo que sigue al código, conservando los espacios que haya escrito la persona.
		let seen = 0;
		let i = 1;
		for ( ; i < v.length && seen < code.length; i++ ) if ( /\d/.test( v[ i ] ) ) seen++;
		return { region: regionForCode( code ), local: v.slice( i ).replace( /^[\s\-.)]+/, '' ).trim() };
	};

	fields.forEach( ( input ) => {
		input.dataset.phoneReady = '1';
		const name = input.name;
		if ( ! name ) return;
		const hidden = document.createElement( 'input' );
		hidden.type = 'hidden';
		hidden.name = name;
		input.removeAttribute( 'name' );
		input.dataset.phoneName = name;

		const wrap = document.createElement( 'div' );
		wrap.className = 'phone-field';
		const box = document.createElement( 'div' );
		box.className = 'phone-field__code';
		const label = document.createElement( 'span' );
		label.className = 'phone-field__label';
		label.setAttribute( 'aria-hidden', 'true' );
		const select = document.createElement( 'select' );
		select.innerHTML = optionsHtml;
		select.setAttribute( 'aria-label', t.label || 'Código de país' );
		if ( input.disabled ) select.disabled = true;
		box.append( label, select );
		input.parentNode.insertBefore( wrap, input );
		wrap.append( box, input, hidden );
		// "Ej: +54 9 2615 886994" → "Ej: 9 2615 886994" (el código ya está en el selector)
		if ( input.placeholder ) input.placeholder = input.placeholder.replace( /\+\d+\s*/, '' );

		// Argentina: aclarar el código de área (pedido del cliente, 2026-10-28). Solo se ve con +54 elegido.
		const hint = document.createElement( 'p' );
		hint.className = 'phone-field__hint';
		hint.id = `${ input.id || name }-hint-ar`;
		hint.textContent = t.hintAR || '';
		wrap.after( hint );
		input.setAttribute( 'aria-describedby', [ input.getAttribute( 'aria-describedby' ), hint.id ].filter( Boolean ).join( ' ' ) );

		const sync = () => {
			const c = byRegion[ select.value ];
			hint.hidden = 'AR' !== c.region || ! hint.textContent;
			label.textContent = `${ flag( c.region ) } +${ c.code }`;
			const local = input.value.trim();
			hidden.value = local ? `+${ c.code } ${ local }` : '';
		};
		const adopt = () => {
			const parts = split( input.value );
			if ( parts && parts.region ) {
				select.value = parts.region;
				input.value = parts.local;
			}
			sync();
		};
		select.value = defaultRegion;
		adopt();
		// Al tipear solo se actualiza el número completo; el país se detecta al pegar, autocompletar o salir del campo
		// (detectarlo letra por letra vaciaba el campo a mitad de "+5…").
		input.addEventListener( 'input', ( e ) => ( e.inputType && e.inputType.startsWith( 'insertText' ) ? sync() : adopt() ) );
		input.addEventListener( 'change', adopt );
		select.addEventListener( 'change', () => { sync(); input.focus(); } );
	} );
} )();
