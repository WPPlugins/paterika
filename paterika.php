<?php
/**
 * Plugin Name: Paterika
 * Plugin URI: https://paterika.com/wordpress
 * Description: Connect Bible references to Greek patristic sources with inline previews, reading lists and a semantic search block.
 * Version: 1.1.4
 * Requires at least: 6.5
 * Requires PHP: 7.4
 * Author: Paterika
 * Author URI: https://paterika.com/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: paterika
 *
 * @package Paterika
 */

defined( 'ABSPATH' ) || exit;

/** Local data only. Never fetch the article, a translation or code remotely. */
function paterika_data( $name ) {
	static $data = array();
	if ( ! isset( $data[ $name ] ) && in_array( $name, array( 'languages', 'books' ), true ) ) {
		$data[ $name ] = wp_json_file_decode( __DIR__ . '/' . $name . '.json', array( 'associative' => true ) );
	}
	return $data[ $name ] ?? array();
}

function paterika_languages() {
	return array(
		'el' => 'Ελληνικά', 'en' => 'English', 'fr' => 'Français', 'es' => 'Español',
		'pt' => 'Português', 'ru' => 'Русский', 'ar' => 'العربية', 'ur' => 'اردو',
		'hi' => 'हिन्दी', 'bn' => 'বাংলা', 'zh' => '中文',
	);
}

function paterika_clean( $input ) {
	$lang = $input['language'] ?? '';
	$mode = $input['mode'] ?? '';
	return array(
		'language' => is_string( $lang ) && isset( paterika_languages()[ $lang ] ) ? $lang : '',
		'mode'     => in_array( $mode, array( 'inline', 'list', 'both' ), true ) ? $mode : 'off',
		'preview'  => ! empty( $input['preview'] ),
	);
}

function paterika_preferences() {
	$config = paterika_clean( get_option( 'paterika_options', array() ) );
	$lang   = $config['language'] ?: substr( get_locale(), 0, 2 );
	$lang   = isset( paterika_languages()[ $lang ] ) ? $lang : 'en';
	$config['language'] = $lang;
	$config['dir']      = in_array( $lang, array( 'ar', 'ur' ), true ) ? 'rtl' : 'ltr';
	return $config;
}

function paterika_config() {
	$config           = paterika_preferences();
	$lang             = $config['language'];
	$config['labels'] = paterika_data( 'languages' )[ $lang ] ?? array();
	if ( 'en' === $lang ) {
		$config['labels'] = array(
			'heading'     => __( 'Patristic references', 'paterika' ),
			'open'        => __( 'View all references', 'paterika' ),
			'search'      => __( 'Semantic search', 'paterika' ),
			'placeholder' => __( 'What do the Church Fathers say about prayer?', 'paterika' ),
			'go'          => __( 'Search', 'paterika' ),
			'close'       => __( 'Close', 'paterika' ),
			'loading'     => __( 'Loading references…', 'paterika' ),
			'offline'     => __( 'Preview unavailable. Open the sources on Paterika.', 'paterika' ),
			'bible'       => __( 'Read the chapter', 'paterika' ),
			'language'    => __( 'Language', 'paterika' ),
			'auto'        => __( 'Automatic links to Paterika in posts and pages', 'paterika' ),
			'detect'      => __( 'Automatic Bible reference detection', 'paterika' ),
			'inherit'     => __( 'Site default', 'paterika' ),
			'scope'       => __( 'Applies only to this post or page. Manually added references stay active.', 'paterika' ),
			'inline'      => __( 'In the text', 'paterika' ),
			'list'        => __( 'At the end', 'paterika' ),
			'both'        => __( 'Both', 'paterika' ),
			'off'         => __( 'Off', 'paterika' ),
			'preview'     => __( 'Enable passage previews', 'paterika' ),
			'consent'     => __( 'On a reader’s click, their browser requests a preview from paterika.com using the verse ID and their IP address. No article text or cookies are sent.', 'paterika' ),
			'usage'       => __( 'Add a block or use a shortcode', 'paterika' ),
			'book'        => __( 'Book', 'paterika' ),
			'chapter'     => __( 'Chapter', 'paterika' ),
			'verse'       => __( 'Verse', 'paterika' ),
			'end'         => __( 'Last verse', 'paterika' ),
			'limit'       => __( 'Passages', 'paterika' ),
			'invalid'     => __( 'Choose a valid verse or a range within one chapter.', 'paterika' ),
			'account'     => __( 'Sign in on Paterika to run a search. Account limits apply.', 'paterika' ),
			'privacy'     => __( 'Privacy', 'paterika' ),
			'count'       => __( 'Passages found', 'paterika' ),
		);
	}
	return $config;
}

