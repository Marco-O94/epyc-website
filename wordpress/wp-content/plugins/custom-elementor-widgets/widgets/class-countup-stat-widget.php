<?php
/**
 * Count-Up Stat widget.
 *
 * A statistic that counts up from zero to a target number when it scrolls into view.
 * Demonstrates the full stack: content + style controls, escaped render(), a JS-mirrored
 * content_template() for live editor preview, and a Tier-3 JS animation (IntersectionObserver)
 * that is reduced-motion aware and editor-guarded.
 *
 * @package custom-elementor-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEW_CountupStat_Widget extends \Elementor\Widget_Base {

	public function get_name(): string {
		return 'cew-countup-stat';
	}

	public function get_title(): string {
		return esc_html__( 'Count-Up Stat', 'custom-elementor-widgets' );
	}

	public function get_icon(): string {
		return 'eicon-number-field';
	}

	public function get_categories(): array {
		return [ 'custom-widgets' ];
	}

	public function get_keywords(): array {
		return [ 'counter', 'count', 'stat', 'number', 'animated' ];
	}

	public function get_style_depends(): array {
		return [ 'cew-countup-stat' ];
	}

	public function get_script_depends(): array {
		return [ 'cew-countup-stat' ];
	}

	protected function register_controls(): void {

		/* ----------------------------- Content ----------------------------- */
		$this->start_controls_section( 'section_content', [
			'label' => esc_html__( 'Content', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'target', [
			'label'   => esc_html__( 'Target Number', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::NUMBER,
			'min'     => 0,
			'max'     => 100000000,
			'step'    => 1,
			'default' => 250,
		] );

		$this->add_control( 'prefix', [
			'label'       => esc_html__( 'Prefix', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => '',
			'placeholder' => esc_html__( 'e.g. $', 'custom-elementor-widgets' ),
		] );

		$this->add_control( 'suffix', [
			'label'       => esc_html__( 'Suffix', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => '+',
			'placeholder' => esc_html__( 'e.g. + or %', 'custom-elementor-widgets' ),
		] );

		$this->add_control( 'label', [
			'label'       => esc_html__( 'Label', 'custom-elementor-widgets' ),
			'type'        => \Elementor\Controls_Manager::TEXT,
			'default'     => esc_html__( 'Happy clients', 'custom-elementor-widgets' ),
			'label_block' => true,
		] );

		$this->add_control( 'duration', [
			'label'      => esc_html__( 'Count Duration', 'custom-elementor-widgets' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => [ 'ms' ],
			'range'      => [ 'ms' => [ 'min' => 300, 'max' => 6000, 'step' => 100 ] ],
			'default'    => [ 'unit' => 'ms', 'size' => 2000 ],
		] );

		$this->add_control( 'thousands_separator', [
			'label'        => esc_html__( 'Thousands Separator', 'custom-elementor-widgets' ),
			'type'         => \Elementor\Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
		] );

		$this->end_controls_section();

		/* ------------------------------ Style ------------------------------ */
		$this->start_controls_section( 'section_style', [
			'label' => esc_html__( 'Style', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'align', [
			'label'     => esc_html__( 'Alignment', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::CHOOSE,
			'options'   => [
				'left'   => [ 'title' => esc_html__( 'Left', 'custom-elementor-widgets' ),   'icon' => 'eicon-text-align-left' ],
				'center' => [ 'title' => esc_html__( 'Center', 'custom-elementor-widgets' ), 'icon' => 'eicon-text-align-center' ],
				'right'  => [ 'title' => esc_html__( 'Right', 'custom-elementor-widgets' ),  'icon' => 'eicon-text-align-right' ],
			],
			'default'   => 'center',
			'selectors' => [ '{{WRAPPER}} .cew-countup-stat' => 'text-align: {{VALUE}};' ],
		] );

		$this->add_control( 'number_heading', [
			'label' => esc_html__( 'Number', 'custom-elementor-widgets' ),
			'type'  => \Elementor\Controls_Manager::HEADING,
		] );

		$this->add_control( 'number_color', [
			'label'     => esc_html__( 'Number Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#F2295B',
			'selectors' => [ '{{WRAPPER}} .cew-countup-stat__number' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
			'name'           => 'number_typography',
			'selector'       => '{{WRAPPER}} .cew-countup-stat__number',
			'fields_options' => [
				'font_size'   => [ 'default' => [ 'unit' => 'px', 'size' => 64 ] ],
				'font_weight' => [ 'default' => '700' ],
			],
		] );

		$this->add_control( 'label_heading', [
			'label'     => esc_html__( 'Label', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'label_color', [
			'label'     => esc_html__( 'Label Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#16161D',
			'selectors' => [ '{{WRAPPER}} .cew-countup-stat__label' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
			'name'     => 'label_typography',
			'selector' => '{{WRAPPER}} .cew-countup-stat__label',
		] );

		$this->add_responsive_control( 'label_gap', [
			'label'      => esc_html__( 'Label Spacing', 'custom-elementor-widgets' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 8 ],
			'selectors'  => [ '{{WRAPPER}} .cew-countup-stat__label' => 'margin-top: {{SIZE}}{{UNIT}};' ],
		] );

		$this->end_controls_section();
	}

	/**
	 * The locale thousands separator. We pass the exact character to JS so the animated
	 * value groups digits identically to the server-rendered (and crawlable) value —
	 * relying on JS toLocaleString() would diverge from PHP number_format_i18n() per locale.
	 */
	private function get_thousands_sep(): string {
		global $wp_locale;
		if ( $wp_locale instanceof \WP_Locale && '' !== $wp_locale->number_format['thousands_sep'] ) {
			return $wp_locale->number_format['thousands_sep'];
		}
		// Empty = this locale does not group thousands; keep server + JS consistent (no grouping).
		return '';
	}

	/**
	 * Format the displayed number. The static markup shows the final value so the stat is
	 * correct without JS and is crawlable; the JS counts from 0 up to it when in view.
	 */
	private function format_number( $value, $with_separator ): string {
		$value = (int) $value;
		return $with_separator ? number_format_i18n( $value ) : (string) $value;
	}

	protected function render(): void {
		$settings = $this->get_settings_for_display();

		$target    = isset( $settings['target'] ) ? (int) $settings['target'] : 0;
		$duration  = isset( $settings['duration']['size'] ) ? (int) $settings['duration']['size'] : 2000;
		$use_sep   = ( isset( $settings['thousands_separator'] ) && 'yes' === $settings['thousands_separator'] );
		$sep_char  = $use_sep ? $this->get_thousands_sep() : '';
		$formatted = $this->format_number( $target, $use_sep );

		$this->add_render_attribute( 'wrapper', 'class', 'cew-countup-stat' );

		$this->add_render_attribute( 'value', 'class', 'cew-countup-stat__value' );
		$this->add_render_attribute( 'value', 'data-target', (string) $target );
		$this->add_render_attribute( 'value', 'data-duration', (string) $duration );
		// data-separator carries the grouping character ('' = no grouping) so JS matches PHP.
		$this->add_render_attribute( 'value', 'data-separator', $sep_char );
		?>
		<div <?php $this->print_render_attribute_string( 'wrapper' ); ?>>
			<div class="cew-countup-stat__number">
				<?php if ( '' !== $settings['prefix'] ) : ?>
					<span class="cew-countup-stat__prefix"><?php echo esc_html( $settings['prefix'] ); ?></span>
				<?php endif; ?>
				<span <?php $this->print_render_attribute_string( 'value' ); ?>><?php echo esc_html( $formatted ); ?></span>
				<?php if ( '' !== $settings['suffix'] ) : ?>
					<span class="cew-countup-stat__suffix"><?php echo esc_html( $settings['suffix'] ); ?></span>
				<?php endif; ?>
			</div>
			<?php if ( '' !== $settings['label'] ) : ?>
				<div class="cew-countup-stat__label"><?php echo esc_html( $settings['label'] ); ?></div>
			<?php endif; ?>
		</div>
		<?php
	}

	protected function content_template(): void {
		?>
		<# var sepChar = '<?php echo esc_js( $this->get_thousands_sep() ); ?>'; #>
		<#
		var useSep  = 'yes' === settings.thousands_separator;
		var sepAttr = useSep ? sepChar : '';
		var target  = parseInt( settings.target, 10 ) || 0;
		var dur     = ( settings.duration && settings.duration.size ) ? settings.duration.size : 2000;
		var shown   = useSep ? String( target ).replace( /\B(?=(\d{3})+(?!\d))/g, sepChar ) : String( target );
		#>
		<div class="cew-countup-stat">
			<div class="cew-countup-stat__number">
				<# if ( settings.prefix ) { #><span class="cew-countup-stat__prefix">{{{ settings.prefix }}}</span><# } #>
				<span class="cew-countup-stat__value" data-target="{{ target }}" data-duration="{{ dur }}" data-separator="{{ sepAttr }}">{{{ shown }}}</span>
				<# if ( settings.suffix ) { #><span class="cew-countup-stat__suffix">{{{ settings.suffix }}}</span><# } #>
			</div>
			<# if ( settings.label ) { #>
				<div class="cew-countup-stat__label">{{{ settings.label }}}</div>
			<# } #>
		</div>
		<?php
	}
}
