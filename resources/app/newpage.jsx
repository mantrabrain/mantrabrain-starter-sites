/* A new page begins with the sections such a page usually has. */
import { __, clone, uid, sectionBySlug } from './core.js';
import { Dialog, Icon } from './ui.jsx';

const kinds = [
	{ id: 'title', icon: 'file-text', label: __( 'Only a title', 'mantrabrain-starter-sites' ), text: __( 'You add the sections yourself.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain' ] },
	{ id: 'about', icon: 'users', label: __( 'About us', 'mantrabrain-starter-sites' ), text: __( 'Your story, the team and a way to get in touch.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain', 'about-split', 'team-cards', 'cta-banner' ] },
	{ id: 'services', icon: 'briefcase', label: __( 'Services', 'mantrabrain-starter-sites' ), text: __( 'What you do, how it works, and answers.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain', 'services-list', 'features-steps', 'faq-split' ] },
	{ id: 'prices', icon: 'tag', label: __( 'Prices', 'mantrabrain-starter-sites' ), text: __( 'Offers side by side, then questions.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain', 'pricing-cards', 'faq-list' ] },
	{ id: 'work', icon: 'image', label: __( 'Our work', 'mantrabrain-starter-sites' ), text: __( 'Photos of projects, and what customers say.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain', 'portfolio-grid', 'testimonials-cards', 'cta-banner' ] },
	{ id: 'questions', icon: 'circle-help', label: __( 'Questions and answers', 'mantrabrain-starter-sites' ), text: __( 'Answers that open on a click.', 'mantrabrain-starter-sites' ), sections: [ 'hero-plain', 'faq-list', 'cta-split' ] },
	{ id: 'contact', icon: 'mail', label: __( 'Contact', 'mantrabrain-starter-sites' ), text: __( 'A form, and how to find you.', 'mantrabrain-starter-sites' ), sections: [ 'contact-form', 'contact-details' ] },
	{ id: 'offer', icon: 'megaphone', label: __( 'One offer', 'mantrabrain-starter-sites' ), text: __( 'For a campaign: promise, reasons, voices and a form.', 'mantrabrain-starter-sites' ), sections: [ 'hero-split', 'features-grid', 'testimonials-cards', 'faq-list', 'form-plain' ] },
];

/* A link of the example to a page this website does not have goes away, with its button. "Contact" finds the contact page. */
const mend = ( data, doc ) => {
	const known = ( id ) => doc.pages.find( ( p ) => p.id === id || p.slug === id );
	const contact = known( 'contact' ) || doc.pages.find( ( p ) => p.sections.some( ( s ) => [ 'contact-form', 'form-plain', 'form-beside', 'form-photo' ].includes( s.section ) ) );
	Object.entries( data ).forEach( ( [ name, value ] ) => {
		if ( Array.isArray( value ) ) {
			value.forEach( ( x ) => x && typeof x === 'object' && mend( x, doc ) );
			return;
		}
		const to = typeof value === 'string' && value.match( /^page:([\w-]+)$/ );
		if ( to && ! known( to[ 1 ] ) ) {
			data[ name ] = to[ 1 ] === 'contact' && contact ? 'page:' + contact.id : '';
			const button = name === 'url' ? 'button' : name.replace( '_url', '' );
			if ( ! data[ name ] && button in data ) {
				data[ button ] = '';
			}
		}
	} );
	return data;
};

export const pageSections = ( kind, title, doc ) => kind.sections.filter( ( slug ) => sectionBySlug[ slug ] ).map( ( slug ) => {
	const section = sectionBySlug[ slug ];
	const data = mend( clone( section.example ), doc );
	if ( slug === 'hero-plain' ) {
		data.title = title;
	}
	return { id: uid(), section: slug, data, design: { tone: section.tone, space: 'normal', width: 'normal', hide: [] }, sample: true };
} );

export const NewPageDialog = ( { onPick, onClose } ) => (
	<Dialog title={ __( 'What is the new page for?', 'mantrabrain-starter-sites' ) } onClose={ onClose } wide>
		<div className="mantrio-newpage">{ kinds.map( ( kind ) => {
			const face = sectionBySlug[ kind.sections[ kind.id === 'title' || kind.id === 'contact' || kind.id === 'offer' ? 0 : 1 ] ];
			return <button key={ kind.id } type="button" onClick={ () => onPick( kind ) }>
				{ face?.thumb && <img src={ face.thumb } alt="" loading="lazy" /> }
				<strong><Icon name={ kind.icon } size={ 16 } />{ kind.label }</strong>
				<span>{ kind.text }</span>
			</button>;
		} ) }</div>
		<p className="mantrio-muted">{ __( 'You can change, move and remove every section afterwards.', 'mantrabrain-starter-sites' ) }</p>
	</Dialog>
);
