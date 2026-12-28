/**
 * Measure how a page really looks, and compare two pages. For "keep the old design" (html-prototype.md).
 *
 * Paste the file into the browser tool or console of the old page, then of the prototype, both at the same width:
 *   await wctMeasure()          // JSON: sections, texts, pictures and background pictures with their computed styles
 *   wctCompare( before, after ) // what is missing or different, by text and picture file name
 *
 * It only reads the page. It scrolls to the end once, so that lazy pictures and entrance animations have run.
 */
window.wctMeasure = async function () {
	const wait = ( ms ) => new Promise( ( done ) => setTimeout( done, ms ) );
	for ( let y = 0; y < document.documentElement.scrollHeight && y < 40000; y += innerHeight * 0.8 ) {
		scrollTo( { top: y, behavior: 'instant' } );
		await wait( 120 );
	}
	scrollTo( { top: 0, behavior: 'instant' } );
	await wait( 400 );

	// Same picture in another size or format counts as the same: photo-300x200.webp = photo.png.
	const file = ( url ) => url.startsWith( 'data:' ) ? '' : decodeURIComponent( url.split( /[?#]/ )[ 0 ].split( '/' ).pop() ).replace( /(\.(png|jpe?g|webp|avif|gif|svg))+$/i, '' ).replace( /-(\d+x\d+|scaled)$/, '' );
	const box = ( el ) => {
		const r = el.getBoundingClientRect();
		return { x: Math.round( r.left ), y: Math.round( r.top + scrollY ), w: Math.round( r.width ), h: Math.round( r.height ) };
	};
	const out = { width: innerWidth, height: document.documentElement.scrollHeight, texts: [], images: [], backgrounds: [] };
	for ( const el of document.body.querySelectorAll( '*' ) ) {
		const b = box( el );
		if ( ! b.w || ! b.h || [ 'SCRIPT', 'STYLE', 'NOSCRIPT' ].includes( el.tagName ) ) {
			continue;
		}
		const s = getComputedStyle( el );
		const hidden = 'hidden' === s.visibility || 0 === Number( s.opacity );
		const text = [ ...el.childNodes ].filter( ( n ) => 3 === n.nodeType ).map( ( n ) => n.data ).join( ' ' ).replace( /\s+/g, ' ' ).trim();
		if ( text ) {
			out.texts.push( { text: text.slice( 0, 80 ), tag: el.tagName.toLowerCase(), ...b, font: s.fontFamily.split( ',' )[ 0 ].replace( /["']/g, '' ), size: s.fontSize, weight: s.fontWeight, line: s.lineHeight, color: s.color, align: s.textAlign, case: s.textTransform, ...( hidden && { hidden } ) } );
		}
		if ( 'IMG' === el.tagName && file( el.currentSrc || el.src ) ) {
			out.images.push( { file: file( el.currentSrc || el.src ), ...b, radius: s.borderRadius, fit: s.objectFit, broken: ! el.naturalWidth } );
		}
		for ( const pseudo of [ null, '::before', '::after' ] ) {
			const p = pseudo ? getComputedStyle( el, pseudo ) : s;
			for ( const m of p.backgroundImage.matchAll( /url\("?([^")]+)/g ) ) {
				if ( file( m[ 1 ] ) ) {
					out.backgrounds.push( { file: file( m[ 1 ] ), ...b, size: p.backgroundSize, position: p.backgroundPosition } );
				}
			}
		}
	}
	// Sections: the outermost blocks that are nearly as wide as the page and not nearly as tall.
	const sections = ( el, depth ) => [ ...el.children ].flatMap( ( c ) => {
		const b = box( c );
		if ( b.w < innerWidth * 0.9 || b.h < 40 ) {
			return [];
		}
		const inner = depth < 8 && b.h > innerHeight * 1.5 ? sections( c, depth + 1 ) : [];
		const s = getComputedStyle( c );
		return inner.length > 1 ? inner : [ { starts: c.textContent.replace( /\s+/g, ' ' ).trim().slice( 0, 40 ), ...b, background: s.backgroundColor, padding: s.padding, radius: s.borderRadius } ];
	} );
	out.sections = sections( document.body, 0 );
	return out;
};

window.wctCompare = function ( before, after, slack = 0.08 ) {
	const report = { missing: [], different: [] };
	if ( before.width !== after.width ) {
		report.warning = `Different widths: ${ before.width } and ${ after.width }. Measure again.`;
	}
	const px = ( a, b ) => Math.abs( a - b ) > Math.max( 4, Math.abs( a ) * slack );
	const pair = ( kind, list, others, key, exact, sizes ) => {
		const left = [ ...others ];
		for ( const a of list ) {
			const same = left.filter( ( o ) => o[ key ].toLowerCase() === a[ key ].toLowerCase() );
			if ( ! same.length ) {
				report.missing.push( `${ kind }: ${ a[ key ] } (y ${ a.y })` );
				continue;
			}
			// The same words can be there twice, such as in the menu and the footer: take the nearest.
			const b = same.sort( ( m, n ) => Math.abs( m.y / after.height - a.y / before.height ) - Math.abs( n.y / after.height - a.y / before.height ) )[ 0 ];
			left.splice( left.indexOf( b ), 1 );
			const diff = [
				...exact.filter( ( k ) => a[ k ] !== b[ k ] ).map( ( k ) => `${ k } ${ a[ k ] } > ${ b[ k ] }` ),
				...sizes.filter( ( k ) => px( a[ k ], b[ k ] ) ).map( ( k ) => `${ k } ${ a[ k ] } > ${ b[ k ] }` ),
			];
			if ( diff.length ) {
				report.different.push( `${ kind }: ${ a[ key ] }: ${ diff.join( ', ' ) }` );
			}
		}
	};
	pair( 'text', before.texts, after.texts, 'text', [ 'font', 'size', 'weight', 'color', 'align', 'case' ], [ 'x' ] );
	pair( 'image', before.images, after.images, 'file', [ 'radius' ], [ 'x', 'w', 'h' ] );
	pair( 'background', before.backgrounds, after.backgrounds, 'file', [], [ 'x', 'w', 'h' ] );
	pair( 'section', before.sections, after.sections, 'starts', [ 'background' ], [ 'h' ] );
	return report;
};
