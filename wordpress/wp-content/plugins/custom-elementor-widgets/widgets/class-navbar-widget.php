<?php
/**
 * EPYC Navbar widget.
 *
 * A fixed site header with logo, anchor links, a pill CTA and a mobile burger drawer.
 * Shrinks / gains a blurred background once the page is scrolled. Replaces what used to
 * be a raw HTML widget: real controls for the logo, the link list (repeater) and the CTA,
 * colours mapped through `selectors`, scoped CSS, and a JS handler (scroll + burger) that
 * is editor-guarded and binds only once.
 *
 * @package custom-elementor-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEW_Navbar_Widget extends \Elementor\Widget_Base {

	public function get_name(): string {
		return 'cew-navbar';
	}

	public function get_title(): string {
		return esc_html__( 'EPYC Navbar', 'custom-elementor-widgets' );
	}

	public function get_icon(): string {
		return 'eicon-nav-menu';
	}

	public function get_categories(): array {
		return [ 'custom-widgets' ];
	}

	public function get_keywords(): array {
		return [ 'nav', 'navbar', 'menu', 'header', 'navigation', 'epyc' ];
	}

	public function get_style_depends(): array {
		return [ 'cew-navbar' ];
	}

	public function get_script_depends(): array {
		return [ 'cew-navbar' ];
	}

	protected function register_controls(): void {

		/* ----------------------------- Content ----------------------------- */
		$this->start_controls_section( 'section_logo', [
			'label' => esc_html__( 'Logo', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'logo', [
			'label'   => esc_html__( 'Logo Image', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::MEDIA,
			'default' => [ 'url' => '/wp-content/uploads/epyc/epyc-logo-white.png' ],
		] );

		$this->add_control( 'logo_alt', [
			'label'   => esc_html__( 'Logo Alt Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'EPYC',
		] );

		$this->add_control( 'logo_link', [
			'label'       => esc_html__( 'Logo Link', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::URL,
			'default'     => [ 'url' => '#top' ],
			'placeholder' => esc_html__( '#top', 'custom-elementor-widgets' ),
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_links', [
			'label' => esc_html__( 'Menu Links', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );

		$repeater = new \Elementor\Repeater();
		$repeater->add_control( 'text', [
			'label'   => esc_html__( 'Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => esc_html__( 'Link', 'custom-elementor-widgets' ),
		] );
		$repeater->add_control( 'link', [
			'label'       => esc_html__( 'Link', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::URL,
			'default'     => [ 'url' => '#' ],
			'placeholder' => esc_html__( '#section', 'custom-elementor-widgets' ),
		] );

		$this->add_control( 'menu_items', [
			'label'       => esc_html__( 'Items', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ text }}}',
			'default'     => [
				[ 'text' => 'Chi siamo',     'link' => [ 'url' => '#chi' ] ],
				[ 'text' => 'Lo spazio',     'link' => [ 'url' => '#spazio' ] ],
				[ 'text' => 'Cosa facciamo', 'link' => [ 'url' => '#cosa' ] ],
				[ 'text' => 'Contatti',      'link' => [ 'url' => '#footer' ] ],
			],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_cta', [
			'label' => esc_html__( 'CTA Button', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'cta_text', [
			'label'   => esc_html__( 'CTA Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Dona ora',
		] );

		$this->add_control( 'cta_link', [
			'label'   => esc_html__( 'CTA Link', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::URL,
			'default' => [ 'url' => '#unisciti' ],
		] );

		$this->end_controls_section();

		/* ------------------------------ Style ------------------------------ */
		$this->start_controls_section( 'section_style', [
			'label' => esc_html__( 'Style', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'logo_height', [
			'label'      => esc_html__( 'Logo Height', 'custom-elementor-widgets' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => [ 'px' ],
			'range'      => [ 'px' => [ 'min' => 16, 'max' => 96 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 34 ],
			'selectors'  => [ '{{WRAPPER}} .cew-navbar__logo img' => 'height: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'link_color', [
			'label'     => esc_html__( 'Link Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .cew-navbar__links a' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'link_hover_color', [
			'label'     => esc_html__( 'Link Hover Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#FFC93C',
			'selectors' => [ '{{WRAPPER}} .cew-navbar__links a:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'cta_bg', [
			'label'     => esc_html__( 'CTA Background', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#F2295B',
			'selectors' => [ '{{WRAPPER}} .cew-navbar__cta' => 'background: {{VALUE}};' ],
		] );

		$this->add_control( 'cta_text_color', [
			'label'     => esc_html__( 'CTA Text Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .cew-navbar__cta' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'scrolled_bg', [
			'label'     => esc_html__( 'Scrolled Background', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => 'rgba(22,22,29,.92)',
			'selectors' => [ '{{WRAPPER}} .cew-navbar.scrolled' => 'background: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	protected function render(): void {
		$s = $this->get_settings_for_display();

		$logo_url  = ! empty( $s['logo']['url'] ) ? $s['logo']['url'] : '';
		$logo_link = ! empty( $s['logo_link']['url'] ) ? $s['logo_link']['url'] : '#top';

		$this->add_render_attribute( 'nav', 'class', 'cew-navbar' );
		?>
		<header <?php $this->print_render_attribute_string( 'nav' ); ?>>
			<div class="cew-navbar__inner">
				<a class="cew-navbar__logo" href="<?php echo esc_url( $logo_link ); ?>" aria-label="<?php echo esc_attr( $s['logo_alt'] ); ?>">
					<?php if ( $logo_url ) : ?>
						<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $s['logo_alt'] ); ?>">
					<?php else : ?>
						<span><?php echo esc_html( $s['logo_alt'] ); ?></span>
					<?php endif; ?>
				</a>
				<nav class="cew-navbar__links">
					<?php
					if ( ! empty( $s['menu_items'] ) && is_array( $s['menu_items'] ) ) {
						foreach ( $s['menu_items'] as $i => $item ) {
							$key = 'menu_link_' . $i;
							if ( ! empty( $item['link']['url'] ) ) {
								$this->add_link_attributes( $key, $item['link'] );
							}
							echo '<a ' . $this->get_render_attribute_string( $key ) . '>' . esc_html( $item['text'] ) . '</a>';
						}
					}
					if ( '' !== $s['cta_text'] ) {
						$this->add_render_attribute( 'cta', 'class', 'cew-navbar__cta' );
						if ( ! empty( $s['cta_link']['url'] ) ) {
							$this->add_link_attributes( 'cta', $s['cta_link'] );
						}
						echo '<a ' . $this->get_render_attribute_string( 'cta' ) . '>' . esc_html( $s['cta_text'] ) . '</a>';
					}
					?>
				</nav>
				<button type="button" class="cew-navbar__burger" aria-label="<?php echo esc_attr__( 'Open menu', 'custom-elementor-widgets' ); ?>" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</header>
		<?php
	}

	protected function content_template(): void {
		?>
		<header class="cew-navbar">
			<div class="cew-navbar__inner">
				<a class="cew-navbar__logo" href="{{ settings.logo_link.url || '#top' }}" aria-label="{{ settings.logo_alt }}">
					<# if ( settings.logo && settings.logo.url ) { #>
						<img src="{{ settings.logo.url }}" alt="{{ settings.logo_alt }}">
					<# } else { #>
						<span>{{ settings.logo_alt }}</span>
					<# } #>
				</a>
				<nav class="cew-navbar__links">
					<# if ( settings.menu_items ) { _.each( settings.menu_items, function( item ) { #>
						<a href="{{ item.link.url || '#' }}">{{ item.text }}</a>
					<# } ); } #>
					<# if ( settings.cta_text ) { #>
						<a class="cew-navbar__cta" href="{{ settings.cta_link.url || '#' }}">{{ settings.cta_text }}</a>
					<# } #>
				</nav>
				<button type="button" class="cew-navbar__burger" aria-label="Open menu" aria-expanded="false">
					<span></span><span></span><span></span>
				</button>
			</div>
		</header>
		<?php
	}
}