function paterika_base( $lang ) {
	return 'https://paterika.com' . ( 'el' === $lang ? '' : '/' . $lang );
}

function paterika_settings() {
	register_setting( 'paterika', 'paterika_options', array( 'sanitize_callback' => 'paterika_clean' ) );
}
add_action( 'admin_init', 'paterika_settings' );

function paterika_menu() {
	add_options_page( 'Paterika', 'Paterika', 'manage_options', 'paterika', 'paterika_page' );
}
add_action( 'admin_menu', 'paterika_menu' );

function paterika_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	$config = paterika_config();
	$labels = $config['labels'];
	$saved  = get_option( 'paterika_options', array() );
	?>
	<div class="wrap" dir="<?php echo esc_attr( $config['dir'] ); ?>">
	<h1>Paterika</h1>
	<form action="options.php" method="post">
		<?php settings_fields( 'paterika' ); ?>
		<p><label for="paterika-lang"><?php echo esc_html( $labels['language'] ); ?></label>
		<select id="paterika-lang" name="paterika_options[language]">
			<option value="">WordPress</option>
			<?php foreach ( paterika_languages() as $code => $name ) : ?>
				<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $saved['language'] ?? '', $code ); ?>><?php echo esc_html( $name ); ?></option>
			<?php endforeach; ?>
		</select></p>
		<p><label for="paterika-mode"><?php echo esc_html( $labels['auto'] ); ?></label>
		<select id="paterika-mode" name="paterika_options[mode]">
			<?php foreach ( array( 'off', 'inline', 'list', 'both' ) as $mode ) : ?>
				<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $config['mode'], $mode ); ?>><?php echo esc_html( $labels[ $mode ] ); ?></option>
			<?php endforeach; ?>
		</select></p>
		<p><label><input type="checkbox" name="paterika_options[preview]" value="1" <?php checked( $config['preview'] ); ?> />
			<?php echo esc_html( $labels['preview'] ); ?></label></p>
		<p class="description"><?php echo esc_html( $labels['consent'] ); ?>
			<a href="<?php echo esc_url( paterika_base( $config['language'] ) . '/privacy' ); ?>"><?php echo esc_html( $labels['privacy'] ); ?></a>
		</p>
		<?php submit_button(); ?>
	</form>
	<h2><?php echo esc_html( $labels['usage'] ); ?></h2>
	<p><code dir="ltr">[paterika verse="MAT.5.44-48" limit="3"]</code></p>
	<p><code dir="ltr">[paterika_search]</code></p>
	<p><?php echo esc_html( $labels['account'] ); ?></p>
	<a href="<?php echo esc_url( paterika_base( $config['language'] ) . '/wordpress' ); ?>">Paterika · WordPress</a>
	</div>
	<?php
}

/** An unset document always follows the current site preference. */
function paterika_document_modes() {
	return array( 'inherit', 'off', 'inline', 'list', 'both' );
}

function paterika_clean_mode( $value ) {
	return in_array( $value, paterika_document_modes(), true ) ? $value : 'inherit';
}

function paterika_can_edit_mode( $allowed, $key, $post_id, $user_id ) {
	return user_can( $user_id, 'edit_post', $post_id );
}

