<?php
/**
 * Product: one map plugin (a data pack plus a tier and channel).
 *
 * @package WPMP\Engine
 */

namespace WPMP\Engine;

defined( 'ABSPATH' ) || exit;

/**
 * A registered map product.
 */
class Product {

	/**
	 * Product id, e.g. "us-map". Shared by the free and premium copies.
	 *
	 * @var string
	 */
	public $id;

	/**
	 * Prefix for shortcodes, CSS and handles, e.g. "wpmp-us-map".
	 *
	 * @var string
	 */
	public $prefix;

	/**
	 * Manifest written by the build script.
	 *
	 * @var array
	 */
	public $manifest;

	/**
	 * Plugin main file.
	 *
	 * @var string
	 */
	public $file;

	/**
	 * Plugin version.
	 *
	 * @var string
	 */
	public $version;

	/**
	 * Data pack directory.
	 *
	 * @var string
	 */
	private $pack_dir;

	/**
	 * Lazily loaded pack.
	 *
	 * @var Pack|null
	 */
	private $pack = null;

	/**
	 * Extra registration arguments.
	 *
	 * @var array
	 */
	public $args;

	/**
	 * Constructor.
	 *
	 * @param array $args Registration arguments.
	 */
	public function __construct( array $args ) {
		$this->args     = $args;
		$this->manifest = $args['manifest'];
		$this->file     = $args['file'];
		$this->id       = $this->manifest['product'];
		$this->prefix   = $this->manifest['prefix'];
		$this->version  = $this->manifest['version'];
		$this->pack_dir = isset( $args['pack_dir'] ) ? $args['pack_dir'] : dirname( $this->file ) . '/pack';
	}

	/**
	 * Is this the premium build?
	 *
	 * @return bool
	 */
	public function is_premium() {
		return 'premium' === $this->manifest['tier'];
	}

	/**
	 * Distribution channel: wporg, site or premium.
	 *
	 * @return string
	 */
	public function channel() {
		return $this->manifest['channel'];
	}

	/**
	 * Does this build contain a feature? Features are switched on by what the
	 * plugin contains (manifest), never by a key. Premium features also need
	 * the premium module to be loaded.
	 *
	 * @param string $feature Feature key from config/tiers.json.
	 * @return bool
	 */
	public function has( $feature ) {
		if ( empty( $this->manifest['features'][ $feature ] ) ) {
			return false;
		}
		if ( 'premium' === $this->manifest['features'][ $feature ] ) {
			return $this->is_premium() && defined( 'WPMP_PREMIUM_VERSION' );
		}
		return true;
	}

	/**
	 * Per-map build switch (e.g. zoom).
	 *
	 * @param string $name Switch name.
	 * @return bool
	 */
	public function switch_on( $name ) {
		return ! empty( $this->manifest['switches'][ $name ] );
	}

	/**
	 * Credit link rule: off_by_default or always_on.
	 *
	 * @return string
	 */
	public function credit_rule() {
		return $this->manifest['credit'];
	}

	/**
	 * Display name of the plugin.
	 *
	 * @return string
	 */
	public function editor_name() {
		return preg_replace( '/^Interactive\s+/', '', $this->meta( 'title', $this->meta( 'name', $this->name() ) ) );
	}

	/** Installed plugin name, including the edition suffix. */
	public function name() {
		return $this->manifest['name'];
	}

	/**
	 * Text domain of the plugin.
	 *
	 * @return string
	 */
	public function text_domain() {
		return $this->manifest['slug'];
	}

	/**
	 * Shortcode tag for an instance number.
	 *
	 * @param int $n Instance number (1 = default map).
	 * @return string
	 */
	public function shortcode_tag( $n = 1 ) {
		return 1 === (int) $n ? $this->prefix : $this->prefix . '-' . (int) $n;
	}

	/**
	 * Block name.
	 *
	 * @return string
	 */
	public function block_name() {
		return $this->prefix . '/map';
	}

	/**
	 * The data pack.
	 *
	 * @return Pack
	 */
	public function pack() {
		if ( null === $this->pack ) {
			$this->pack = new Pack( $this->pack_dir );
		}
		return $this->pack;
	}

	/**
	 * Pack meta (pack.json) value.
	 *
	 * @param string $key     Key.
	 * @param mixed  $fallback Default.
	 * @return mixed
	 */
	public function meta( $key, $fallback = '' ) {
		$meta = $this->pack()->meta;
		return isset( $meta[ $key ] ) ? $meta[ $key ] : $fallback;
	}

	/**
	 * Admin page slug.
	 *
	 * @return string
	 */
	public function admin_slug() {
		return $this->prefix;
	}

	/**
	 * Plugin base URL.
	 *
	 * @return string
	 */
	public function url() {
		return plugin_dir_url( $this->file );
	}
}
