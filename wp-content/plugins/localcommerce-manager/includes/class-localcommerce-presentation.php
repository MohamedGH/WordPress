<?php
/**
 * Mode de présentation commerciale des vitrines LocalCommerce.
 *
 * @package LocalCommerce_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Présente les démonstrations métiers sans interface d'administration.
 */
final class LocalCommerce_Presentation {

	/**
	 * Instance unique.
	 *
	 * @var LocalCommerce_Presentation|null
	 */
	private static $instance = null;

	/**
	 * Retourne l'instance.
	 *
	 * @return LocalCommerce_Presentation
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Enregistre les routes et le rendu public.
	 *
	 * @return void
	 */
	public function init() {
		add_action( 'init', array( $this, 'register_rewrite_rules' ), 6 );
		add_filter( 'query_vars', array( $this, 'register_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'maybe_render' ), 0 );
	}

	/**
	 * Déclare /presentation-localcommerce/ et sa variante par métier.
	 *
	 * @return void
	 */
	public function register_rewrite_rules() {
		add_rewrite_rule(
			'^presentation-localcommerce/?$',
			'index.php?lc_presentation=1',
			'top'
		);
		add_rewrite_rule(
			'^presentation-localcommerce/([^/]+)/?$',
			'index.php?lc_presentation=1&lc_demo=$matches[1]',
			'top'
		);
	}

	/**
	 * Autorise les variables de requête du présentateur et de la vue intégrée.
	 *
	 * @param array $vars Variables autorisées.
	 * @return array
	 */
	public function register_query_vars( $vars ) {
		$vars[] = 'lc_presentation';
		$vars[] = 'lc_demo';
		$vars[] = 'lc_presentation_embed';

		return $vars;
	}

	/**
	 * URL du sélecteur ou d'une démonstration précise.
	 *
	 * @param string $demo_key Clé métier facultative.
	 * @return string
	 */
	public function get_presentation_url( $demo_key = '' ) {
		$valid_demo = '' !== $demo_key && array_key_exists( $demo_key, LocalCommerce_Demos::instance()->get_demo_definitions() );

		if ( ! get_option( 'permalink_structure' ) ) {
			$url = add_query_arg( 'lc_presentation', '1', home_url( '/' ) );
			return $valid_demo ? add_query_arg( 'lc_demo', $demo_key, $url ) : $url;
		}

		$url = home_url( '/presentation-localcommerce/' );
		return $valid_demo ? home_url( '/presentation-localcommerce/' . rawurlencode( $demo_key ) . '/' ) : $url;
	}

	/**
	 * URL d'une page métier dans le cadre intégré de présentation.
	 *
	 * @param int $page_id Identifiant de page.
	 * @return string
	 */
	public function get_demo_embed_url( $page_id ) {
		$permalink = get_permalink( absint( $page_id ) );

		return $permalink ? add_query_arg( 'lc_presentation_embed', '1', $permalink ) : '';
	}

	/**
	 * Intercepte les routes du présentateur et neutralise l'administration dans les iframes.
	 *
	 * @return void
	 */
	public function maybe_render() {
		if ( get_query_var( 'lc_presentation_embed' ) ) {
			show_admin_bar( false );
			add_filter( 'wp_robots', array( $this, 'set_noindex_robots' ), 99 );
			add_filter( 'body_class', array( $this, 'add_embed_body_class' ) );
			add_action( 'wp_head', array( $this, 'render_embed_styles' ), 99 );
			header( 'X-Robots-Tag: noindex, nofollow', true );
			return;
		}

		if ( ! get_query_var( 'lc_presentation' ) ) {
			return;
		}

		show_admin_bar( false );
		remove_action( 'wp_head', 'localcommerce_theme_render_seo_metadata', 2 );
		remove_action( 'wp_head', '_wp_render_title_tag', 1 );
		add_filter( 'wp_robots', array( $this, 'set_noindex_robots' ), 99 );
		add_filter( 'pre_get_document_title', array( $this, 'filter_document_title' ), 99 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow', true );
		$this->render_presentation_page();
		exit;
	}

	/**
	 * Force les directives de non-indexation du présentateur.
	 *
	 * @param array $robots Directives WordPress.
	 * @return array
	 */
	public function set_noindex_robots( $robots ) {
		return array(
			'noindex'  => true,
			'nofollow' => true,
		);
	}

	/**
	 * Titre de document du mode de présentation.
	 *
	 * @param string $title Titre calculé par WordPress.
	 * @return string
	 */
	public function filter_document_title( $title ) {
		return __( 'Présentation commerciale · LocalCommerce', 'localcommerce-manager' );
	}

	/**
	 * Ajoute une classe de corps à la variante intégrée.
	 *
	 * @param array $classes Classes existantes.
	 * @return array
	 */
	public function add_embed_body_class( $classes ) {
		$classes[] = 'lc-presentation-embed';

		return $classes;
	}

	/**
	 * Masque les éléments de navigation du site dans le cadre intégré.
	 *
	 * @return void
	 */
	public function render_embed_styles() {
		?>
		<style id="lc-presentation-embed-styles">
			html, body { min-height: 100%; margin: 0 !important; padding: 0 !important; }
			body.lc-presentation-embed { overflow-x: hidden; }
			body.lc-presentation-embed #wpadminbar,
			body.lc-presentation-embed .wp-site-blocks > header,
			body.lc-presentation-embed .wp-site-blocks > footer,
			body.lc-presentation-embed header.wp-block-template-part,
			body.lc-presentation-embed footer.wp-block-template-part,
			body.lc-presentation-embed .site-header,
			body.lc-presentation-embed .site-footer,
			body.lc-presentation-embed .main-navigation,
			body.lc-presentation-embed .site-navigation {
				display: none !important;
			}
			body.lc-presentation-embed .wp-site-blocks,
			body.lc-presentation-embed main,
			body.lc-presentation-embed .wp-block-post-content {
				margin: 0 !important;
				padding-top: 0 !important;
			}
			body.lc-presentation-embed .wp-site-blocks > main {
				max-width: none !important;
				width: 100% !important;
			}
			body.lc-presentation-embed .lc-demo-hero {
				margin-top: 0 !important;
				border-radius: 0 !important;
			}
		</style>
		<?php
	}

	/**
	 * Récupère les six pages effectivement publiées.
	 *
	 * @return array
	 */
	private function get_installed_demos() {
		$definitions = LocalCommerce_Demos::instance()->get_demo_definitions();
		$installed   = array();

		foreach ( $definitions as $key => $demo ) {
			$pages = get_posts(
				array(
					'post_type'              => 'page',
					'post_status'            => 'publish',
					'posts_per_page'         => 1,
					'no_found_rows'          => true,
					'update_post_meta_cache' => false,
					'update_post_term_cache' => false,
					'meta_query'             => array(
						array(
							'key'   => '_lc_demo_record_key',
							'value' => 'page-' . $key,
						),
					),
				)
			);

			if ( empty( $pages ) ) {
				continue;
			}

			$page_url = $this->get_demo_embed_url( $pages[0]->ID );
			if ( ! $page_url ) {
				continue;
			}

			$installed[ $key ] = array(
				'key'       => $key,
				'title'     => $demo['title'],
				'shop_name' => $demo['shop_name'],
				'headline'  => $demo['headline'],
				'icon'      => $demo['icon'],
				'image'     => $demo['image'],
				'url'       => $page_url,
				'presentation_url' => $this->get_presentation_url( $key ),
			);
		}

		return $installed;
	}

	/**
	 * Rend l'interface plein écran et son sélecteur de métiers.
	 *
	 * @return void
	 */
	private function render_presentation_page() {
		$definitions = LocalCommerce_Demos::instance()->get_demo_definitions();
		$installed   = $this->get_installed_demos();
		$selected    = sanitize_key( (string) get_query_var( 'lc_demo' ) );
		$selected    = isset( $installed[ $selected ] ) ? $selected : '';
		$js_demos    = array_values( $installed );
		$base_url    = $this->get_presentation_url();
		$home_url    = home_url( '/' );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php esc_html_e( 'Présentation commerciale · LocalCommerce', 'localcommerce-manager' ); ?></title>
			<?php wp_head(); ?>
			<style id="lc-presentation-styles">
				:root { color-scheme: dark; }
				html, body { width: 100%; min-height: 100%; margin: 0 !important; padding: 0 !important; background: #101612 !important; }
				body.lc-presentation-shell { overflow: hidden; color: #f5f8f5; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
				.lc-presentation-shell *, .lc-presentation-shell *::before, .lc-presentation-shell *::after { box-sizing: border-box; }
				.lc-presentation { display: grid; width: 100%; height: 100vh; height: 100dvh; min-height: 480px; grid-template-rows: 76px minmax(0, 1fr); overflow: hidden; background: #101612; }
				.lc-presentation__topbar { z-index: 5; display: flex; min-width: 0; align-items: center; justify-content: space-between; gap: 1rem; padding: .75rem clamp(.8rem, 2.2vw, 2rem); border-bottom: 1px solid rgba(255,255,255,.09); background: #151d18; }
				.lc-presentation__brand { display: flex; min-width: 0; align-items: center; gap: .8rem; }
				.lc-presentation__brand-mark { display: grid; width: 42px; height: 42px; flex: 0 0 42px; place-items: center; border: 1px solid rgba(185,241,140,.34); border-radius: 13px; background: linear-gradient(145deg, #324d38, #1d2b22); color: #c4f39c; font-size: 1.15rem; font-weight: 900; }
				.lc-presentation__brand-copy { min-width: 0; }
				.lc-presentation__brand-name { display: block; color: #f8faf8; font-size: .98rem; font-weight: 850; letter-spacing: -.025em; line-height: 1.15; }
				.lc-presentation__brand-caption { display: block; margin-top: .2rem; color: #9baa9f; font-size: .7rem; font-weight: 700; letter-spacing: .12em; text-transform: uppercase; }
				.lc-presentation__progress { color: #b7c5ba; font-size: .76rem; font-variant-numeric: tabular-nums; font-weight: 800; letter-spacing: .07em; }
				.lc-presentation__toolbar { display: flex; align-items: center; justify-content: flex-end; gap: .5rem; }
				.lc-presentation__button { display: inline-flex; min-height: 40px; align-items: center; justify-content: center; gap: .45rem; padding: .55rem .85rem; border: 1px solid rgba(255,255,255,.15); border-radius: 10px; background: #202a23; color: #f5f8f5; cursor: pointer; font: inherit; font-size: .82rem; font-weight: 750; line-height: 1.2; text-decoration: none; transition: background .18s ease, border-color .18s ease, transform .18s ease; }
				.lc-presentation__button:hover { transform: translateY(-1px); border-color: rgba(192,239,155,.45); background: #2a382e; color: #fff; }
				.lc-presentation__button:focus-visible, .lc-presentation-card:focus-visible, .lc-presentation__tab:focus-visible { outline: 3px solid #c5f49e; outline-offset: 3px; }
				.lc-presentation__button--primary { border-color: #b7e88b; background: #b7e88b; color: #172219; }
				.lc-presentation__button--primary:hover { border-color: #d3ffac; background: #d3ffac; color: #172219; }
				.lc-presentation__button--quiet { background: transparent; }
				.lc-presentation__button[hidden] { display: none !important; }
				.lc-presentation__main { display: grid; min-height: 0; grid-template-rows: auto minmax(0, 1fr); }
				.lc-presentation__subnav { display: flex; min-height: 54px; align-items: center; gap: .45rem; overflow-x: auto; padding: .55rem clamp(.8rem, 2vw, 1.7rem); border-bottom: 1px solid rgba(255,255,255,.07); background: #121914; scrollbar-width: thin; }
				.lc-presentation__subnav[hidden] { display: none !important; }
				.lc-presentation__tab { display: inline-flex; flex: 0 0 auto; align-items: center; gap: .45rem; padding: .45rem .72rem; border: 1px solid transparent; border-radius: 999px; background: transparent; color: #aab8ad; cursor: pointer; font: inherit; font-size: .78rem; font-weight: 750; white-space: nowrap; }
				.lc-presentation__tab:hover { background: rgba(255,255,255,.06); color: #fff; }
				.lc-presentation__tab[aria-current="true"] { border-color: rgba(190,239,150,.36); background: rgba(183,232,139,.13); color: #d2f6b6; }
				.lc-presentation__workspace { position: relative; min-width: 0; min-height: 0; background: #fff; }
				.lc-presentation__chooser { width: 100%; height: 100%; overflow: auto; padding: clamp(1.5rem, 4vw, 3.5rem); background: radial-gradient(ellipse at 85% 4%, rgba(108,150,95,.18), transparent 36%), #101612; }
				.lc-presentation__chooser-inner { width: min(1180px, 100%); margin: 0 auto; }
				.lc-presentation__eyebrow { margin: 0 0 .75rem; color: #c3ec9f; font-size: .72rem; font-weight: 850; letter-spacing: .16em; text-transform: uppercase; }
				.lc-presentation__title { max-width: 850px; margin: 0; color: #f5f8f5; font-size: clamp(2.1rem, 5vw, 4.1rem); font-weight: 850; letter-spacing: -.055em; line-height: 1.02; text-wrap: balance; }
				.lc-presentation__intro { max-width: 660px; margin: 1rem 0 2rem; color: #aab8ad; font-size: clamp(.95rem, 1.5vw, 1.12rem); line-height: 1.65; }
				.lc-presentation__grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; }
				.lc-presentation-card { position: relative; display: flex; min-height: 220px; flex-direction: column; justify-content: flex-end; overflow: hidden; padding: 1.2rem; border: 1px solid rgba(255,255,255,.14); border-radius: 17px; background: #26332a; background-image: linear-gradient(0deg, rgba(10,16,12,.94), rgba(10,16,12,.05) 85%), var(--lc-card-image); background-position: center; background-size: cover; color: #fff; cursor: pointer; text-align: left; transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease; }
				.lc-presentation-card:hover { transform: translateY(-4px); border-color: rgba(194,242,155,.64); box-shadow: 0 18px 46px rgba(0,0,0,.24); }
				.lc-presentation-card__icon { margin-bottom: .55rem; font-size: 1.45rem; }
				.lc-presentation-card__title { display: block; font-size: 1.12rem; font-weight: 850; letter-spacing: -.025em; }
				.lc-presentation-card__shop { display: block; margin-top: .25rem; color: rgba(255,255,255,.78); font-size: .8rem; font-weight: 650; }
				.lc-presentation-card__state { display: inline-flex; width: fit-content; margin-top: .8rem; padding: .25rem .55rem; border: 1px solid rgba(207,244,179,.35); border-radius: 999px; background: rgba(17,34,21,.55); color: #d8f6bf; font-size: .67rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
				.lc-presentation-card.is-disabled { cursor: not-allowed; filter: grayscale(.7); opacity: .46; }
				.lc-presentation__empty { padding: 1rem 1.2rem; border: 1px solid rgba(255,255,255,.13); border-radius: 12px; background: rgba(255,255,255,.04); color: #c4cec7; line-height: 1.6; }
				.lc-presentation__stage { display: grid; width: 100%; height: 100%; min-height: 0; grid-template-rows: minmax(0, 1fr); background: #fff; }
				.lc-presentation__stage[hidden], .lc-presentation__chooser[hidden] { display: none !important; }
				.lc-presentation__frame { display: block; width: 100%; height: 100%; min-height: 0; border: 0; background: #fff; }
				.lc-presentation__stage-loading { position: absolute; top: 50%; left: 50%; z-index: 0; color: #66746a; font-size: .9rem; transform: translate(-50%, -50%); pointer-events: none; }
				.lc-presentation:fullscreen { width: 100vw; height: 100vh; }
				.lc-presentation:fullscreen .lc-presentation__stage { min-height: 0; }
				@media (max-width: 900px) { .lc-presentation__grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } .lc-presentation-card { min-height: 190px; } }
				@media (max-width: 620px) {
					.lc-presentation { grid-template-rows: 66px minmax(0, 1fr); min-height: 420px; }
					.lc-presentation__topbar { gap: .45rem; padding: .45rem .65rem; }
					.lc-presentation__brand { gap: .5rem; }
					.lc-presentation__brand-mark { width: 36px; height: 36px; flex-basis: 36px; }
					.lc-presentation__brand-name { font-size: .83rem; }
					.lc-presentation__brand-caption { font-size: .58rem; }
					.lc-presentation__toolbar { gap: .3rem; }
					.lc-presentation__button { min-height: 36px; padding: .45rem .55rem; font-size: .73rem; }
					.lc-presentation__button .lc-presentation__button-label { display: none; }
					.lc-presentation__chooser { padding: 1.3rem .9rem; }
					.lc-presentation__grid { grid-template-columns: 1fr; gap: .75rem; }
					.lc-presentation-card { min-height: 155px; }
					.lc-presentation__title { font-size: 2.25rem; }
				}
				@media (prefers-reduced-motion: reduce) {
					.lc-presentation__button, .lc-presentation-card { transition: none; }
					.lc-presentation__button:hover, .lc-presentation-card:hover { transform: none; }
				}
			</style>
		</head>
		<body <?php body_class( 'lc-presentation-shell' ); ?>>
			<?php wp_body_open(); ?>
			<div class="lc-presentation" data-lc-presentation>
				<header class="lc-presentation__topbar">
					<div class="lc-presentation__brand">
						<span class="lc-presentation__brand-mark" aria-hidden="true">LC</span>
						<span class="lc-presentation__brand-copy">
							<span class="lc-presentation__brand-name">LocalCommerce</span>
							<span class="lc-presentation__brand-caption"><?php esc_html_e( 'Présentation commerciale', 'localcommerce-manager' ); ?></span>
						</span>
					</div>
					<span class="lc-presentation__progress" data-presentation-status hidden aria-live="polite"></span>
					<div class="lc-presentation__toolbar" aria-label="<?php esc_attr_e( 'Commandes de présentation', 'localcommerce-manager' ); ?>">
						<button class="lc-presentation__button lc-presentation__button--quiet" type="button" data-presentation-previous hidden aria-label="<?php esc_attr_e( 'Métier précédent', 'localcommerce-manager' ); ?>">← <span class="lc-presentation__button-label"><?php esc_html_e( 'Précédent', 'localcommerce-manager' ); ?></span></button>
						<button class="lc-presentation__button lc-presentation__button--quiet" type="button" data-presentation-next hidden aria-label="<?php esc_attr_e( 'Métier suivant', 'localcommerce-manager' ); ?>"><span class="lc-presentation__button-label"><?php esc_html_e( 'Suivant', 'localcommerce-manager' ); ?></span> →</button>
						<button class="lc-presentation__button" type="button" data-presentation-home hidden>☷ <span class="lc-presentation__button-label"><?php esc_html_e( 'Métiers', 'localcommerce-manager' ); ?></span></button>
						<button class="lc-presentation__button lc-presentation__button--primary" type="button" data-presentation-fullscreen>⛶ <span class="lc-presentation__button-label"><?php esc_html_e( 'Plein écran', 'localcommerce-manager' ); ?></span></button>
					</div>
				</header>

				<main class="lc-presentation__main">
					<nav class="lc-presentation__subnav" data-presentation-nav hidden aria-label="<?php esc_attr_e( 'Choisir une démonstration métier', 'localcommerce-manager' ); ?>">
						<?php foreach ( $installed as $key => $demo ) : ?>
							<button class="lc-presentation__tab" type="button" data-presentation-key="<?php echo esc_attr( $key ); ?>" aria-current="false">
								<span aria-hidden="true"><?php echo esc_html( $demo['icon'] ); ?></span>
								<?php echo esc_html( $demo['title'] ); ?>
							</button>
						<?php endforeach; ?>
					</nav>

					<div class="lc-presentation__workspace">
						<section class="lc-presentation__chooser" data-presentation-chooser <?php echo $selected ? 'hidden' : ''; ?>>
							<div class="lc-presentation__chooser-inner">
								<p class="lc-presentation__eyebrow"><?php esc_html_e( 'Six univers · Une seule interface', 'localcommerce-manager' ); ?></p>
								<h1 class="lc-presentation__title"><?php esc_html_e( 'Quel commerce souhaitez-vous présenter ?', 'localcommerce-manager' ); ?></h1>
								<p class="lc-presentation__intro"><?php esc_html_e( 'Passez d’un métier à l’autre en quelques secondes. Chaque vitrine présente son identité, son catalogue, ses prix et ses offres, sans quitter ce mode de présentation.', 'localcommerce-manager' ); ?></p>
								<div class="lc-presentation__grid">
									<?php foreach ( $definitions as $key => $definition ) : ?>
										<?php $is_installed = isset( $installed[ $key ] ); ?>
										<button
											class="lc-presentation-card<?php echo $is_installed ? '' : ' is-disabled'; ?>"
											type="button"
											<?php echo $is_installed ? 'data-presentation-key="' . esc_attr( $key ) . '"' : 'disabled'; ?>
											style="--lc-card-image:url('<?php echo esc_url( $definition['image'] ); ?>')"
											<?php echo $is_installed ? '' : 'aria-disabled="true"'; ?>
										>
											<span class="lc-presentation-card__icon" aria-hidden="true"><?php echo esc_html( $definition['icon'] ); ?></span>
											<span class="lc-presentation-card__title"><?php echo esc_html( $definition['title'] ); ?></span>
											<span class="lc-presentation-card__shop"><?php echo esc_html( $definition['shop_name'] ); ?></span>
											<span class="lc-presentation-card__state"><?php echo $is_installed ? esc_html__( 'Ouvrir la vitrine', 'localcommerce-manager' ) : esc_html__( 'Démo non installée', 'localcommerce-manager' ); ?></span>
										</button>
									<?php endforeach; ?>
								</div>
								<?php if ( empty( $installed ) ) : ?>
									<p class="lc-presentation__empty"><?php esc_html_e( 'Aucune vitrine de démonstration n’est publiée. Installez d’abord les six démonstrations dans Mon commerce → Démonstrations.', 'localcommerce-manager' ); ?></p>
								<?php endif; ?>
							</div>
						</section>

						<section class="lc-presentation__stage" data-presentation-stage <?php echo $selected ? '' : 'hidden'; ?> aria-label="<?php esc_attr_e( 'Vitrine métier présentée', 'localcommerce-manager' ); ?>">
							<div class="lc-presentation__stage-loading" data-presentation-loading aria-hidden="true"><?php esc_html_e( 'Chargement de la vitrine…', 'localcommerce-manager' ); ?></div>
							<iframe class="lc-presentation__frame" data-presentation-frame title="<?php esc_attr_e( 'Démonstration LocalCommerce', 'localcommerce-manager' ); ?>" src="<?php echo $selected ? esc_url( $installed[ $selected ]['url'] ) : 'about:blank'; ?>" loading="eager" allow="fullscreen" referrerpolicy="strict-origin-when-cross-origin"></iframe>
						</section>
					</div>
				</main>
			</div>
			<script>
				(function () {
					'use strict';
					const root = document.querySelector('[data-lc-presentation]');
					if (!root) return;

					const demos = <?php echo wp_json_encode( $js_demos, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ); ?>;
					const baseUrl = <?php echo wp_json_encode( $base_url ); ?>;
					const chooser = root.querySelector('[data-presentation-chooser]');
					const stage = root.querySelector('[data-presentation-stage]');
					const frame = root.querySelector('[data-presentation-frame]');
					const loading = root.querySelector('[data-presentation-loading]');
					const nav = root.querySelector('[data-presentation-nav]');
					const previous = root.querySelector('[data-presentation-previous]');
					const next = root.querySelector('[data-presentation-next]');
					const home = root.querySelector('[data-presentation-home]');
					const fullscreen = root.querySelector('[data-presentation-fullscreen]');
					let activeIndex = demos.findIndex((demo) => demo.key === <?php echo wp_json_encode( $selected ); ?>);

					function updateHistory(key) {
						const demo = key ? demos.find((item) => item.key === key) : null;
						const url = demo ? demo.presentation_url : baseUrl;
						window.history.replaceState({ lcDemo: key || '' }, '', url);
					}

					function refreshNavigation() {
						const tabs = nav.querySelectorAll('[data-presentation-key]');
						tabs.forEach((tab) => {
							const active = demos[activeIndex] && tab.dataset.presentationKey === demos[activeIndex].key;
							tab.setAttribute('aria-current', active ? 'true' : 'false');
						});
						const count = demos.length;
						const current = activeIndex >= 0 ? activeIndex + 1 : 0;
						root.dataset.activeDemo = demos[activeIndex] ? demos[activeIndex].key : '';
						previous.hidden = activeIndex < 0 || count < 2;
						next.hidden = activeIndex < 0 || count < 2;
						home.hidden = activeIndex < 0;
						nav.hidden = activeIndex < 0;
						const progress = root.querySelector('[data-presentation-status]');
						progress.hidden = activeIndex < 0;
						progress.textContent = current + ' / ' + count;
						fullscreen.hidden = false;
						fullscreen.querySelector('.lc-presentation__button-label').textContent = document.fullscreenElement ? 'Quitter le plein écran' : 'Plein écran';
						fullscreen.firstChild.textContent = document.fullscreenElement ? '⤢ ' : '⛶ ';
						root.querySelectorAll('[data-presentation-key]').forEach((button) => {
							if (button.classList.contains('lc-presentation__tab')) return;
							button.disabled = !demos.some((demo) => demo.key === button.dataset.presentationKey);
						});
					}

					frame.addEventListener('load', () => {
						loading.hidden = true;
					});

					function showChooser(updateUrl) {
						activeIndex = -1;
						loading.hidden = true;
						stage.hidden = true;
						chooser.hidden = false;
						nav.hidden = true;
						frame.src = 'about:blank';
						if (updateUrl) updateHistory('');
						refreshNavigation();
					}

					function selectDemo(key, updateUrl) {
						const index = demos.findIndex((demo) => demo.key === key);
						if (index < 0) return;
						activeIndex = index;
						const demo = demos[index];
						chooser.hidden = true;
						stage.hidden = false;
						nav.hidden = false;
						loading.hidden = false;
						frame.src = demo.url;
						frame.title = 'Vitrine de démonstration — ' + demo.shop_name;
						if (updateUrl) updateHistory(key);
						refreshNavigation();
					}

					function moveDemo(direction) {
						if (activeIndex < 0 || demos.length < 2) return;
						const nextIndex = (activeIndex + direction + demos.length) % demos.length;
						selectDemo(demos[nextIndex].key, true);
					}

					async function toggleFullscreen() {
						try {
							if (document.fullscreenElement) {
								await document.exitFullscreen();
							} else if (root.requestFullscreen) {
								await root.requestFullscreen();
							} else {
								root.classList.toggle('is-fullscreen-fallback');
							}
						} catch (error) {
							root.classList.toggle('is-fullscreen-fallback');
						}
						refreshNavigation();
					}

					root.addEventListener('click', (event) => {
						const selectButton = event.target.closest('[data-presentation-key]');
						if (selectButton && !selectButton.disabled) {
							selectDemo(selectButton.dataset.presentationKey, true);
							return;
						}
						if (event.target.closest('[data-presentation-previous]')) moveDemo(-1);
						if (event.target.closest('[data-presentation-next]')) moveDemo(1);
						if (event.target.closest('[data-presentation-home]')) showChooser(true);
						if (event.target.closest('[data-presentation-fullscreen]')) toggleFullscreen();
					});

					document.addEventListener('keydown', (event) => {
						if (event.altKey || event.ctrlKey || event.metaKey) return;
						if (event.key === 'Escape') {
							if (document.fullscreenElement) return;
							if (activeIndex >= 0) showChooser(true);
							return;
						}
						if (activeIndex < 0) return;
						if (event.key === 'ArrowRight' || event.key === 'PageDown') {
							event.preventDefault();
							moveDemo(1);
						} else if (event.key === 'ArrowLeft' || event.key === 'PageUp') {
							event.preventDefault();
							moveDemo(-1);
						} else if (/^[1-6]$/.test(event.key)) {
							const index = Number(event.key) - 1;
							if (demos[index]) selectDemo(demos[index].key, true);
						}
					});

					document.addEventListener('fullscreenchange', refreshNavigation);
					if (activeIndex >= 0) {
						selectDemo(demos[activeIndex].key, false);
					} else {
						showChooser(false);
					}
					refreshNavigation();
				})();
			</script>
			<?php wp_footer(); ?>
		</body>
		</html>
		<?php
	}
}