function paterika_register_mode() {
	foreach ( array( 'post', 'page' ) as $type ) {
		register_post_meta(
			$type,
			'_paterika_mode',
			array(
				'type'              => 'string',
				'single'            => true,
				'default'           => 'inherit',
				'sanitize_callback' => 'paterika_clean_mode',
				'auth_callback'     => 'paterika_can_edit_mode',
				'show_in_rest'      => array(
					'schema' => array(
						'enum'    => paterika_document_modes(),
						'context' => array( 'edit' ),
					),
				),
				'revisions_enabled' => true,
			)
		);
	}
}
add_action( 'init', 'paterika_register_mode' );

/** Both the page script and the main content must use the same document. */
function paterika_effective_mode( $site_mode ) {
	if ( ! is_singular( array( 'post', 'page' ) ) ) {
		return 'off';
	}
	$id = get_queried_object_id();
	if ( ! $id || post_password_required( $id ) ) {
		return 'off';
	}
	$override = paterika_clean_mode( get_post_meta( $id, '_paterika_mode', true ) );
	return 'inherit' === $override ? $site_mode : $override;
}

/** Classic editor fallback. Gutenberg saves through core post meta. */
function paterika_classic_box( $type ) {
	if ( in_array( $type, array( 'post', 'page' ), true ) && ! get_current_screen()->is_block_editor() ) {
		add_meta_box( 'paterika-mode', 'Paterika', 'paterika_render_box', $type, 'side' );
	}
}
add_action( 'add_meta_boxes', 'paterika_classic_box' );

