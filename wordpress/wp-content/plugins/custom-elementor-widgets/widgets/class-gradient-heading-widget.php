<?php
/**
 * Gradient Heading widget.
 *
 * A large display heading with one phrase rendered in a clipped gradient — the EPYC hero
 * "Qui sei <span>a casa</span>" as a real widget. Controls for the lead text, the gradient
 * phrase, the trailing text, HTML tag, alignment, base colour and the three gradient stops
 * (mapped to CSS custom properties via selectors). Optional scroll-reveal class.
 *
 * @package custom-elementor-widgets
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class CEW_Gradient_Heading_Widget extends \Elementor\Widget_Base {

	public function get_name(): string {
		return 'cew-gradient-heading';
	}

	public function get_title(): string {
		return esc_html__( 'Gradient Heading', 'custom-elementor-widgets' );
	}

	public function get_icon(): string {
		return 'eicon-t-letter';
	}

	public function get_categories(): array {
		return [ 'custom-widgets' ];
	}

	public function get_keywords(): array {
		return [ 'heading', 'title', 'gradient', 'hero', 'epyc' ];
	}

	public function get_style_depends(): array {
		return [ 'cew-gradient-heading' ];
	}

	private const TAGS = [ 'h1', 'h2', 'h3', 'h4', 'div', 'span' ];

	protected function register_controls(): void {

		/* ----------------------------- Content ----------------------------- */
		$this->start_controls_section( 'section_content', [
			'label' => esc_html__( 'Content', 'custom-elementor-widgets' ),
			'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'text_before', [
			'label'   => esc_html__( 'Lead Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'Qui sei ',
		] );

		$this->add_control( 'highlight', [
			'label'   => esc_html__( 'Gradient Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => 'a casa',
		] );

		$this->add_control( 'text_after', [
			'label'   => esc_html__( 'Trailing Text', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::TEXT,
			'default' => '',
		] );

		$this->add_control( 'tag', [
			'label'   => esc_html__( 'HTML Tag', 'custom-elementor-widgets' ),
			'type'    => \Elementor\Controls_Manager::SELECT,
			'default' => 'h1',
			'options' => [
				'h1'   => 'H1',
				'h2'   => 'H2',
				'h3'   => 'H3',
				'h4'   => 'H4',
				'div'  => 'div',
				'span' => 'span',
			],
		] );

		$this->add_control( 'animate', [
			'label'        => esc_html__( 'Reveal on Scroll', 'custom-elementor-widgets' ),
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
			'selectors' => [ '{{WRAPPER}} .cew-gradient-heading' => 'text-align: {{VALUE}};' ],
		] );

		$this->add_control( 'base_color', [
			'label'     => esc_html__( 'Base Text Color', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .cew-gradient-heading' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( \Elementor\Group_Control_Typography::get_type(), [
			'name'     => 'typography',
			'selector' => '{{WRAPPER}} .cew-gradient-heading',
		] );

		$this->add_control( 'gradient_heading', [
			'label'     => esc_html__( 'Gradient', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'grad_angle', [
			'label'      => esc_html__( 'Angle', 'custom-elementor-widgets' ),
			'type'       => \Elementor\Controls_Manager::SLIDER,
			'size_units' => [ 'deg' ],
			'range'      => [ 'deg' => [ 'min' => 0, 'max' => 360 ] ],
			'default'    => [ 'unit' => 'deg', 'size' => 100 ],
			'selectors'  => [ '{{WRAPPER}} .cew-gradient-heading__hl' => '--cew-gh-angle: {{SIZE}}deg;' ],
		] );

		$this->add_control( 'grad_c1', [
			'label'     => esc_html__( 'Color 1', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#FFC93C',
			'selectors' => [ '{{WRAPPER}} .cew-gradient-heading__hl' => '--cew-gh-c1: {{VALUE}};' ],
		] );

		$this->add_control( 'grad_c2', [
			'label'     => esc_html__( 'Color 2', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#F2295B',
			'selectors' => [ '{{WRAPPER}} .cew-gradient-heading__hl' => '--cew-gh-c2: {{VALUE}};' ],
		] );

		$this->add_control( 'grad_c3', [
			'label'     => esc_html__( 'Color 3', 'custom-elementor-widgets' ),
			'type'      => \Elementor\Controls_Manager::COLOR,
			'default'   => '#5B5FE3',
			'selectors' => [ '{{WRAPPER}} .cew-gradient-heading__hl' => '--cew-gh-c3: {{VALUE}};' ],
		] );

		$this->end_controls_section();
	}

	private function tag( $value ): string {
		return in_array( $value, self::TAGS, true ) ? $value : 'h1';
	}

	protected function render(): void {
		$s   = $this->get_settings_for_display();
		$tag = $this->tag( $s['tag'] );

		$this->add_render_attribute( 'title', 'class', 'cew-gradient-heading' );
		if ( isset( $s['animate'] ) && 'yes' === $s['animate'] ) {
			$this->add_render_attribute( 'title', 'class', 'epyc-reveal' );
		}

		$html  = esc_html( $s['text_before'] );
		$html .= '<span class="cew-gradient-heading__hl">' . esc_html( $s['highlight'] ) . '</span>';
		$html .= esc_html( $s['text_after'] );

		printf(
			'<%1$s %2$s>%3$s</%1$s>',
			$tag,
			$this->get_render_attribute_string( 'title' ),
			$html // already escaped piecewise above.
		);
	}

	protected function content_template(): void {
		?>
		<#
		var tags = [ 'h1', 'h2', 'h3', 'h4', 'div', 'span' ];
		var tag = ( -1 !== tags.indexOf( settings.tag ) ) ? settings.tag : 'h1';
		var cls = 'cew-gradient-heading' + ( 'yes' === settings.animate ? ' epyc-reveal' : '' );
		#>
		<{{ tag }} class="{{ cls }}">{{ settings.text_before }}<span class="cew-gradient-heading__hl">{{ settings.highlight }}</span>{{ settings.text_after }}</{{ tag }}>
		<?php
	}
}
