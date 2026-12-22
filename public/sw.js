const CACHE = 'genepos-v1';
const STATIC_PATTERNS = [ /\/build\//, /\/svg\//, /\/icons\//, /\/images\// ];

self.addEventListener( 'install', () => {
    self.skipWaiting();
} );

self.addEventListener( 'activate', ( event ) => {
    event.waitUntil(
        caches.keys()
            .then( ( keys ) => Promise.all( keys.filter( ( key ) => key !== CACHE ).map( ( key ) => caches.delete( key ) ) ) )
            .then( () => self.clients.claim() )
    );
} );

self.addEventListener( 'fetch', ( event ) => {
    const url = new URL( event.request.url );

    if ( event.request.method !== 'GET' || url.pathname.startsWith( '/api/' ) ) {
        return;
    }

    if ( ! STATIC_PATTERNS.some( ( pattern ) => pattern.test( url.pathname ) ) ) {
        return;
    }

    event.respondWith(
        caches.open( CACHE ).then( ( cache ) => cache.match( event.request ).then( ( hit ) => {
            const network = fetch( event.request ).then( ( response ) => {
                if ( response.ok ) {
                    cache.put( event.request, response.clone() );
                }

                return response;
            } ).catch( () => hit );

            return hit || network;
        } ) )
    );
} );