function paterika_render_box( $post ) {
	$config = paterika_config();
	$labels = $config['labels'];
	$value  = paterika_clean_mode( get_post_meta( $post->ID, '_paterika_mode', true ) );
	$labels['inherit'] .= ' (' . $labels[ $config['mode'] ] . ')';
	wp_nonce_field( 'paterika_mode_' . $post->ID, 'paterika_mode_nonce' );
	?>
	<div dir="<?php echo esc_attr( $config['dir'] ); ?>">
		<label for="paterika-document"><?php echo esc_html( $labels['detect'] ); ?></label>
		<select class="widefat" id="paterika-document" name="paterika_document">
			<?php foreach ( paterika_document_modes() as $mode ) : ?>
				<option value="<?php echo esc_attr( $mode ); ?>" <?php selected( $value, $mode ); ?>><?php echo esc_html( $labels[ $mode ] ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php echo esc_html( $labels['scope'] ); ?></p>
	</div>
	<?php
}

function paterika_save_box( $post_id ) {
	if ( ! isset( $_POST['paterika_mode_nonce'], $_POST['paterika_document'] )
		|| ! is_string( $_POST['paterika_mode_nonce'] ) || ! is_string( $_POST['paterika_document'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['paterika_mode_nonce'] ) ), 'paterika_mode_' . $post_id )
		|| ! current_user_can( 'edit_post', $post_id ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
		return;
	}
	$value = sanitize_key( wp_unslash( $_POST['paterika_document'] ) );
	if ( 'inherit' === $value ) {
		delete_post_meta( $post_id, '_paterika_mode' );
	} elseif ( in_array( $value, paterika_document_modes(), true ) ) {
		update_post_meta( $post_id, '_paterika_mode', $value );
	}
}
add_action( 'save_post_post', 'paterika_save_box' );
add_action( 'save_post_page', 'paterika_save_box' );

/** Validate an explicit shortcode or block before rendering its server-side link. */
function paterika_valid_range( $chapter, $first, $last ) {
	if ( $first < 1 || $last < $first || $last - $first >= 250 ) {
		return false;
	}
	if ( ! is_array( $chapter ) ) {
		return $last <= $chapter;
	}
	foreach ( range( $first, $last ) as $num ) {
		if ( ! in_array( $num, $chapter, true ) ) {
			return false;
		}
	}
	return true;
}

/** Keep the server path independent of article text. Only delimit the main content. */
final class Paterika_Reader {
	private static $manual = false;
	private static $mode   = null;

	public static function manual() {
		if ( ! doing_filter( 'get_the_excerpt' ) ) {
			self::$manual = true;
		}
	}

	private static function mode() {
		if ( null === self::$mode ) {
			$options    = get_option( 'paterika_options', array() );
			self::$mode = paterika_effective_mode( $options['mode'] ?? 'off' );
		}
		return self::$mode;
	}

	public static function content( $content ) {
		if ( is_admin() || is_feed() || doing_filter( 'get_the_excerpt' ) || ! is_singular( array( 'post', 'page' ) )
			|| get_the_ID() !== get_queried_object_id() || 'off' === self::mode() ) {
			return $content;
		}
		return '<span hidden data-paterika-start></span>' . $content . '<span hidden data-paterika-end></span>';
	}

	public static function enqueue() {
		if ( is_admin() || is_feed() ) {
			return;
		}
		$mode = is_singular( array( 'post', 'page' ) ) ? self::mode() : 'off';
		if ( ! self::$manual && 'off' === $mode ) {
			return;
		}

		$config         = self::$manual ? paterika_config() : paterika_preferences();
		$config['mode'] = $mode;
		if ( self::$manual ) {
			// Forms and explicit references work even when auto-detection is disabled.
			$config['labels'] = array_intersect_key( $config['labels'], array_flip( array( 'heading', 'open', 'close', 'loading', 'offline', 'bible', 'count' ) ) );
			wp_enqueue_style( 'paterika', plugins_url( 'reader.css', __FILE__ ), array(), '1.1.4' );
			wp_enqueue_script( 'paterika', plugins_url( 'reader.js', __FILE__ ), array(), '1.1.4', true );
		} else {
			// Only packaged, versioned static files. No API or WordPress AJAX requests.
			wp_register_script( 'paterika', false, array(), '1.1.4', true );
			wp_enqueue_script( 'paterika' );
			$config['reader'] = plugins_url( 'reader.js', __FILE__ ) . '?ver=1.1.4';
			$config['style']  = plugins_url( 'reader.css', __FILE__ ) . '?ver=1.1.4';
			$config['locale'] = plugins_url( 'languages.json', __FILE__ ) . '?ver=1.1.4';
		}
		if ( 'off' !== $mode ) {
			$config['postId'] = get_queried_object_id();
			$config['index']  = plugins_url( 'books.json', __FILE__ ) . '?ver=1.1.4';
		}
		$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_QUOT | JSON_HEX_APOS | JSON_HEX_AMP );
		wp_add_inline_script( 'paterika', 'window.paterikaConfig = ' . $json . ';', 'before' );
		if ( 'off' !== $mode ) {
			wp_add_inline_script( 'paterika', self::detector(), 'before' );
		}
	}

	/** Constant boot code, cached by OPcache. No per-request file reads or compilation of book names. */
	private static function detector() {
		return <<<'JS'
(function (config) {
    'use strict';
    // Only the browser reads the article. Request the static index after a possible match.
    const areas = [];
    function collect(parent, start, end) {
        const nodes = [];
        const walker = document.createTreeWalker(parent, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
        if (start) walker.currentNode = start;
        while (walker.nextNode() && walker.currentNode !== end) {
            const n = walker.currentNode;
            if (n.nodeType === 3 && /[\p{L}\p{M}΄]\.?\s*\p{Nd}{1,3}\s*[:,.：،]\s*\p{Nd}/u.test(n.nodeValue) &&
                !n.parentElement.closest('a,button,form,pre,code,nav,aside,footer,.wp-block-query,.paterika-section,script,style,textarea,noscript,svg,iframe,[hidden],[contenteditable],.paterika-skip,[data-paterika-skip]')) nodes.push(n);
        }
        areas.push({parent, end, nodes});
    }
    for (const start of document.querySelectorAll('[data-paterika-start]')) {
        let end = start.nextElementSibling;
        while (end && !end.hasAttribute('data-paterika-end')) end = end.nextElementSibling;
        if (end) collect(start.parentElement, start, end);
    }
    if (!areas.length) {
        const targets = document.querySelectorAll('.article-main-content > .article-content, #post-' + Number(config.postId) + ' > .entry-content');
        if (targets.length === 1 && !targets[0].closest('aside,nav,footer,.wp-block-query')) collect(targets[0]);
    }
    if (!areas.some(a => a.nodes.length)) return;
    async function data(url) {
        const response = await fetch(url, {credentials:'omit', referrerPolicy:'no-referrer', cache:'force-cache'});
        if (!response.ok) throw Error();
        return response.json();
    }
    async function detect() {
        const books = await data(config.index);
        const aliases = new Map();
        const asciiDigits = s => s.replace(/[٠-٩۰-۹०-९০-৯０-９]/g, digit =>
            String(digit.charCodeAt(0) - [0x660,0x6f0,0x966,0x9e6,0xff10].find(start => digit.charCodeAt(0)-start >= 0 && digit.charCodeAt(0)-start < 10)));
        const norm = s => s.toLowerCase().replace(/\s+/g,' ').replace(/ς/g,'σ');
        for (const [code, data] of Object.entries(books)) {
            for (const name of [code, data[0], data[1], ...Object.values(data[3]), ...(data[4] || [])]) {
                if (name) aliases.set(norm(name), code);
            }
        }
        const options = Array.from(aliases.keys()).sort((a,b) => b.length-a.length)
            .map(s => s.replace(/[.*+?^$(){}|[\]\\]/g,'\\$&').replace(/ /g,'\\s+')).join('|');
        // A trailing chapter separator denotes a cross-chapter range, which is not supported.
        const pattern = new RegExp('(^|[^\\p{L}\\p{M}\\p{N}])(' + options +
            ')\\.?\\s*(\\d{1,3})\\s*[:,.：،]\\s*(\\d{1,3})(?:\\s*[-–—]\\s*(\\d{1,3}))?(?![\\p{L}\\p{M}\\p{N}]|\\s*[-–—]|[:.,]\\d)', 'giu');
        let found = false;
        for (const area of areas) {
            area.matches = [];
            for (const n of area.nodes) {
                const content = n.nodeValue;
                const hits = [];
                for (const match of asciiDigits(content).matchAll(pattern)) {
                    const [, lead, name, ch, a, b] = match;
                    if (/\b[123]\s*$|[ΑΒΓαβγ][΄’']?\s+$/u.test(content.slice(0,match.index+lead.length))) {
                        // Do not mistake a numbered epistle for a Gospel.
                        if (norm(name) === 'john' || norm(name) === 'ιω') continue;
                    }
                    const book = aliases.get(norm(name));
                    const verses = books[book]?.[2]?.[Number(ch)];
                    const from = Number(a), to = Number(b || a);
                    if (!verses || !from || from > to || to-from >= 250) continue;
                    if (Array.isArray(verses) ? !Array.from({length:to-from+1},(_,i)=>from+i).every(v=>verses.includes(v)) : to > verses) continue;
                    const key = book + '.' + Number(ch) + '.' + from + (to > from ? '-' + to : '');
                    const title = content.slice(match.index+lead.length,match.index+match[0].length);
                    hits.push({key, title, pos:match.index+lead.length});
                }
                if (hits.length) {
                    found = true;
                    area.matches.push({n, content, hits});
                }
            }
        }
        if (!found) return [];
        if (config.reader) {
            config.labels = (await data(config.locale))[config.language];
            const style = document.createElement('link');
            style.rel = 'stylesheet';
            style.href = config.style;
            document.head.append(style);
            const script = document.createElement('script');
            script.src = config.reader;
            document.head.append(script);
        }
        return areas;
    }
    config.detection = detect().catch(() => []);
})(window.paterikaConfig);
JS;
	}
}
add_filter( 'the_content', array( 'Paterika_Reader', 'content' ), 99 );
add_action( 'wp_print_footer_scripts', array( 'Paterika_Reader', 'enqueue' ), 5 );

function paterika_reference( $attributes ) {
	$ref = strtoupper( trim( (string) ( $attributes['verse'] ?? '' ) ) );
	if ( ! preg_match( '/^([1-4A-Z][A-Z]{2})\.([1-9][0-9]{0,2})\.([1-9][0-9]{0,2})(?:-([1-9][0-9]{0,2}))?$/D', $ref, $parts ) ) {
		return '';
	}
	$chapter = paterika_data( 'books' )[ $parts[1] ][2][ $parts[2] ] ?? 0;
	$first   = (int) $parts[3];
	$last    = (int) ( $parts[4] ?? $first );
	if ( ! paterika_valid_range( $chapter, $first, $last ) ) {
		return '';
	}
	Paterika_Reader::manual();
	$config = paterika_config();
	$limit  = min( 5, max( 1, (int) ( $attributes['limit'] ?? 3 ) ) );
	$prefix = $parts[1] . '.' . $parts[2] . '.';
	$query  = array(
		'verse_key'    => $prefix . $first,
		'utm_source'   => 'paterika_wp',
		'utm_medium'   => 'referral',
		'utm_campaign' => 'paterika_wordpress',
	);
	if ( $last > $first ) {
		$query['verse_key_end'] = $prefix . $last;
	}
	$url = add_query_arg( $query, paterika_base( $config['language'] ) . '/scripture-backlinks' );
	return sprintf(
		'<a class="paterika-ref" rel="noopener noreferrer" href="%s" data-paterika-ref="%s" data-limit="%d">%s · <bdi dir="ltr">%s</bdi></a>',
		esc_url( $url ), esc_attr( $ref ), $limit, esc_html( $config['labels']['heading'] ), esc_html( $ref )
	);
}
add_shortcode( 'paterika', 'paterika_reference' );

function paterika_search() {
	Paterika_Reader::manual();
	$config = paterika_config();
	$labels = $config['labels'];
	$url    = paterika_base( $config['language'] ) . '/advanced-search';
	ob_start();
	?>
	<form class="paterika-search" role="search" dir="<?php echo esc_attr( $config['dir'] ); ?>" method="get" action="<?php echo esc_url( $url ); ?>">
		<label><span><?php echo esc_html( $labels['search'] ); ?> · Paterika</span>
			<input type="search" maxlength="400" placeholder="<?php echo esc_attr( $labels['placeholder'] ); ?>" required />
		</label>
		<input type="hidden" name="utm_source" value="paterika_wp" />
		<input type="hidden" name="utm_medium" value="referral" />
		<input type="hidden" name="utm_campaign" value="paterika_wordpress" />
		<button type="submit"><?php echo esc_html( $labels['go'] ); ?></button>
		<small><?php echo esc_html( $labels['account'] ); ?></small>
	</form>
	<?php
	return ob_get_clean();
}
add_shortcode( 'paterika_search', 'paterika_search' );

function paterika_blocks() {
	$deps = array( 'wp-blocks', 'wp-element', 'wp-components', 'wp-block-editor', 'wp-data', 'wp-plugins', 'wp-editor' );
	if ( version_compare( get_bloginfo( 'version' ), '6.6', '<' ) ) {
		$deps[] = 'wp-edit-post';
	}
	wp_register_script( 'paterika-editor', plugins_url( 'editor.js', __FILE__ ), $deps, '1.1.4', true );
	register_block_type(
		'paterika/reference',
		array(
			'api_version'     => 3,
			'editor_script'   => 'paterika-editor',
			'attributes'      => array(
				'verse' => array( 'type' => 'string', 'default' => 'GEN.1.2' ),
				'limit' => array( 'type' => 'number', 'default' => 3 ),
			),
			'render_callback' => 'paterika_reference',
		)
	);
	register_block_type(
		'paterika/search',
		array(
			'api_version'     => 3,
			'editor_script'   => 'paterika-editor',
			'render_callback' => 'paterika_search',
		)
	);
}
add_action( 'init', 'paterika_blocks' );

function paterika_editor_assets() {
	$config          = paterika_config();
	$config['books'] = paterika_data( 'books' );
	$config['modes'] = paterika_document_modes();
	wp_localize_script( 'paterika-editor', 'paterikaEditor', $config );
}
add_action( 'enqueue_block_editor_assets', 'paterika_editor_assets' );
